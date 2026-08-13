import { Hono } from 'hono';
import { cors } from 'hono/cors';
import { logger } from 'hono/logger';
import { openapiSpec } from './openapi.js';
import { randomUUID } from 'node:crypto';
import { z } from 'zod';
import { DeadLinkError, UpstreamError, scrapePost } from './lib/scrape.js';
import { PlannerError, generateItinerary } from './lib/planner.js';
import { chatWithKairi, guidesForInterests } from './lib/kairi.js';
import { FlightsError, bookFlight, flightsEnabled, searchFlights } from './lib/flights.js';
import { places } from './data/places.seed.js';
import { rateLimit } from './lib/rateLimit.js';
import { store } from './lib/store.js';
import type { Vendor } from './types.js';

export const app = new Hono();

app.use('*', logger());

// Pretty-print every JSON response — nicer to read in curl and the browser.
app.use('*', async (c, next) => {
  await next();
  if (c.res.headers.get('content-type')?.includes('application/json')) {
    const body = await c.res.clone().json().catch(() => null);
    if (body !== null) {
      c.res = new Response(JSON.stringify(body, null, 2) + '\n', c.res);
      c.res.headers.set('content-type', 'application/json; charset=utf-8');
    }
  }
});
app.use(
  '*',
  cors({
    origin: (origin) => origin ?? '*', // hackathon-open; lock to app domains at launch
    allowMethods: ['GET', 'POST', 'OPTIONS'],
    maxAge: 86400,
  })
);

app.get('/', (c) =>
  c.json({
    name: 'kairi-api',
    tagline: 'See it. Paste it. Go.',
    docs: 'Open /docs in a browser for interactive API documentation.',
    openapi: '/openapi.json',
    endpoints: {
      'GET /health': 'liveness',
      'POST /v1/chat': '{message, history?} → chat with Kairi: reply, vibe, interests, map pins, next actions',
      'GET /v1/places': 'curated places with map coordinates',
      'POST /v1/extract': '{url} → reel metadata (caption, author, hashtags, thumbnail)',
      'POST /v1/plan': '{url} or {interests} → AI itinerary + matched local vendors (saved, shareable)',
      'GET /v1/itineraries': 'recent plans',
      'GET /v1/itineraries/:id': 'one plan by id',
      'GET /v1/vendors': 'local vendor directory (?type=&parish=)',
      'POST /v1/vendors': 'register a vendor',
      'POST /v1/vendors/:id/contact': 'send a booking enquiry to a vendor',
    },
  })
);

app.get('/openapi.json', (c) => c.json(openapiSpec));

// Interactive docs — Swagger-style UI rendered from /openapi.json.
app.get('/docs', (c) =>
  c.html(`<!doctype html>
<html>
  <head>
    <title>Kairi API — Docs</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
  </head>
  <body>
    <script id="api-reference" data-url="/openapi.json"></script>
    <script src="https://cdn.jsdelivr.net/npm/@scalar/api-reference"></script>
  </body>
</html>`)
);

app.get('/health', (c) =>
  c.json({
    ok: true,
    ai: { minimax: Boolean(process.env.MINIMAX_API_KEY) },
    flights: flightsEnabled(),
    time: new Date().toISOString(),
  })
);

const urlBody = z.object({ url: z.string().min(8, 'Paste a link first.') });

// ---- Extract ---------------------------------------------------------------

app.post('/v1/extract', rateLimit('extract', 30), async (c) => {
  const parsed = urlBody.safeParse(await c.req.json().catch(() => ({})));
  if (!parsed.success) return c.json({ error: parsed.error.issues[0].message }, 400);

  const post = await scrapePost(parsed.data.url);
  return c.json({ post });
});

// ---- Plan ------------------------------------------------------------------

const planBody = z
  .object({
    url: z.string().min(8).optional(),
    interests: z.string().min(3).max(2000).optional(),
  })
  .refine((b) => b.url || b.interests, { message: 'Send a reel url, or interests text from the Kairi chat.' });

app.post('/v1/plan', rateLimit('plan', 10), async (c) => {
  const parsed = planBody.safeParse(await c.req.json().catch(() => ({})));
  if (!parsed.success) return c.json({ error: parsed.error.issues[0].message }, 400);

  const post = parsed.data.url ? await scrapePost(parsed.data.url) : undefined;
  const itinerary = await generateItinerary({ post, interests: parsed.data.interests });
  const vendors = itinerary.vendorMatches
    .map((m) => {
      const v = store.getVendor(m.vendorId);
      return v ? { ...v, matchReason: m.reason } : null;
    })
    .filter(Boolean);

  return c.json({ itinerary, vendors });
});

