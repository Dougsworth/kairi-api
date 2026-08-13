<?php

namespace App\Services;

use App\Exceptions\FlightsException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Flight search and test booking via Duffel's sandbox.
 *
 * With a test key (duffel_test_...) this searches real airline schedules and
 * creates real sandbox orders with a booking reference — no money, no tickets.
 */
class DuffelFlights
{
    public function enabled(): bool
    {
        return (bool) config('kairi.duffel.key');
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws FlightsException
     */
    public function search(string $origin, string $destination, string $departureDate, ?string $returnDate = null): array
    {
        $slices = [[
            'origin' => $origin,
            'destination' => $destination,
            'departure_date' => $departureDate,
        ]];

        if ($returnDate) {
            $slices[] = [
                'origin' => $destination,
                'destination' => $origin,
                'departure_date' => $returnDate,
            ];
        }

        $data = $this->request('post', '/air/offer_requests?return_offers=true', [
            'data' => [
                'slices' => $slices,
                'passengers' => [['type' => 'adult']],
                'cabin_class' => 'economy',
            ],
        ]);

        $offers = collect($data['offers'] ?? [])->take(5)->map($this->simplifyOffer(...))->values();

        if ($offers->isEmpty()) {
            throw new FlightsException('No flights found for that route and date — try another origin airport.', 404);
        }

        return $offers->all();
    }

    /**
     * @return array<string, mixed>
     *
     * @throws FlightsException
     */
    public function book(string $offerId, string $givenName, string $familyName, string $email): array
    {
        // The offer carries the passenger id, price, and currency the order needs.
        $offer = $this->request('get', "/air/offers/{$offerId}");
        $passengerId = data_get($offer, 'passengers.0.id');

        if (! $passengerId) {
            throw new FlightsException('Offer expired — search again and pick a fresh one.');
        }

        $order = $this->request('post', '/air/orders', [
            'data' => [
                'type' => 'instant',
                'selected_offers' => [$offerId],
                'payments' => [[
                    'type' => 'balance',
                    'currency' => $offer['total_currency'],
                    'amount' => $offer['total_amount'],
                ]],
                'passengers' => [[
                    'id' => $passengerId,
                    'title' => 'mr',
                    'gender' => 'm',
                    'given_name' => $givenName,
                    'family_name' => $familyName,
                    'born_on' => '1998-06-15',
                    'email' => $email,
                    'phone_number' => '+18765550100',
                ]],
            ],
        ]);

        return [
            'bookingReference' => $order['booking_reference'],
            'orderId' => $order['id'],
            'airline' => data_get($order, 'owner.name') ?? data_get($offer, 'owner.name') ?? 'Airline',
            'totalAmount' => $order['total_amount'] ?? $offer['total_amount'],
            'totalCurrency' => $order['total_currency'] ?? $offer['total_currency'],
            'passenger' => "{$givenName} {$familyName}",
        ];
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     *
     * @throws FlightsException
     */
    private function request(string $method, string $path, array $body = []): array
    {
        $response = $this->client()->{$method}(config('kairi.duffel.url').$path, $body);

        if ($response->failed()) {
            throw new FlightsException(
                data_get($response->json(), 'errors.0.message') ?? "Duffel error {$response->status()}"
            );
        }

        return $response->json('data') ?? [];
    }

    private function client(): PendingRequest
    {
        $key = config('kairi.duffel.key');

        if (! $key) {
            throw new FlightsException('Flight booking is not configured (missing DUFFEL_API_KEY).', 503);
        }

        return Http::withToken($key)
            ->withHeaders(['Duffel-Version' => config('kairi.duffel.version')])
            ->acceptJson()
            ->timeout(config('kairi.duffel.timeout'));
    }

    /**
     * @param  array<string, mixed>  $offer
     * @return array<string, mixed>
     */
    private function simplifyOffer(array $offer): array
    {
        return [
            'offerId' => $offer['id'],
            'airline' => data_get($offer, 'owner.name', 'Airline'),
            'totalAmount' => $offer['total_amount'],
            'totalCurrency' => $offer['total_currency'],
            'slices' => collect($offer['slices'] ?? [])->map(function (array $slice) {
                $segments = collect($slice['segments'] ?? []);

                return [
                    'origin' => data_get($segments->first(), 'origin.iata_code') ?? data_get($slice, 'origin.iata_code', ''),
                    'destination' => data_get($segments->last(), 'destination.iata_code') ?? data_get($slice, 'destination.iata_code', ''),
                    'departingAt' => data_get($segments->first(), 'departing_at', ''),
                    'arrivingAt' => data_get($segments->last(), 'arriving_at', ''),
                    'stops' => max(0, $segments->count() - 1),
                ];
            })->all(),
        ];
    }
}
