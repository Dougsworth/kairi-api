<?php


return [
    /*
     * Which routes to document. String or array form; use Scramble::routes() for custom selection.
     *
     * 'api_path' => [
     *     'include' => 'api',
     *     'exclude' => ['api/internal'],
     * ],
     *
     * Without *, patterns match path segments (api matches api and api/users, not apiary).
     * With *, Str::is is used (e.g. api/v*).
     *
     * One static include → default server is /{include} and paths are stripped (/users).
     * Multiple includes or wildcards → server defaults to / and paths stay full (/api/users).
     * Override with `servers`, or use Scramble::registerApi() for separate bases.
     */
    'api_path' => 'api',

    /*
     * Your API domain. By default, app domain is used. This is also a part of the default API routes
     * matcher, so when implementing your own, make sure you use this config if needed.
     */
    'api_domain' => null,

    /*
     * The path where your OpenAPI specification will be exported.
     */
    'export_path' => 'api.json',

    /*
     * Cache configuration for the generated OpenAPI document.
     *
     * Use `scramble:cache` to warm the cache and `scramble:clear` to invalidate it.
     */
    'cache' => [
        'key' => 'scramble.openapi',
        'store' => 'file',
    ],

    'info' => [
        /*
         * API version.
         */
        'version' => env('API_VERSION', '0.0.1'),

        /*
         * Description rendered on the home page of the API documentation (`/docs/api`).
         *
         * This is the first thing an integrating team reads, so it answers the
         * four questions they always ask before the endpoint list: where do I
         * point, how do I authenticate, how hard can I hit it, and what does a
         * failure look like.
         */
        'description' => <<<'MARKDOWN'
            Kairi turns a saved reel into a bookable trip in Jamaica. Paste a link, get a
            day-by-day itinerary matched to real local vendors — guides, drivers, cooks,
            photographers — with flights and a calendar file attached.

            This reference is generated from the routes themselves, so it cannot drift from
            what the API actually serves.

            ## Getting started

            1. **Read something public.** `GET /v1/vendors` and `GET /v1/itineraries` need no
               credentials — try them from the panel on the right.
            2. **Get a token** for anything that writes or costs money: `php artisan kairi:token "mobile app"`.
            3. **Send it** on every write as `Authorization: Bearer <token>`.

            ## Authentication

            Reads are public: a shared trip link has to open for someone with no app installed,
            and the vendor directory is what the marketing site renders.

            Writes require a Sanctum bearer token. Every authenticated endpoint either spends
            money per call (the AI planner, flight search and booking) or changes stored data.

            ```http
            POST /v1/plan
            Authorization: Bearer 3|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
            Content-Type: application/json
            ```

            A missing or invalid token returns `401` — never a `200` with an empty body.

            ## Rate limits

            Limits are per IP, per minute, and applied across every instance. Responses carry
            `X-RateLimit-Limit` and `X-RateLimit-Remaining`; a `429` also carries `Retry-After`.

            | Endpoint | Requests / minute |
            | --- | --- |
            | `POST /v1/extract` | 30 |
            | `POST /v1/chat` | 20 |
            | `POST /v1/flights/search`, `POST /v1/flights/book` | 15 |
            | `POST /v1/vendors/{id}/contact` | 15 |
            | `POST /v1/plan` | 10 |
            | `POST /v1/trips/confirm` | 10 |
            | `POST /v1/vendors` | 10 |

            ## Errors

            Every response from this API is JSON, including failures. Errors are a single
            `error` string, plus Laravel's `errors` object when validation is what failed.

            ```json
            { "error": "This endpoint needs an API token. Send it as: Authorization: Bearer <token>" }
            ```

            | Status | Meaning |
            | --- | --- |
            | `401` | Missing or invalid bearer token |
            | `404` | No such route or record — `GET /` lists the endpoints |
            | `422` | Validation failed; see the `errors` object |
            | `429` | Rate limited; wait `Retry-After` seconds |
            | `5xx` | Our side. Safe to retry the request once |

            ## Conventions

            - All timestamps are ISO 8601 in UTC.
            - IDs are opaque strings — do not parse them.
            - Money is returned as a decimal string with a separate ISO 4217 `currency`.
            - Flights run against the Duffel **sandbox**: bookings are real API calls, but no
              ticket is issued and no card is charged.

            `GET /health` reports liveness plus whether the AI planner and flight provider are
            configured — point your uptime monitor at it.
            MARKDOWN,
    ],

    'ui' => [
        'title' => 'Kairi — API Reference',
    ],

    'renderer' => 'elements',

    'renderers' => [
        /*
         * Stoplight Elements config options: https://docs.stoplight.io/docs/elements/b074dc47b2826-elements-configuration-options
         *
         * `view` points at resources/views/docs.blade.php — Scramble's own view
         * with Kairi's top bar and theme tokens wrapped around it.
         */
        'elements' => [
            'view' => 'docs.reference',
            'theme' => 'light',
            'hideTryIt' => false,
            'hideSchemas' => false,
            'logo' => '/character.png',
            'tryItCredentialsPolicy' => 'include',
            'layout' => 'responsive',
            'router' => 'hash',
        ],
        /*
         * Scalar API reference config options: https://scalar.com/products/api-references/configuration
         */
        'scalar' => [
            'view' => 'scramble::scalar',
            'cdn' => 'https://cdn.jsdelivr.net/npm/@scalar/api-reference',
            'theme' => 'laravel',
            'proxyUrl' => 'https://proxy.scalar.com',
            'darkMode' => false,
            'showDeveloperTools' => 'never',
            'agent' => ['disabled' => true],
            'credentials' => 'include',
        ],
    ],

    /*
     * The list of servers of the API. By default, when `null`, server URL will be created from
     * `scramble.api_path` and `scramble.api_domain` config variables. When providing an array, you
     * will need to specify the local server URL manually (if needed).
     *
     * Example of non-default config (final URLs are generated using Laravel `url` helper):
     *
     * ```php
     * 'servers' => [
     *     'Live' => 'api',
     *     'Prod' => 'https://scramble.dedoc.co/api',
     * ],
     * ```
     */
    /*
     * `apiPrefix: ''` in bootstrap/app.php puts the routes at the root, so the
     * server derived from `api_path` would send "Try It" to /api/v1/... and 404.
     * An empty value resolves through url() to whichever host is serving the
     * docs — localhost in development, Laravel Cloud in production.
     */
    'servers' => [
        'Kairi API' => '',
    ],

    /**
     * Determines how Scramble stores the descriptions of enum cases.
     * Available options:
     * - 'description' – Case descriptions are stored as the enum schema's description using table formatting.
     * - 'extension' – Case descriptions are stored in the `x-enumDescriptions` enum schema extension.
     *
     *    @see https://redocly.com/docs-legacy/api-reference-docs/specification-extensions/x-enum-descriptions
     * - false - Case descriptions are ignored.
     */
    'enum_cases_description_strategy' => 'description',

    /**
     * Determines how Scramble stores the names of enum cases.
     * Available options:
     * - 'names' – Case names are stored in the `x-enumNames` enum schema extension.
     * - 'varnames' - Case names are stored in the `x-enum-varnames` enum schema extension.
     * - false - Case names are not stored.
     */
    'enum_cases_names_strategy' => false,

    /**
     * When Scramble encounters deep objects in query parameters, it flattens the parameters so the generated
     * OpenAPI document correctly describes the API. Flattening deep query parameters is relevant until
     * OpenAPI 3.2 is released and query string structure can be described properly.
     *
     * For example, this nested validation rule describes the object with `bar` property:
     * `['foo.bar' => ['required', 'int']]`.
     *
     * When `flatten_deep_query_parameters` is `true`, Scramble will document the parameter like so:
     * `{"name":"foo[bar]", "schema":{"type":"int"}, "required":true}`.
     *
     * When `flatten_deep_query_parameters` is `false`, Scramble will document the parameter like so:
     *  `{"name":"foo", "schema": {"type":"object", "properties":{"bar":{"type": "int"}}, "required": ["bar"]}, "required":true}`.
     */
    'flatten_deep_query_parameters' => true,

    /*
     * RestrictedDocsAccess is deliberately absent: it limits the docs to local
     * environments, and the mobile, web, and dashboard teams need to read them
     * on the deployed API. Put it back once the API requires authentication.
     */
    'middleware' => [
        'web',
    ],

    'extensions' => [],

    /*
     * Automatically document API security (OpenAPI `security` / `securitySchemes`) based on route
     * middleware.
     *
     * Disabled by default. Uncomment the line below to enable `MiddlewareAuthSecurityStrategy`.
     * When at least one documented route uses middleware matching the configured patterns (by default
     * `auth` and `auth:*`), bearer auth is applied globally. Routes without matching middleware are
     * marked as public (`security: []`).
     *
     * Set to `null` explicitly to disable. If you already configure security manually via
     * `afterOpenApiGenerated` / `extendOpenApi`, keep this disabled to avoid duplicate schemes.
     *
     * Customize with a class-string or [class, options]:
     *
     * 'security_strategy' => [
     *     \Dedoc\Scramble\SecurityDocumentation\MiddlewareAuthSecurityStrategy::class,
     *     [
     *         'middleware' => ['auth', 'auth:*'],
     *         'scheme' => \Dedoc\Scramble\Support\Generator\SecurityScheme::http('bearer'),
     *     ],
     * ],
     */
    /*
     * Enabled so the reference shows which endpoints need a bearer token and so
     * "Try It" offers a token field. Routes without `auth` middleware — the
     * public reads — are documented as `security: []`.
     */
    'security_strategy' => \Dedoc\Scramble\SecurityDocumentation\MiddlewareAuthSecurityStrategy::class,
];