// ---- Kairi chat ------------------------------------------------------------

const chatBody = z.object({
  message: z.string().min(1, 'Say something to Kairi first.').max(2000),
  history: z
    .array(z.object({ role: z.enum(['user', 'kairi']), text: z.string().max(2000) }))
    .max(30)
    .optional(),
});

app.post('/v1/chat', rateLimit('chat', 20), async (c) => {
  const parsed = chatBody.safeParse(await c.req.json().catch(() => ({})));
  if (!parsed.success) return c.json({ error: parsed.error.issues[0].message }, 400);

  const result = await chatWithKairi(parsed.data.message, parsed.data.history);

  // When Kairi suggests finding guides, attach ones near the pinned places.
  const guides = result.suggestedActions.includes('find_guides')
    ? guidesForInterests(result.places.map((p) => p.parish))
    : [];

  return c.json({ ...result, guides });
});

app.get('/v1/places', (c) => c.json({ places }));

// ---- Itineraries -----------------------------------------------------------

app.get('/v1/itineraries', (c) => {
  const limit = Math.min(Number(c.req.query('limit') ?? 20) || 20, 100);
  return c.json({ itineraries: store.listItineraries(limit) });
});

app.get('/v1/itineraries/:id', (c) => {
  const itinerary = store.getItinerary(c.req.param('id'));
  if (!itinerary) return c.json({ error: 'Itinerary not found.' }, 404);
  const vendors = itinerary.vendorMatches
    .map((m) => {
      const v = store.getVendor(m.vendorId);
      return v ? { ...v, matchReason: m.reason } : null;
    })
    .filter(Boolean);
  return c.json({ itinerary, vendors });
});

// ---- Calendar export -------------------------------------------------------

function icsEscape(s: string): string {
  return s.replace(/\\/g, '\\\\').replace(/;/g, '\\;').replace(/,/g, '\\,').replace(/\n/g, '\\n');
}

app.get('/v1/itineraries/:id/calendar', (c) => {
  const itinerary = store.getItinerary(c.req.param('id') ?? '');
  if (!itinerary) return c.json({ error: 'Itinerary not found.' }, 404);

  // Trip starts on ?start=YYYY-MM-DD, defaulting to three weeks from today.
  const startParam = c.req.query('start');
  const start = /^\d{4}-\d{2}-\d{2}$/.test(startParam ?? '')
    ? new Date(`${startParam}T00:00:00Z`)
    : new Date(Date.now() + 21 * 86400_000);

  const fmt = (d: Date) => d.toISOString().slice(0, 10).replace(/-/g, '');
  const events = itinerary.schedule.map((day) => {
    const dayStart = new Date(start.getTime() + (day.day - 1) * 86400_000);
    const dayEnd = new Date(dayStart.getTime() + 86400_000);
    const desc = [`Morning: ${day.morning}`, `Afternoon: ${day.afternoon}`, `Evening: ${day.evening}`, day.tips ? `Tip: ${day.tips}` : '']
      .filter(Boolean)
      .join('\n');
    return [
      'BEGIN:VEVENT',
      `UID:${itinerary.id}-day${day.day}@kairi.app`,
      `DTSTAMP:${fmt(new Date())}T000000Z`,
      `DTSTART;VALUE=DATE:${fmt(dayStart)}`,
      `DTEND;VALUE=DATE:${fmt(dayEnd)}`,
      `SUMMARY:${icsEscape(`Day ${day.day}: ${day.title} (${itinerary.title})`)}`,
      `LOCATION:${icsEscape(day.location)}`,
      `DESCRIPTION:${icsEscape(desc)}`,
      'END:VEVENT',
    ].join('\r\n');
  });

  const ics = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Kairi//Trip//EN', ...events, 'END:VCALENDAR'].join('\r\n');
  return c.body(ics, 200, {
    'Content-Type': 'text/calendar; charset=utf-8',
    'Content-Disposition': `attachment; filename="kairi-${itinerary.id}.ics"`,
  });
});

// ---- Flights (Duffel sandbox) ----------------------------------------------

const flightSearchBody = z.object({
  origin: z.string().length(3, 'Origin must be a 3-letter airport code (e.g. JFK).'),
  destination: z.string().length(3),
  departureDate: z.string().regex(/^\d{4}-\d{2}-\d{2}$/),
  returnDate: z.string().regex(/^\d{4}-\d{2}-\d{2}$/).optional(),
});

