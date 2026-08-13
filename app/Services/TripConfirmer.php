<?php

namespace App\Services;

use App\Enums\TripLineKind;
use App\Models\Itinerary;
use App\Models\Lead;
use App\Models\Trip;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Turns a saved plan into a booked trip: flight where Duffel is configured,
 * a recorded lead for every matched vendor, and a line-by-line total.
 *
 * Everything is test-mode — no real money moves.
 */
class TripConfirmer
{
    public function __construct(private readonly DuffelFlights $flights) {}

    public function confirm(Itinerary $itinerary, string $passengerName, string $email, string $origin): Trip
    {
        $depart = now()->addDays(21);
        $return = $depart->copy()->addDays($itinerary->days);
        $destination = strtoupper($itinerary->destination_airport ?: 'KIN');

        $lines = [];
        $flightReference = null;
        $flightCurrency = null;

        $flight = $this->bookFlight($origin, $destination, $depart->toDateString(), $return->toDateString(), $passengerName, $email);

        if ($flight['booked']) {
            $flightReference = $flight['reference'];
            $flightCurrency = $flight['currency'];
        }

        $lines[] = $flight['line'];

        return DB::transaction(function () use ($itinerary, $passengerName, $email, $origin, $depart, $return, $lines, $flightReference, $flightCurrency) {
            // Every matched vendor is booked as a recorded lead.
            foreach ($itinerary->vendors as $vendor) {
                $this->recordLead($vendor, $itinerary, $passengerName, $email, $depart->toDateString(), $return->toDateString());

                $lines[] = [
                    'kind' => TripLineKind::Vendor->value,
                    'label' => $vendor->name,
                    'detail' => "{$vendor->specialty} · booked, awaiting WhatsApp confirmation",
                    'amount' => $vendor->price_from,
                    'currency' => 'USD',
                ];
            }

            $total = round(collect($lines)->sum(fn (array $l) => (float) ($l['amount'] ?? 0)), 2);

            $trip = Trip::create([
                'id' => 'trip-'.substr(Str::uuid()->toString(), 0, 8),
                'itinerary_id' => $itinerary->id,
                'passenger' => $passengerName,
                'email' => $email,
                'origin' => $origin,
                'depart_date' => $depart->toDateString(),
                'return_date' => $return->toDateString(),
                'flight_booking_reference' => $flightReference,
                'total_amount' => $total,
                'total_currency' => $flightCurrency ?? 'USD',
                'status' => 'confirmed',
                'sandbox' => true,
            ]);

            foreach (array_values($lines) as $position => $line) {
                $trip->lines()->create([...$line, 'position' => $position]);
            }

            return $trip->load('lines');
        });
    }

    /**
     * A failed flight booking must not fail the whole trip — it downgrades to
     * an informational line telling the traveller to search manually.
     *
     * @return array{booked: bool, reference: ?string, currency: ?string, line: array<string, mixed>}
     */
    private function bookFlight(string $origin, string $destination, string $departDate, string $returnDate, string $passengerName, string $email): array
    {
        $miss = fn (string $detail) => [
            'booked' => false,
            'reference' => null,
            'currency' => null,
            'line' => [
                'kind' => TripLineKind::Note->value,
                'label' => "Flight {$origin} → {$destination}",
                'detail' => $detail,
                'amount' => null,
                'currency' => 'USD',
            ],
        ];

        if (! $this->flights->enabled()) {
            return $miss('Auto-booking not configured — use the Flights search link');
        }

        try {
            $offers = $this->flights->search($origin, $destination, $departDate, $returnDate);
            $cheapest = collect($offers)->sortBy(fn (array $o) => (float) $o['totalAmount'])->first();

            [$givenName, $familyName] = $this->splitName($passengerName);

            $booked = $this->flights->book($cheapest['offerId'], $givenName, $familyName, $email);

            return [
                'booked' => true,
                'reference' => $booked['bookingReference'],
                'currency' => $booked['totalCurrency'],
                'line' => [
                    'kind' => TripLineKind::Flight->value,
                    'label' => "Round-trip flight {$origin} → {$destination}",
                    'detail' => "{$booked['airline']} · confirmation {$booked['bookingReference']} (sandbox)",
                    'amount' => (float) $booked['totalAmount'],
                    'currency' => $booked['totalCurrency'],
                ],
            ];
        } catch (\Throwable $e) {
            report($e);

            return $miss("Could not auto-book ({$e->getMessage()}) — search manually");
        }
    }

    private function recordLead(Vendor $vendor, Itinerary $itinerary, string $name, string $email, string $departDate, string $returnDate): void
    {
        Lead::create([
            'id' => 'lead-'.substr(Str::uuid()->toString(), 0, 8),
            'vendor_id' => $vendor->id,
            'itinerary_id' => $itinerary->id,
            'name' => $name,
            'contact' => $email,
            'message' => "Trip confirmed via Kairi — {$itinerary->title} ({$departDate} to {$returnDate}). ".$vendor->pivot->reason,
        ]);
    }

    /** @return array{0: string, 1: string} */
    private function splitName(string $full): array
    {
        $parts = preg_split('/\s+/', trim($full)) ?: [];
        $given = array_shift($parts) ?: 'Kairi';

        return [$given, implode(' ', $parts) ?: 'Traveller'];
    }
}
