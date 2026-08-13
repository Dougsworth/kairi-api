<?php

namespace App\Http\Controllers;

use App\Services\DuffelFlights;
use Illuminate\Http\JsonResponse;

class ServiceController extends Controller
{
    /**
     * Endpoint index.
     *
     * What this API serves, in one response.
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'name' => 'kairi-api',
            'tagline' => 'See it. Paste it. Go.',
            'docs' => 'Open /docs in a browser for interactive API documentation.',
            'openapi' => '/openapi.json',
            'endpoints' => [
                'GET /health' => 'liveness',
                'POST /v1/chat' => '{message, history?} → chat with Kairi: reply, vibe, interests, map pins, next actions',
                'GET /v1/places' => 'curated places with map coordinates',
                'POST /v1/extract' => '{url} → reel metadata (caption, author, hashtags, thumbnail)',
                'POST /v1/plan' => '{url} or {interests} → AI itinerary + matched local vendors (saved, shareable)',
                'GET /v1/itineraries' => 'recent plans',
                'GET /v1/itineraries/:id' => 'one plan by id',
                'GET /v1/vendors' => 'local vendor directory (?type=&parish=)',
                'POST /v1/vendors' => 'register a vendor',
                'POST /v1/vendors/:id/contact' => 'send a booking enquiry to a vendor',
            ],
        ]);
    }

    /**
     * Liveness.
     *
     * Reports whether the AI planner and the flight provider are configured. Point
     * your uptime monitor here.
     */
    public function health(DuffelFlights $flights): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'ai' => ['minimax' => (bool) config('kairi.minimax.key')],
            'flights' => $flights->enabled(),
            'time' => now()->toIso8601String(),
        ]);
    }
}