app.post('/v1/flights/search', rateLimit('flights', 15), async (c) => {
  const parsed = flightSearchBody.safeParse(await c.req.json().catch(() => ({})));
  if (!parsed.success) return c.json({ error: parsed.error.issues[0].message }, 400);
  const offers = await searchFlights({
    ...parsed.data,
    origin: parsed.data.origin.toUpperCase(),
    destination: parsed.data.destination.toUpperCase(),
  });
  return c.json({ offers, sandbox: true });
});

const flightBookBody = z.object({
  offerId: z.string().min(4),
  givenName: z.string().min(1),
  familyName: z.string().min(1),
  email: z.string().email(),
});

app.post('/v1/flights/book', rateLimit('flights', 15), async (c) => {
  const parsed = flightBookBody.safeParse(await c.req.json().catch(() => ({})));
  if (!parsed.success) return c.json({ error: parsed.error.issues[0].message }, 400);
  const booking = await bookFlight(parsed.data);
  return c.json({ booking, sandbox: true });
});

// ---- One-click trip confirmation -------------------------------------------

const confirmBody = z.object({
  itineraryId: z.string().min(3),
  passengerName: z.string().min(2).default('Kairi Traveller'),
  email: z.string().email().default('demo@kairi.app'),
  origin: z.string().length(3).default('JFK'),
});

/**
 * The whole trip in one click: books the flight (Duffel sandbox, when
 * configured), books every matched vendor as a lead, and returns a full cost
 * breakdown. Everything is test-mode — no real money moves.
 */
app.post('/v1/trips/confirm', rateLimit('confirm', 10), async (c) => {
  const parsed = confirmBody.safeParse(await c.req.json().catch(() => ({})));
  if (!parsed.success) return c.json({ error: parsed.error.issues[0].message }, 400);
  const { itineraryId, passengerName, email, origin } = parsed.data;

  const itinerary = store.getItinerary(itineraryId);
  if (!itinerary) return c.json({ error: 'Itinerary not found.' }, 404);

  const depart = new Date(Date.now() + 21 * 86400_000);
  const ret = new Date(depart.getTime() + itinerary.days * 86400_000);
  const iso = (d: Date) => d.toISOString().slice(0, 10);

  const lines: import('./types.js').TripLine[] = [];
  let flightRef: string | undefined;

  // 1. Flight — real sandbox booking when Duffel is configured; otherwise a note.
  const destination = (itinerary.destinationAirport || 'KIN').toUpperCase();
  if (flightsEnabled()) {
    try {
      const offers = await searchFlights({
        origin: origin.toUpperCase(),
        destination,
        departureDate: iso(depart),
        returnDate: iso(ret),
      });
      const cheapest = offers.reduce((a, b) => (parseFloat(a.totalAmount) <= parseFloat(b.totalAmount) ? a : b));
      const [givenName, ...rest] = passengerName.trim().split(/\s+/);
      const booked = await bookFlight({
        offerId: cheapest.offerId,
        givenName,
        familyName: rest.join(' ') || 'Traveller',
        email,
      });
      flightRef = booked.bookingReference;
      lines.push({
        kind: 'flight',
        label: `Round-trip flight ${origin.toUpperCase()} → ${destination}`,
        detail: `${booked.airline} · confirmation ${booked.bookingReference} (sandbox)`,
        amount: parseFloat(booked.totalAmount),
        currency: booked.totalCurrency,
      });
    } catch (err) {
      lines.push({
        kind: 'note',
        label: `Flight ${origin.toUpperCase()} → ${destination}`,
        detail: `Could not auto-book (${err instanceof Error ? err.message : 'error'}) — search manually`,
        amount: null,
        currency: 'USD',
      });
    }
  } else {
    lines.push({
      kind: 'note',
      label: `Flight ${origin.toUpperCase()} → ${destination}`,
      detail: 'Auto-booking not configured — use the Flights search link',
      amount: null,
      currency: 'USD',
    });
  }

  // 2. Vendors — book every matched vendor as a recorded lead.
  for (const match of itinerary.vendorMatches) {
    const vendor = store.getVendor(match.vendorId);
    if (!vendor) continue;
    store.saveLead({
      id: `lead-${randomUUID().slice(0, 8)}`,
      vendorId: vendor.id,
      itineraryId,
      name: passengerName,
      contact: email,
      message: `Trip confirmed via Kairi — ${itinerary.title} (${iso(depart)} to ${iso(ret)}). ${match.reason}`,
      createdAt: new Date().toISOString(),
    });
    lines.push({
      kind: 'vendor',
      label: vendor.name,
      detail: `${vendor.specialty} · booked, awaiting WhatsApp confirmation`,
      amount: vendor.priceFrom ?? null,
      currency: 'USD',
    });
  }

  const totalAmount = Math.round(lines.reduce((sum, l) => sum + (l.amount ?? 0), 0) * 100) / 100;
  const trip: import('./types.js').Trip = {
    id: `trip-${randomUUID().slice(0, 8)}`,
    itineraryId,
    passenger: passengerName,
    email,
    origin: origin.toUpperCase(),
    departDate: iso(depart),
    returnDate: iso(ret),
    flightBookingReference: flightRef,
    lines,
    totalAmount,
    totalCurrency: lines.find((l) => l.kind === 'flight')?.currency ?? 'USD',
    status: 'confirmed',
    sandbox: true,
    createdAt: new Date().toISOString(),
  };
  store.saveTrip(trip);
  return c.json({ trip });
});

