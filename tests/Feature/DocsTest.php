<?php

use App\Support\EndpointGuide;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;

/*
 * The documentation is generated from the routes, which is the point: it can't
 * describe an API we don't serve. These tests hold that promise in place.
 */

it('serves the reference and the spec', function () {
    $this->get('/docs')->assertOk();
    $this->getJson('/openapi.json')->assertOk();
});

it('points the spec at the root, not at /api', function () {
    // apiPrefix is '' in bootstrap/app.php, so a server of /api would send
    // every "Try It" request to a 404.
    $server = $this->getJson('/openapi.json')->json('servers.0.url');

    expect($server)->not->toEndWith('/api');
});

it('documents which endpoints need a token', function () {
    $spec = $this->getJson('/openapi.json')->json();

    expect(data_get($spec, 'paths./v1/plan.post.security'))->toBeNull()
        ->and(data_get($spec, 'paths./v1/vendors.get.security'))->toBe([]);
});

it('serves the endpoint guide', function () {
    $this->get('/docs/endpoints')
        ->assertOk()
        ->assertSee('Every endpoint, in the order you', false)
        ->assertSee('Build the itinerary');
});

it('lists every documented route on the guide', function () {
    $response = $this->get('/docs/endpoints')->assertOk();

    $paths = collect(RouteFacade::getRoutes()->getRoutes())
        ->filter(fn (Route $route) => str_starts_with($route->uri, 'v1/'))
        ->map(fn (Route $route) => '/'.$route->uri)
        ->unique();

    expect($paths)->not->toBeEmpty();

    foreach ($paths as $path) {
        expect($response->getContent())->toContain($path);
    }
});

it('opens the guide with the core flow in calling order', function () {
    $spec = $this->getJson('/openapi.json')->json();

    $core = app(EndpointGuide::class)->groups($spec)->firstWhere('key', 'core');

    expect($core['endpoints']->pluck('path')->all())->toBe([
        '/v1/extract',
        '/v1/plan',
        '/v1/itineraries/{id}',
        '/v1/trips/confirm',
        '/v1/trips/{id}',
    ]);
});

it('reads auth and rate limits off the routes themselves', function () {
    $spec = $this->getJson('/openapi.json')->json();

    $endpoints = app(EndpointGuide::class)->groups($spec)
        ->flatMap(fn (array $group) => $group['endpoints'])
        ->keyBy(fn (array $endpoint) => $endpoint['method'].' '.$endpoint['path']);

    expect($endpoints['POST /v1/plan']['authenticated'])->toBeTrue()
        ->and($endpoints['POST /v1/plan']['rateLimit'])->toBe(config('kairi.rate_limits.plan'))
        ->and($endpoints['GET /v1/vendors']['authenticated'])->toBeFalse()
        ->and($endpoints['GET /v1/vendors']['rateLimit'])->toBeNull();
});

it('links every endpoint to its operation in the reference', function () {
    $spec = $this->getJson('/openapi.json')->json();

    $missing = app(EndpointGuide::class)->groups($spec)
        ->flatMap(fn (array $group) => $group['endpoints'])
        ->filter(fn (array $endpoint) => ! $endpoint['operationId'])
        ->pluck('path');

    expect($missing)->toBeEmpty();
});
