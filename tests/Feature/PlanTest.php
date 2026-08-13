<?php

use App\Models\Itinerary;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function planPayload(array $overrides = []): array
{
    return [
        'reelDestination' => 'Portland, Jamaica',
        'destinationAirport' => 'KIN',
        'title' => 'Quiet Portland',
        'days' => 2,
        'tags' => ['Nature', 'Food', 'Telepathy'],
        'vibe' => 'slow coast',
        'description' => 'Two slow days.',
        'estimatedBudget' => '$400-600',
        'bestFor' => 'Solo travellers',
        'schedule' => [
            [
                'day' => 1, 'title' => 'Arrival', 'location' => 'Port Antonio',
                'coords' => ['latitude' => 18.1723, 'longitude' => -76.4046],
                'morning' => 'Land', 'afternoon' => 'Drive', 'evening' => 'Dinner', 'tips' => 'Leave early',
            ],
            [
                'day' => 2, 'title' => 'Coves', 'location' => 'Frenchman\'s Cove',
                'morning' => 'Swim', 'afternoon' => 'Jerk', 'evening' => 'Rest', 'tips' => '',
            ],
        ],
        'vendorMatches' => [
            ['vendorId' => 'v-stay', 'reason' => 'Base for both nights.'],
            ['vendorId' => 'v-ghost', 'reason' => 'This vendor does not exist.'],
        ],
        ...$overrides,
    ];
}

function fakePlanner(array $overrides = []): void
{
    Http::fake([
        'api.minimax.io/*' => Http::response([
            'base_resp' => ['status_code' => 0],
            'choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode(planPayload($overrides))]]],
        ]),
    ]);
}

beforeEach(function () {
    actingAsClient();

    Vendor::create([
        'id' => 'v-stay', 'name' => 'Seaview Cottage', 'type' => 'stay',
        'specialty' => 'Guest house', 'parish' => 'Portland',
        'bio' => 'Two rooms above Long Bay with breakfast in the yard.',
        'price_from' => 55, 'verified' => true,
    ]);
});

it('plans from free text and saves it', function () {
    fakePlanner();

    $response = $this->postJson('/v1/plan', ['interests' => 'quiet coves and jerk'])->assertOk();

    expect($response->json('itinerary.title'))->toBe('Quiet Portland')
        ->and($response->json('itinerary.schedule'))->toHaveCount(2)
        // "Telepathy" is not a valid tag and must be filtered out.
        ->and($response->json('itinerary.tags'))->toBe(['Nature', 'Food'])
        // The invented vendor must not survive.
        ->and($response->json('itinerary.vendorMatches'))->toHaveCount(1)
        ->and($response->json('vendors.0.name'))->toBe('Seaview Cottage')
        ->and(Itinerary::count())->toBe(1);
});

it('plans from a reel link', function () {
    Http::fake([
        'www.tiktok.com/oembed*' => Http::response([
            'title' => 'Portland is unreal #portland #jamaica',
            'author_unique_id' => 'someone',
            'thumbnail_url' => 'https://example.com/thumb.jpg',
        ]),
        'api.minimax.io/*' => Http::response([
            'base_resp' => ['status_code' => 0],
            'choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode(planPayload())]]],
        ]),
    ]);

    $response = $this->postJson('/v1/plan', ['url' => 'https://vt.tiktok.com/ABC123/'])->assertOk();

    expect($response->json('itinerary.reel.author'))->toBe('someone')
        ->and($response->json('itinerary.reel.hashtags'))->toBe(['portland', 'jamaica'])
        ->and($response->json('itinerary.reelDestination'))->toBe('Portland, Jamaica');
});

it('needs either a link or interests', function () {
    $this->postJson('/v1/plan', [])
        ->assertStatus(400)
        ->assertJson(['error' => 'Send a reel url, or interests text from the Kairi chat.']);
});

it('rejects a plan with no schedule', function () {
    fakePlanner(['schedule' => []]);

    $this->postJson('/v1/plan', ['interests' => 'anything'])
        ->assertStatus(502)
        ->assertJson(['error' => 'AI returned an incomplete plan — try again.']);

    expect(Itinerary::count())->toBe(0);
});

it('reads a reel without planning it', function () {
    Http::fake(['www.tiktok.com/oembed*' => Http::response([
        'title' => 'Boston Bay jerk run #jamaica',
        'author_unique_id' => 'someone',
    ])]);

    $this->postJson('/v1/extract', ['url' => 'https://vt.tiktok.com/ABC123/'])
        ->assertOk()
        ->assertJsonPath('post.platform', 'tiktok')
        ->assertJsonPath('post.author', 'someone')
        ->assertJsonPath('post.locationHints', ['Jamaica', 'Boston Bay']);
});

it('calls a dead reel dead', function () {
    Http::fake(['www.tiktok.com/oembed*' => Http::response(['code' => 400])]);

    $this->postJson('/v1/extract', ['url' => 'https://vt.tiktok.com/GONE/'])
        ->assertStatus(422)
        ->assertJsonPath('error', "Couldn't read this link — the video looks deleted, private, or mistyped.");
});
