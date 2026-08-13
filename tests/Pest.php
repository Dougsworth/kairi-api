<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

/*
 * Feature tests boot the full application, so they get Laravel's TestCase.
 * Unit tests stay plain and fast.
 */

pest()->extend(Tests\TestCase::class)->in('Feature');

/**
 * Authenticate as an API client — the mobile app, web portal, or dashboard.
 * Every write endpoint is behind a token, so tests that POST need this.
 */
function actingAsClient(): User
{
    $client = User::factory()->create(['name' => 'test client']);

    Sanctum::actingAs($client, ['*']);

    return $client;
}
