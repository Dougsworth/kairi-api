<?php

namespace App\Support;

use Illuminate\Routing\Route;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Support\Str;

/**
 * The endpoint list ordered by how much use each one gets, rather than
 * alphabetically the way the generated reference has to be.
 *
 * The routes come from the router and the operation ids from the OpenAPI
 * document, so the page cannot list an endpoint that does not exist or miss one
 * that does. Only the grouping and the prose below are written by hand — an
 * endpoint nobody has curated still shows up, in `Everything else`, rather than
 * quietly going missing.
 */
class EndpointGuide
{
    /**
     * @var array<string, array{title: string, blurb: string, numbered?: bool}>
     */
    private const GROUPS = [
        'core' => [
            'title' => 'The core flow',
            'blurb' => 'Paste a reel, get a trip, book it. Five calls in order — everything below this is a detour off this path.',
            'numbered' => true,
        ],
        'discovery' => [
            'title' => 'Discovery',
            'blurb' => 'What someone touches before they commit to a plan. All public, all cheap to call.',
        ],
        'booking' => [
            'title' => 'Booking, piece by piece',
            'blurb' => 'Confirm does all of this in one call. Reach for these when you want to drive the steps yourself.',
        ],
        'supply' => [
            'title' => 'Supply side',
            'blurb' => 'The vendor end of the marketplace.',
        ],
        'ops' => [
            'title' => 'Service',
            'blurb' => 'For your monitoring, not your users.',
        ],
        'other' => [
            'title' => 'Everything else',
            'blurb' => 'Routes the guide has not been written for yet.',
        ],
    ];

    /**
     * Keyed by `METHOD /path`, matching the router.
     *
     * @var array<string, array{group: string, title: string, blurb: string, costs?: string}>
     */
    private const ENDPOINTS = [
        'POST /v1/extract' => [
            'group' => 'core',
            'title' => 'Read a reel',
            'blurb' => 'An Instagram or TikTok URL in; caption, author, hashtags and thumbnail out. Call it on its own to show someone what you found before spending a planning call on it.',
        ],
        'POST /v1/plan' => [
            'group' => 'core',
            'title' => 'Build the itinerary',
            'blurb' => 'A reel URL or a list of interests in; a saved, shareable day-by-day plan out, with local vendors already matched to it. This is the endpoint the product is built around.',
            'costs' => 'MiniMax',
        ],
        'GET /v1/itineraries/{id}' => [
            'group' => 'core',
            'title' => 'Open a plan',
            'blurb' => 'The plan with its schedule and vendors. Public on purpose: a shared trip link has to open for someone with no app installed.',
        ],
        'POST /v1/trips/confirm' => [
            'group' => 'core',
            'title' => 'Confirm the trip',
            'blurb' => 'One call: books the flight where Duffel is configured, records every matched vendor as a lead, and returns a cost breakdown.',
            'costs' => 'Duffel',
        ],
        'GET /v1/trips/{id}' => [
            'group' => 'core',
            'title' => 'Read the trip back',
            'blurb' => 'The confirmed trip with its cost lines and the itinerary it came from.',
        ],

        'POST /v1/chat' => [
            'group' => 'discovery',
            'title' => 'Talk to Kairi',
            'blurb' => 'A message and optional history in; a reply, a read on the vibe, the interests it picked up, map pins and suggested next actions out. When the reply points at guides, matching vendors ride along.',
            'costs' => 'MiniMax',
        ],
        'GET /v1/vendors' => [
            'group' => 'discovery',
            'title' => 'Vendor directory',
            'blurb' => 'Filter with ?type= and ?parish=. Verified vendors sort first. This is what the marketing site renders.',
        ],
        'GET /v1/places' => [
            'group' => 'discovery',
            'title' => 'Curated places',
            'blurb' => 'The map pins Kairi plans around, with coordinates. Static — cache it and stop asking.',
        ],
        'GET /v1/itineraries' => [
            'group' => 'discovery',
            'title' => 'Recent plans',
            'blurb' => 'Newest first. ?limit= defaults to 20 and is capped at 100.',
        ],

        'POST /v1/flights/search' => [
            'group' => 'booking',
            'title' => 'Search flights',
            'blurb' => 'Offers for an origin, destination and dates. Every response carries sandbox: true.',
            'costs' => 'Duffel',
        ],
        'POST /v1/flights/book' => [
            'group' => 'booking',
            'title' => 'Book an offer',
            'blurb' => 'Books an offer id from a search. Sandbox: the call is real, the ticket is not, and no card is charged.',
            'costs' => 'Duffel',
        ],
        'POST /v1/vendors/{id}/contact' => [
            'group' => 'booking',
            'title' => 'Send an enquiry',
            'blurb' => 'Records the enquiry as a lead and hands back a prefilled WhatsApp link addressed to the vendor.',
        ],
        'GET /v1/itineraries/{id}/calendar' => [
            'group' => 'booking',
            'title' => 'Download the .ics',
            'blurb' => 'One all-day event per day of the plan. ?start=YYYY-MM-DD sets day one; the default is three weeks out.',
        ],

        'POST /v1/vendors' => [
            'group' => 'supply',
            'title' => 'Register a vendor',
            'blurb' => 'Creates the vendor unverified — verification is a human decision, not an API call.',
        ],

        'GET /health' => [
            'group' => 'ops',
            'title' => 'Liveness',
            'blurb' => 'Reports whether the AI planner and the flight provider are configured. Point your uptime monitor here.',
        ],
        'GET /' => [
            'group' => 'ops',
            'title' => 'Endpoint index',
            'blurb' => 'What this API serves, as JSON, for anyone who lands on the root.',
        ],
    ];

