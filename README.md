# kairi-api

**See it. Paste it. Go.** — turns Caribbean travel reels into real itineraries and connects travellers to small local vendors with little or no digital presence.

One API serves all three clients: the mobile app, the web portal, and the business sign-up and analytics dashboard.

Laravel 13 · PHP 8.3+ · PostgreSQL

---

## Running it locally

```bash
composer install
cp .env.example .env
php artisan key:generate

createdb kairi
php artisan migrate --seed     # --seed loads the existing itineraries and vendors

php artisan serve
```

Then open <http://localhost:8000/docs> for interactive documentation, or `GET /` for a
plain list of every endpoint.

### Environment

| Variable | Needed for | Notes |
| --- | --- | --- |
| `MINIMAX_API_KEY` | `/v1/chat`, `/v1/plan` | Without it both endpoints return 502. |
| `DUFFEL_API_KEY` | `/v1/flights/*` | Optional. Unset, flight search returns 503 and trip confirmation falls back to a "search manually" line rather than failing. |
| `DB_*` | everything | PostgreSQL. |

## Endpoints

Sixteen routes, all under `/v1` except the service ones. The full spec is generated
from the routes themselves at `/openapi.json`, so it cannot drift from what the code
actually serves.

| | Route | What it does |
| --- | --- | --- |
| GET | `/` | Service index |
| GET | `/health` | Liveness, plus which integrations are configured |
| GET | `/openapi.json` | OpenAPI 3.1 spec |
| GET | `/docs` | Interactive documentation |
| POST | `/v1/chat` | Talk to Kairi — reply, vibe, interests, map pins, next actions |
| GET | `/v1/places` | Curated places with coordinates |
| POST | `/v1/extract` | Read a reel link's caption, author, hashtags, thumbnail |
| POST | `/v1/plan` | Reel link or free text → a saved, shareable itinerary |
| GET | `/v1/itineraries` | Recent plans |
| GET | `/v1/itineraries/{id}` | One plan with its matched vendors |
| GET | `/v1/itineraries/{id}/calendar` | The trip as an `.ics` download |
| POST | `/v1/flights/search` | Flight offers (Duffel sandbox) |
| POST | `/v1/flights/book` | Book an offer (Duffel sandbox) |
| POST | `/v1/trips/confirm` | Books the flight, sends every matched vendor a lead, returns a cost breakdown |
| GET | `/v1/trips/{id}` | A confirmed trip |
| GET | `/v1/vendors` | Directory, filterable by `?type=` and `?parish=` |
| POST | `/v1/vendors` | Business sign-up |
| POST | `/v1/vendors/{id}/contact` | Booking enquiry, returns a WhatsApp deep link |

Errors are always `{"error": "..."}`. Validation problems return 400, missing tokens 401,
unknown records 404, rate limiting 429 with a `Retry-After` header, and upstream failures 502.

## Authentication

Reads are public — a shared trip link has to open for someone with no app installed, and
the vendor directory is what the marketing site shows. **Every POST needs a token**, because
each one either spends money with MiniMax or Duffel, or changes stored data.

Issue one per client:

```bash
php artisan kairi:token "mobile app"     # prints the token once
php artisan kairi:token --list           # who has one, and when they last called
php artisan kairi:token --revoke=3       # stops working immediately
```

Clients send it as a bearer token:

```
Authorization: Bearer 4|xxxxxxxxxxxxxxxxxxxx
```

## Layout

```
app/
  Console/       kairi:token — issue, list, and revoke client tokens
  Enums/         VendorType, SocialPlatform, TripLineKind, Generator
  Exceptions/    ApiException and the errors travellers are allowed to see
  Http/
    Controllers/ one per domain
    Middleware/  ForceJsonRequest — this API only speaks JSON
    Requests/    validation, returning the {"error": ...} 400 contract
    Resources/   camelCase JSON, independent of snake_case columns
  Models/        Itinerary, ItineraryDay, Vendor, Trip, TripLine, Lead
  Services/      MiniMax, ItineraryPlanner, KairiChat, ReelScraper,
                 DuffelFlights, TripConfirmer
  Support/       Places registry, ScrapedPost
```

An itinerary `hasMany` schedule days and `belongsToMany` vendors through a pivot that
carries the reason each vendor was matched.

Note that the day relation is called `schedule`, not `days` — the `days` column already
holds the trip length, and a relation of the same name would be shadowed by it.

## Tests

```bash
createdb kairi_test
php artisan test
```

Every external call is faked, so the suite never touches MiniMax or Duffel and needs no
API keys.

## Rate limits

Per IP per minute, from `config/kairi.php`: chat 20, extract 30, plan 10, flights 15,
trip confirmation 10, vendor sign-up 10, vendor contact 15. Laravel applies these across
every instance rather than per process.
