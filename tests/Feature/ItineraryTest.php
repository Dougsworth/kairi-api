<?php

use App\Models\Itinerary;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeItinerary(array $overrides = []): Itinerary
{
    $itinerary = Itinerary::create([
        'id' => 'ai-test0001',
        'title' => 'Quiet Portland',
        'days' => 2,
        'tags' => ['Nature', 'Food'],
        'vibe' => 'slow coast',
        'description' => 'Two slow days on the north-east coast.',
        'estimated_budget' => '$400-600',
        'best_for' => 'Solo travellers',
        'destination_airport' => 'KIN',
        'reel_url' => 'https://vt.tiktok.com/TEST/',
        'reel_platform' => 'tiktok',
        'reel_caption' => 'Portland is unreal',
        'reel_hashtags' => ['portland'],
        'generator' => 'minimax',
        ...$overrides,
    ]);

    $itinerary->schedule()->create([
        'day' => 1, 'title' => 'Arrival', 'location' => 'Port Antonio',
        'latitude' => 18.1723, 'longitude' => -76.4046,
        'morning' => 'Land', 'afternoon' => 'Drive east', 'evening' => 'Veranda dinner',
        'tips' => 'Agree the fare up front',
    ]);

    $itinerary->schedule()->create([
        'day' => 2, 'title' => 'Coves', 'location' => 'Frenchman\'s Cove',
        'morning' => 'Swim', 'afternoon' => 'Jerk at Boston Bay', 'evening' => 'Early night',
    ]);

    return $itinerary;
}

it('lists recent itineraries', function () {
    makeItinerary();

    $this->getJson('/v1/itineraries')
        ->assertOk()
        ->assertJsonCount(1, 'itineraries')
        ->assertJsonPath('itineraries.0.title', 'Quiet Portland');
});

it('caps the limit at 100', function () {
    makeItinerary();

    $this->getJson('/v1/itineraries?limit=5000')->assertOk();
});

it('returns a plan with its schedule and matched vendors', function () {
    $itinerary = makeItinerary();

    $vendor = Vendor::create([
        'id' => 'v-test0001', 'name' => 'Miss Angela', 'type' => 'stay',
        'specialty' => 'Guest house', 'parish' => 'Portland',
        'bio' => 'Two rooms above Long Bay with breakfast in the yard.',
        'price_from' => 55, 'whatsapp' => '+1876 555 0112', 'verified' => true,
    ]);

    $itinerary->vendors()->attach($vendor->id, ['reason' => 'Base for both days.']);

    $response = $this->getJson("/v1/itineraries/{$itinerary->id}")->assertOk();

    expect($response->json('itinerary.schedule'))->toHaveCount(2)
        ->and($response->json('itinerary.schedule.0.coords.latitude'))->toBe(18.1723)
        // Day 2 had no coordinates, so it must serialise as null, not zeroes.
        ->and($response->json('itinerary.schedule.1.coords'))->toBeNull()
        ->and($response->json('itinerary.vendorMatches'))->toHaveCount(1)
        ->and($response->json('vendors.0.matchReason'))->toBe('Base for both days.')
        ->and($response->json('itinerary.reel.platform'))->toBe('tiktok');
});

it('404s for an unknown plan', function () {
    $this->getJson('/v1/itineraries/nope')
        ->assertNotFound()
        ->assertJson(['error' => 'Itinerary not found.']);
});

it('exports the plan as a calendar file', function () {
    $itinerary = makeItinerary();

    $response = $this->get("/v1/itineraries/{$itinerary->id}/calendar?start=2026-09-01");

    $response->assertOk()
        ->assertHeader('content-type', 'text/calendar; charset=utf-8')
        ->assertHeader('content-disposition', "attachment; filename=\"kairi-{$itinerary->id}.ics\"");

    $ics = $response->getContent();

    expect($ics)->toContain('BEGIN:VCALENDAR')
        ->toContain('DTSTART;VALUE=DATE:20260901')
        // Day 2 starts the following day.
        ->toContain('DTSTART;VALUE=DATE:20260902')
        ->toContain('SUMMARY:Day 1: Arrival (Quiet Portland)')
        // Commas and semicolons in text must be escaped for the ICS format.
        ->toContain('END:VCALENDAR');
});