app.get('/v1/trips/:id', (c) => {
  const trip = store.getTrip(c.req.param('id') ?? '');
  if (!trip) return c.json({ error: 'Trip not found.' }, 404);
  return c.json({ trip, itinerary: store.getItinerary(trip.itineraryId) ?? null });
});

// ---- Vendors ---------------------------------------------------------------

app.get('/v1/vendors', (c) => {
  const vendors = store.listVendors({
    type: c.req.query('type'),
    parish: c.req.query('parish'),
  });
  return c.json({ vendors });
});

const vendorBody = z.object({
  name: z.string().min(2),
  type: z.enum(['guide', 'food', 'stay', 'transport', 'attraction', 'craft']),
  specialty: z.string().min(2),
  parish: z.string().min(2),
  bio: z.string().min(10),
  priceFrom: z.number().positive().optional(),
  whatsapp: z.string().optional(),
  instagram: z.string().optional(),
  avatar: z.string().url().optional(),
});

app.post('/v1/vendors', rateLimit('vendors', 10), async (c) => {
  const parsed = vendorBody.safeParse(await c.req.json().catch(() => ({})));
  if (!parsed.success) {
    const issue = parsed.error.issues[0];
    return c.json({ error: `${issue.path.join('.')}: ${issue.message}` }, 400);
  }

  const vendor: Vendor = {
    id: `v-${randomUUID().slice(0, 8)}`,
    ...parsed.data,
    verified: false, // real vendors start unverified; verification is manual
    rating: undefined,
    reviews: 0,
    createdAt: new Date().toISOString(),
  };
  store.saveVendor(vendor);
  return c.json({ vendor }, 201);
});

const contactBody = z.object({
  contact: z.string().min(5, 'Leave a phone number or email so the vendor can reply.'),
  name: z.string().optional(),
  message: z.string().max(1000).optional(),
  itineraryId: z.string().optional(),
});

app.post('/v1/vendors/:id/contact', rateLimit('contact', 15), async (c) => {
  const vendor = store.getVendor(c.req.param('id') ?? '');
  if (!vendor) return c.json({ error: 'Vendor not found.' }, 404);

  const parsed = contactBody.safeParse(await c.req.json().catch(() => ({})));
  if (!parsed.success) return c.json({ error: parsed.error.issues[0].message }, 400);

  const lead = {
    id: `lead-${randomUUID().slice(0, 8)}`,
    vendorId: vendor.id,
    ...parsed.data,
    createdAt: new Date().toISOString(),
  };
  store.saveLead(lead);

  return c.json({
    ok: true,
    lead,
    // Vendors with no digital presence get reached over WhatsApp — hand the
    // client a ready-made deep link.
    whatsappLink: vendor.whatsapp
      ? `https://wa.me/${vendor.whatsapp.replace(/\D/g, '')}?text=${encodeURIComponent(
          `Hi ${vendor.name.split(' ')[0]}! Found you on Kairi${parsed.data.itineraryId ? ' via my trip plan' : ''} — ${parsed.data.message ?? 'I would love to book with you.'}`
        )}`
      : null,
  });
});

// ---- Errors ----------------------------------------------------------------

app.onError((err, c) => {
  if (err instanceof DeadLinkError || err instanceof UpstreamError || err instanceof PlannerError || err instanceof FlightsError) {
    return c.json({ error: err.message }, err.status as 422 | 502);
  }
  console.error('Unhandled error:', err);
  return c.json({ error: 'Something went wrong on our side — try again in a moment.' }, 500);
});

app.notFound((c) => c.json({ error: 'Not found. GET / lists available endpoints.' }, 404));
