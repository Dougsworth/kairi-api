<?php

namespace Database\Seeders;

use App\Models\Itinerary;
use App\Models\ItineraryDay;
use App\Models\Lead;
use App\Models\Trip;
use App\Models\TripLine;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Carries the JSON-file store into Postgres. This is a one-time migration of
 * real data, not demo fixtures — it must be lossless and rerunnable.
 */
class KairiDataSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/db.json');

        if (! is_file($path)) {
            $this->command->warn("No db.json at {$path} — skipping data migration.");

            return;
        }

        $db = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($db) {
            $this->seedVendors($db['vendors'] ?? []);
            $this->seedItineraries($db['itineraries'] ?? []);
            $this->seedTrips($db['trips'] ?? []);
            $this->seedLeads($db['leads'] ?? []);
        });

        $this->command->info(sprintf(
            'Migrated %d vendors, %d itineraries (%d days), %d trips, %d leads.',
            Vendor::count(),
            Itinerary::count(),
            ItineraryDay::count(),
            Trip::count(),
            Lead::count(),
        ));
    }

    private function seedVendors(array $vendors): void
    {
        foreach ($vendors as $v) {
            Vendor::updateOrCreate(['id' => $v['id']], [
                'name' => $v['name'],
                'type' => $v['type'],
                'specialty' => $v['specialty'],
                'parish' => $v['parish'],
                'bio' => $v['bio'],
                'price_from' => $v['priceFrom'] ?? null,
                'whatsapp' => $v['whatsapp'] ?? null,
                'instagram' => $v['instagram'] ?? null,
                'avatar' => $v['avatar'] ?? null,
                'rating' => $v['rating'] ?? null,
                'reviews' => $v['reviews'] ?? 0,
                'quotes' => $v['quotes'] ?? null,
                'verified' => $v['verified'] ?? false,
                'sample' => $v['sample'] ?? false,
                'created_at' => $this->at($v['createdAt'] ?? null),
                'updated_at' => $this->at($v['createdAt'] ?? null),
            ]);
        }
    }

    private function seedItineraries(array $itineraries): void
    {
        foreach ($itineraries as $it) {
            $reel = $it['reel'] ?? [];

            $itinerary = Itinerary::updateOrCreate(['id' => $it['id']], [
                'title' => $it['title'],
                'days' => $it['days'] ?? count($it['schedule'] ?? []),
                'tags' => $it['tags'] ?? [],
                'vibe' => $it['vibe'] ?? null,
                'description' => $it['description'] ?? '',
                'estimated_budget' => $it['estimatedBudget'] ?? '',
                'best_for' => $it['bestFor'] ?? '',
                'reel_destination' => $it['reelDestination'] ?? null,
                'destination_airport' => $it['destinationAirport'] ?? null,
                // Chat-planned itineraries carry an empty reel url — store null.
                'reel_url' => ($reel['url'] ?? '') !== '' ? $reel['url'] : null,
                'reel_platform' => $reel['platform'] ?? 'other',
                'reel_author' => $reel['author'] ?? null,
                'reel_caption' => $reel['caption'] ?? '',
                'reel_hashtags' => $reel['hashtags'] ?? [],
                'reel_thumbnail_url' => $reel['thumbnailUrl'] ?? null,
                'generator' => $it['generator'] ?? 'minimax',
                'created_at' => $this->at($it['createdAt'] ?? null),
                'updated_at' => $this->at($it['createdAt'] ?? null),
            ]);

            foreach ($it['schedule'] ?? [] as $day) {
                ItineraryDay::updateOrCreate(
                    ['itinerary_id' => $itinerary->id, 'day' => $day['day']],
                    [
                        'title' => $day['title'],
                        'location' => $day['location'],
                        'latitude' => $day['coords']['latitude'] ?? null,
                        'longitude' => $day['coords']['longitude'] ?? null,
                        'morning' => $day['morning'] ?? '',
                        'afternoon' => $day['afternoon'] ?? '',
                        'evening' => $day['evening'] ?? '',
                        'tips' => $day['tips'] ?? null,
                    ]
                );
            }

            // The array of {vendorId, reason} becomes pivot rows.
            $matches = collect($it['vendorMatches'] ?? [])
                ->filter(fn ($m) => Vendor::whereKey($m['vendorId'])->exists())
                ->mapWithKeys(fn ($m) => [$m['vendorId'] => ['reason' => $m['reason']]])
                ->all();

            $itinerary->vendors()->sync($matches);
        }
    }

    private function seedTrips(array $trips): void
    {
        foreach ($trips as $t) {
            $trip = Trip::updateOrCreate(['id' => $t['id']], [
                'itinerary_id' => $t['itineraryId'],
                'passenger' => $t['passenger'],
                'email' => $t['email'] ?? null,
                'origin' => $t['origin'] ?? null,
                'depart_date' => $t['departDate'],
                'return_date' => $t['returnDate'],
                'flight_booking_reference' => $t['flightBookingReference'] ?? null,
                'total_amount' => $t['totalAmount'] ?? 0,
                'total_currency' => $t['totalCurrency'] ?? 'USD',
                'status' => $t['status'] ?? 'confirmed',
                'sandbox' => $t['sandbox'] ?? true,
                'created_at' => $this->at($t['createdAt'] ?? null),
                'updated_at' => $this->at($t['createdAt'] ?? null),
            ]);

            $trip->lines()->delete();

            foreach (array_values($t['lines'] ?? []) as $i => $line) {
                TripLine::create([
                    'trip_id' => $trip->id,
                    'kind' => $line['kind'],
                    'label' => $line['label'],
                    'detail' => $line['detail'] ?? null,
                    'amount' => $line['amount'],
                    'currency' => $line['currency'] ?? 'USD',
                    'position' => $i,
                ]);
            }
        }
    }

    private function seedLeads(array $leads): void
    {
        foreach ($leads as $l) {
            Lead::updateOrCreate(['id' => $l['id']], [
                'vendor_id' => $l['vendorId'],
                'itinerary_id' => $l['itineraryId'] ?? null,
                'name' => $l['name'] ?? null,
                'contact' => $l['contact'],
                'message' => $l['message'] ?? null,
                'created_at' => $this->at($l['createdAt'] ?? null),
                'updated_at' => $this->at($l['createdAt'] ?? null),
            ]);
        }
    }

    private function at(?string $iso): Carbon
    {
        return $iso ? Carbon::parse($iso) : now();
    }
}
