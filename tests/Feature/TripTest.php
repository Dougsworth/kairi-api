<?php

use App\Models\Itinerary;
use App\Models\Lead;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(fn () => actingAsClient());

function tripItinerary(): Itinerary
{
    $itinerary = Itinerary::create([
        'id' => 'ai-trip0001', 'title' => 'Quiet Portland', 'days' => 4,
        'tags' => ['Nature'], 'description' => 'Slow days.',
        'estimated_budget' => '$400', 'best_for' => 'Solo', 'destination_airport' => 'KIN',
        'reel_platform' => 'other', 'reel_caption' => '', 'reel_hashtags' => [],
        'generator' => 'minimax',
    ]);

    $stay = Vendor::create([
        'id' => 'v-stay', 'name' => 'Seaview Cottage', 'type' => 'stay',
        'specialty' => 'Guest house', 'parish' => 'Portland',
        'bio' => 'Two rooms above Long Bay with breakfast in the yard.',
        'price_from' => 55, 'verified' => true,
    ]);

    $food = Vendor::create([
        'id' => 'v-food', 'name' => "Miss P's", 'type' => 'food',
        'specialty' => 'Cook shop', 'parish' => 'Portland',
        'bio' => 'Serves whatever came off the boat that morning.',
        'price_from' => 8, 'verified' => true,
    ]);

    $itinerary->vendors()->attach([
        $stay->id => ['reason' => 'Base for the trip.'],
        $food->id => ['reason' => 'Breakfast on day two.'],
    ]);

    return $itinerary;
}

it('confirms a trip and books every matched vendor as a lead', function () {
    $itinerary = tripItinerary();

    $response = $this->postJson('/v1/trips/confirm', [
        'itineraryId' => $itinerary->id,
        'passengerName' => 'Doug Byfield',
        'email' => 'doug@example.com',
        'origin' => 'jfk',
    ])->assertOk();

    expect($response->json('trip.origin'))->toBe('JFK')
        ->and($response->json('trip.status'))->toBe('confirmed')
        ->and($response->json('trip.sandbox'))->toBeTrue()
        // One note line for the unbooked flight, plus one line per vendor.
        ->and($response->json('trip.lines'))->toHaveCount(3)
        ->and($response->json('trip.lines.0.kind'))->toBe('note')
        ->and($response->json('trip.lines.0.amount'))->toBeNull()
        // JSON renders a whole float without its decimal part, so compare loosely.
        ->and($response->json('trip.totalAmount'))->toEqual(63)
        ->and(Lead::count())->toBe(2);
});

it('returns the trip in a stable line order', function () {
    $itinerary = tripItinerary();

    $id = $this->postJson('/v1/trips/confirm', ['itineraryId' => $itinerary->id])
        ->json('trip.id');

    $response = $this->getJson("/v1/trips/{$id}")->assertOk();

    expect($response->json('trip.lines.0.kind'))->toBe('note')
        ->and($response->json('itinerary.title'))->toBe('Quiet Portland')
        // Defaults fill in when the caller sends no passenger details.
        ->and($response->json('trip.passenger'))->toBe('Kairi Traveller');
});

it('books a flight when Duffel is configured', function () {
    config(['kairi.duffel.key' => 'duffel_test_fake']);
    $itinerary = tripItinerary();

    Http::fake([
        'api.duffel.com/air/offer_requests*' => Http::response(['data' => ['offers' => [
            ['id' => 'off_expensive', 'total_amount' => '900.00', 'total_currency' => 'USD', 'owner' => ['name' => 'Pricey Air'], 'slices' => []],
            ['id' => 'off_cheap', 'total_amount' => '410.50', 'total_currency' => 'USD', 'owner' => ['name' => 'Caribbean Air'], 'slices' => []],
        ]]]),
        'api.duffel.com/air/offers/*' => Http::response(['data' => [
            'passengers' => [['id' => 'pas_1']], 'total_amount' => '410.50',
            'total_currency' => 'USD', 'owner' => ['name' => 'Caribbean Air'],
        ]]),
        'api.duffel.com/air/orders' => Http::response(['data' => [
            'booking_reference' => 'KAIRI7', 'id' => 'ord_1',
            'total_amount' => '410.50', 'total_currency' => 'USD',
            'owner' => ['name' => 'Caribbean Air'],
        ]]),
    ]);

    $response = $this->postJson('/v1/trips/confirm', ['itineraryId' => $itinerary->id])->assertOk();

    expect($response->json('trip.flightBookingReference'))->toBe('KAIRI7')
        ->and($response->json('trip.lines.0.kind'))->toBe('flight')
        // The cheapest offer wins, not the first one returned.
        ->and($response->json('trip.lines.0.amount'))->toEqual(410.5)
        ->and($response->json('trip.totalAmount'))->toEqual(473.5);
});

it('still confirms the trip when the flight booking fails', function () {
    config(['kairi.duffel.key' => 'duffel_test_fake']);
    $itinerary = tripItinerary();

    Http::fake(['api.duffel.com/*' => Http::response(['errors' => [['message' => 'Route unavailable']]], 422)]);

    $response = $this->postJson('/v1/trips/confirm', ['itineraryId' => $itinerary->id])->assertOk();

    expect($response->json('trip.lines.0.kind'))->toBe('note')
        ->and($response->json('trip.lines.0.detail'))->toContain('Route unavailable')
        // Vendors are still booked even though the flight fell through.
        ->and(Lead::count())->toBe(2);
});

it('404s for an unknown plan', function () {
    $this->postJson('/v1/trips/confirm', ['itineraryId' => 'nope'])
        ->assertNotFound()
        ->assertJson(['error' => 'Itinerary not found.']);
});
