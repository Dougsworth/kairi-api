<?php

use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(fn () => actingAsClient());

/** Shape a MiniMax chat-completion response around a given answer. */
function minimaxReturns(array $answer, string $finishReason = 'stop'): array
{
    return [
        'base_resp' => ['status_code' => 0, 'status_msg' => 'success'],
        'choices' => [[
            'finish_reason' => $finishReason,
            'message' => ['content' => '<think>weighing it up</think>'.json_encode($answer)],
        ]],
    ];
}

it('replies with grounded map pins', function () {
    Http::fake(['api.minimax.io/*' => Http::response(minimaxReturns([
        'reply' => 'Portland is your spot.',
        'vibe' => 'quiet coast',
        'interests' => ['quiet coves', 'jerk'],
        'places' => [
            ['id' => 'frenchmans-cove', 'why' => 'Stays empty on weekday mornings.'],
            // Not in the registry — must be dropped rather than pinned.
            ['id' => 'atlantis', 'why' => 'Invented by the model.'],
        ],
        'suggestedActions' => ['keep_chatting', 'teleport'],
    ]))]);

    $response = $this->postJson('/v1/chat', ['message' => 'quiet coves and good food'])->assertOk();

    expect($response->json('reply'))->toBe('Portland is your spot.')
        ->and($response->json('vibe'))->toBe('quiet coast')
        ->and($response->json('places'))->toHaveCount(1)
        ->and($response->json('places.0.id'))->toBe('frenchmans-cove')
        ->and($response->json('places.0.coords.latitude'))->toBe(18.1747)
        // "teleport" is not a real action and must not survive.
        ->and($response->json('suggestedActions'))->toBe(['keep_chatting']);
});

it('attaches nearby guides when it suggests finding them', function () {
    Vendor::create([
        'id' => 'v-portland', 'name' => 'Asha Campbell', 'type' => 'guide',
        'specialty' => 'Waterfall hikes', 'parish' => 'Portland',
        'bio' => 'Knows which rivers stay quiet on a weekday.', 'verified' => true,
    ]);
    Vendor::create([
        'id' => 'v-cook', 'name' => 'Miss P', 'type' => 'food',
        'specialty' => 'Cook shop', 'parish' => 'Portland',
        'bio' => 'Serves whatever came off the boat that morning.', 'verified' => true,
    ]);

    Http::fake(['api.minimax.io/*' => Http::response(minimaxReturns([
        'reply' => 'A guide would help here.',
        'vibe' => null,
        'interests' => [],
        'places' => [['id' => 'frenchmans-cove', 'why' => 'Quiet.']],
        'suggestedActions' => ['find_guides'],
    ]))]);

    $response = $this->postJson('/v1/chat', ['message' => 'find me someone local'])->assertOk();

    // Only guides, and only the ones in a pinned parish.
    expect($response->json('guides'))->toHaveCount(1)
        ->and($response->json('guides.0.name'))->toBe('Asha Campbell');
});

it('retries once with a larger budget when the answer is cut short', function () {
    Http::fakeSequence()
        ->push(minimaxReturns(['reply' => 'truncated'], finishReason: 'length'))
        ->push(minimaxReturns([
            'reply' => 'Second attempt worked.',
            'vibe' => null, 'interests' => [], 'places' => [], 'suggestedActions' => [],
        ]));

    $this->postJson('/v1/chat', ['message' => 'hi'])
        ->assertOk()
        ->assertJsonPath('reply', 'Second attempt worked.');

    Http::assertSentCount(2);
});

it('surfaces a MiniMax failure hidden behind a 200', function () {
    // MiniMax answers 200 even when the request failed.
    Http::fake(['api.minimax.io/*' => Http::response([
        'base_resp' => ['status_code' => 1004, 'status_msg' => 'invalid api key'],
    ])]);

    $this->postJson('/v1/chat', ['message' => 'hi'])
        ->assertStatus(502)
        ->assertJsonPath('error', 'MiniMax error 1004: invalid api key');
});

it('needs something to reply to', function () {
    $this->postJson('/v1/chat', [])
        ->assertStatus(400)
        ->assertJson(['error' => 'Say something to Kairi first.']);
});

it('serves the curated place registry', function () {
    $this->getJson('/v1/places')
        ->assertOk()
        ->assertJsonCount(10, 'places')
        ->assertJsonPath('places.0.id', 'blue-lagoon');
});
