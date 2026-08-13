<?php

use App\Models\Itinerary;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
 * The rule: reads are public so a shared trip link opens for anyone, writes
 * need a token because they cost money or change data.
 */

it('lets anyone read', function (string $path) {
    Vendor::create([
        'id' => 'v-open', 'name' => 'Asha Campbell', 'type' => 'guide',
        'specialty' => 'Waterfall hikes', 'parish' => 'Portland',
        'bio' => 'Knows which rivers stay quiet on a weekday.', 'verified' => true,
    ]);

    Itinerary::create([
        'id' => 'ai-open', 'title' => 'Quiet Portland', 'days' => 2,
        'tags' => ['Nature'], 'description' => 'Two slow days.',
        'estimated_budget' => '$400', 'best_for' => 'Solo',
        'reel_platform' => 'other', 'reel_caption' => '', 'reel_hashtags' => [],
        'generator' => 'minimax',
    ]);

    $this->getJson($path)->assertOk();
})->with([
    '/',
    '/health',
    '/v1/places',
    '/v1/vendors',
    '/v1/itineraries',
    '/v1/itineraries/ai-open',
]);

it('turns away writes with no token', function (string $method, string $path) {
    $this->json($method, $path, [])
        ->assertStatus(401)
        ->assertJson(['error' => 'This endpoint needs an API token. Send it as: Authorization: Bearer <token>']);
})->with([
    ['post', '/v1/chat'],
    ['post', '/v1/extract'],
    ['post', '/v1/plan'],
    ['post', '/v1/flights/search'],
    ['post', '/v1/flights/book'],
    ['post', '/v1/trips/confirm'],
    ['post', '/v1/vendors'],
    ['post', '/v1/vendors/v-open/contact'],
]);

it('turns away a token that is not real', function () {
    $this->withHeader('Authorization', 'Bearer not-a-real-token')
        ->postJson('/v1/vendors', [])
        ->assertStatus(401);
});

it('lets a real token through', function () {
    actingAsClient();

    // Reaches validation rather than being rejected at the door.
    $this->postJson('/v1/vendors', [])
        ->assertStatus(400)
        ->assertJsonStructure(['error']);
});

it('stops working the moment a token is revoked', function () {
    $client = User::factory()->create(['name' => 'mobile app']);
    $token = $client->createToken('mobile app')->plainTextToken;

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/v1/vendors', [])
        ->assertStatus(400);

    $client->tokens()->delete();

    // The guard caches the resolved client between requests in one test.
    $this->app['auth']->forgetGuards();

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/v1/vendors', [])
        ->assertStatus(401);
});