    /**
     * @param  array<mixed, mixed>  $spec  the generated OpenAPI document
     * @return Collection<int, array<string, mixed>>
     */
    public function groups(array $spec): Collection
    {
        $documented = $this->documentedRoutes()
            ->map(fn (Route $route) => $this->describe($route, $spec))
            ->groupBy('group');

        return collect(self::GROUPS)
            ->map(fn (array $group, string $key) => [
                ...$group,
                'key' => $key,
                // The router hands these back in registration order; the guide
                // wants them in the order someone calls them.
                'endpoints' => $documented->get($key, collect())->sortBy('order')->values(),
            ])
            ->filter(fn (array $group) => $group['endpoints']->isNotEmpty())
            ->values();
    }

    /**
     * The same routes the reference documents, so the two pages agree.
     *
     * @return Collection<int, Route>
     */
    private function documentedRoutes(): Collection
    {
        return collect(RouteFacade::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => in_array($route->uri, ['/', 'health'], true)
                || str_starts_with($route->uri, 'v1/'))
            ->filter(fn (Route $route) => in_array('GET', $route->methods(), true)
                || in_array('POST', $route->methods(), true));
    }

    /**
     * @param  array<mixed, mixed>  $spec
     * @return array<string, mixed>
     */
    private function describe(Route $route, array $spec): array
    {
        $method = in_array('GET', $route->methods(), true) ? 'GET' : 'POST';
        $path = '/'.ltrim($route->uri, '/');
        $key = "{$method} {$path}";

        $curated = self::ENDPOINTS[$key] ?? [
            'group' => 'other',
            'title' => Str::headline($route->getActionMethod()),
            'blurb' => '',
        ];

        $order = array_search($key, array_keys(self::ENDPOINTS), true);

        return [
            ...$curated,
            'order' => $order === false ? PHP_INT_MAX : $order,
            'method' => $method,
            'path' => $path,
            'authenticated' => $this->requiresToken($route),
            'rateLimit' => $this->rateLimit($route),
            'operationId' => data_get($spec, ['paths', $path, strtolower($method), 'operationId']),
        ];
    }

    private function requiresToken(Route $route): bool
    {
        return collect($route->gatherMiddleware())
            ->contains(fn ($middleware) => is_string($middleware)
                && str_starts_with($middleware, 'auth:'));
    }

    /**
     * The per-minute ceiling from the route's throttle middleware, if it has one.
     */
    private function rateLimit(Route $route): ?int
    {
        $throttle = collect($route->gatherMiddleware())
            ->first(fn ($middleware) => is_string($middleware)
                && str_starts_with($middleware, 'throttle:'));

        if (! is_string($throttle)) {
            return null;
        }

        $limit = Str::of($throttle)->after('throttle:')->before(',')->toString();

        return is_numeric($limit) ? (int) $limit : null;
    }
}
