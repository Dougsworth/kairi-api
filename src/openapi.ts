/** Hand-maintained OpenAPI 3.0 spec — served at /openapi.json, rendered at /docs. */

// ---------------------------------------------------------------------------
// One realistic example thread runs through the whole doc: the real Strawn
// Castle reel → the plan it produces → the vendors it matches → a booking.
// ---------------------------------------------------------------------------

const EXAMPLE_REEL_URL = 'https://vt.tiktok.com/ZS4CFS4pd/';

const examplePost = {
  platform: 'tiktok',
  url: EXAMPLE_REEL_URL,
  caption: 'Would definitely go again with minimal people 😭 #strauncastle #placestovisit #traveljamaica',
  author: 'itsbrialicia',
  hashtags: ['strauncastle', 'placestovisit', 'traveljamaica'],
  locationHints: ['Jamaica'],
  thumbnailUrl: 'https://p16-sign.tiktokcdn-us.com/obj/tos-useast5-p-0068-tx/example~tplv-photomode.jpg',
  source: 'oembed',
};

const exampleVendorAsha = {
  id: 'asha',
  name: 'Asha Campbell',
  type: 'guide',
  specialty: 'Portland Nature Guide',
  parish: 'Portland',
  bio: "Waterfalls, lagoons, and secret swimming holes. I'll show you Portland the way locals live it.",
  priceFrom: 75,
  whatsapp: '+18765550102',
  rating: 5.0,
  reviews: 146,
  verified: true,
  sample: true,
  createdAt: '2026-08-06T12:00:00.000Z',
};

const exampleVendorMissP = {
  id: 'miss-p-cookshop',
  name: "Miss P's Cook Shop",
  type: 'food',
  specialty: 'Home-style Jamaican lunches',
  parish: 'Portland',
  bio: 'Roadside cook shop near Boston Bay. Brown stew, festival, and the pepper shrimp people drive across the parish for. Cash only, no website — just come.',
  priceFrom: 8,
  whatsapp: '+18765550110',
  rating: 4.9,
  reviews: 87,
  verified: true,
  sample: true,
  createdAt: '2026-08-06T12:00:00.000Z',
};

const exampleItinerary = {
  id: 'ai-1a2b3c4d',
  title: 'Straun Castle, Crowd-Free',
  days: 4,
  tags: ['Nature', 'Culture', 'Food'],
  vibe: 'Quiet ruins, empty waterfalls, and roadside jerk — Jamaica with minimal people.',
  description:
    'Built from a reel about Straun Castle with a "minimal people" vibe: weekday-morning visits, lesser-known spots, and Portland back roads instead of the resort strip.',
  estimatedBudget: 'US$550–750 per person (excluding flights)',
  bestFor: 'Couples and small groups who hate crowds',
  schedule: [
    {
      day: 1,
      title: 'Kingston Arrival & Blue Mountain Sunset',
      location: 'Kingston / St. Andrew',
      morning: 'Land in Kingston, grab a patty at Devon House',
      afternoon: 'Drive up to Irish Town, coffee at a hillside estate',
      evening: 'Sunset over the city from Strawberry Hill lookout',
      tips: 'Rent a car with high clearance — the mountain roads are steep and narrow.',
    },
    {
      day: 2,
      title: 'Straun Castle, Early',
      location: 'Stony Hill, St. Andrew',
      morning: 'Straun Castle ruins at opening time — a weekday means you get it to yourself',
      afternoon: 'Picnic in the gardens, then back roads toward Portland',
      evening: 'Check into a guest house above Long Bay, dinner at a cook shop',
      tips: 'The reel creator was right: go when it opens on a weekday and you may be the only visitors.',
    },
    {
      day: 3,
      title: 'Portland Waterfalls',
      location: 'Port Antonio, Portland',
      morning: 'Reach Falls before the tour buses (arrive by 9am)',
      afternoon: 'Swim at the Blue Lagoon, bamboo raft on the Rio Grande',
      evening: 'Jerk at Boston Bay — order the pork, ask for festival',
      tips: 'Bring water shoes for Reach Falls; the guides can take you up the hidden upper falls.',
    },
    {
      day: 4,
      title: 'Winnifred & Departure',
      location: 'Portland → Kingston',
      morning: 'Winnifred Beach — locals-first, no resort crowds',
      afternoon: 'Slow drive back over the mountains',
      evening: 'Evening flight out of Kingston',
      tips: 'Leave Portland by 2pm to make an evening flight comfortably.',
    },
  ],
  vendorMatches: [
    { vendorId: 'asha', reason: 'Day 3 is her home turf — she knows the quiet route up Reach Falls before the buses arrive.' },
    { vendorId: 'miss-p-cookshop', reason: 'Perfect Day 2 dinner stop — five minutes from the Long Bay guest houses.' },
    { vendorId: 'delroy-taxi', reason: 'Handles the Kingston pickup and the mountain drive on Days 1 and 4.' },
  ],
  reel: {
    url: EXAMPLE_REEL_URL,
    platform: 'tiktok',
    author: 'itsbrialicia',
    caption: 'Would definitely go again with minimal people 😭 #strauncastle #placestovisit #traveljamaica',
    hashtags: ['strauncastle', 'placestovisit', 'traveljamaica'],
    thumbnailUrl: 'https://p16-sign.tiktokcdn-us.com/obj/tos-useast5-p-0068-tx/example~tplv-photomode.jpg',
  },
  generator: 'minimax',
  createdAt: '2026-08-06T15:30:00.000Z',
};

const examplePlanResponse = {
  itinerary: exampleItinerary,
  vendors: [
    { ...exampleVendorAsha, matchReason: exampleItinerary.vendorMatches[0].reason },
    { ...exampleVendorMissP, matchReason: exampleItinerary.vendorMatches[1].reason },
  ],
};

// ---------------------------------------------------------------------------
// Schemas
// ---------------------------------------------------------------------------

const vendorSchema = {
  type: 'object',
  properties: {
    id: { type: 'string' },
    name: { type: 'string' },
    type: { type: 'string', enum: ['guide', 'food', 'stay', 'transport', 'attraction', 'craft'] },
    specialty: { type: 'string' },
    parish: { type: 'string' },
    bio: { type: 'string' },
    priceFrom: { type: 'number', description: 'Starting price in USD' },
    whatsapp: { type: 'string', description: 'How most of these vendors are actually reached' },
    instagram: { type: 'string' },
    avatar: { type: 'string', format: 'uri' },
    rating: { type: 'number' },
    reviews: { type: 'integer' },
    verified: { type: 'boolean' },
    sample: { type: 'boolean', description: 'True for demo seed entries' },
    createdAt: { type: 'string', format: 'date-time' },
  },
} as const;

const itineraryDaySchema = {
  type: 'object',
  description: 'One day of the trip, split into morning / afternoon / evening plus a local tip.',
  properties: {
    day: { type: 'integer' },
    title: { type: 'string' },
    location: { type: 'string' },
    morning: { type: 'string' },
    afternoon: { type: 'string' },
    evening: { type: 'string' },
    tips: { type: 'string' },
  },
} as const;

const itinerarySchema = {
  type: 'object',
  properties: {
    id: { type: 'string', description: 'Save this — /v1/itineraries/{id} serves the plan forever (shareable link)' },
    title: { type: 'string' },
    days: { type: 'integer' },
    tags: { type: 'array', items: { type: 'string', enum: ['Adventure', 'Nature', 'Food', 'Culture', 'Beach', 'Nightlife', 'Wellness'] } },
    vibe: { type: 'string' },
    description: { type: 'string' },
    estimatedBudget: { type: 'string' },
    bestFor: { type: 'string' },
    schedule: { type: 'array', items: itineraryDaySchema },
    vendorMatches: {
      type: 'array',
      description: 'Which registry vendors fit this plan, and why — reasons reference specific days.',
      items: {
        type: 'object',
        properties: {
          vendorId: { type: 'string' },
          reason: { type: 'string' },
        },
      },
    },
    reel: {
      type: 'object',
      description: 'What we read from the pasted link',
      properties: {
        url: { type: 'string', format: 'uri' },
        platform: { type: 'string', enum: ['tiktok', 'instagram', 'facebook', 'twitter', 'youtube', 'other'] },
        author: { type: 'string' },
        caption: { type: 'string' },
        hashtags: { type: 'array', items: { type: 'string' } },
        thumbnailUrl: { type: 'string', format: 'uri' },
      },
    },
    generator: { type: 'string', enum: ['minimax', 'claude'], description: 'Which AI produced the plan' },
    createdAt: { type: 'string', format: 'date-time' },
  },
} as const;

const matchedVendorSchema = {
  allOf: [
    vendorSchema,
    {
      type: 'object',
      properties: {
        matchReason: { type: 'string', description: 'Why this vendor fits this specific plan' },
      },
    },
  ],
} as const;

const errorSchema = {
  type: 'object',
  properties: { error: { type: 'string' } },
} as const;

const urlRequestBody = {
  required: true,
  content: {
    'application/json': {
      schema: {
        type: 'object',
        required: ['url'],
        properties: {
          url: {
            type: 'string',
            description: 'Any TikTok link — including vt.tiktok.com / vm.tiktok.com short links straight from the TikTok share sheet.',
          },
        },
      },
      example: { url: EXAMPLE_REEL_URL },
    },
  },
} as const;

// ---------------------------------------------------------------------------
// Spec
// ---------------------------------------------------------------------------

export const openapiSpec = {
  openapi: '3.0.3',
  info: {
    title: 'Kairi API',
    version: '1.0.0',
    description: [
      '**See it. Paste it. Go.** Paste a TikTok travel reel → get a real, day-by-day Jamaica itinerary — matched to small local vendors (the guide, the cook shop, the driver) who have little or no digital presence.',
      '',
      '## How it works, in 3 requests',
      '',
      '**1. Paste a reel — get a full trip plan** (this is the main endpoint; everything else supports it):',
      '```bash',
      'curl localhost:8787/v1/plan \\',
      "  -H 'Content-Type: application/json' \\",
      `  -d '{"url":"${EXAMPLE_REEL_URL}"}'`,
      '```',
      'You get back an `itinerary` (day-by-day schedule) and `vendors` (3–5 real local businesses matched to specific days of the plan). The itinerary is saved — its `id` works as a shareable link.',
      '',
      '**2. Open a saved plan** (e.g. from a shared link):',
      '```bash',
      'curl localhost:8787/v1/itineraries/ai-1a2b3c4d',
      '```',
      '',
      '**3. Traveller taps "Contact" on a vendor:**',
      '```bash',
      "curl localhost:8787/v1/vendors/asha/contact \\",
      "  -H 'Content-Type: application/json' \\",
      `  -d '{"contact":"traveller@example.com","message":"Want to do the Reach Falls day!"}'`,
      '```',
      'This stores a lead and returns a ready-made WhatsApp link with a pre-filled message — because these vendors live on WhatsApp, not booking sites.',
      '',
      '## Good to know',
      '- **Dead links fail honestly.** A deleted/private TikTok returns `422` with a clear message — never a made-up generic plan.',
      '- **Vendors are never invented.** The AI can only match vendors that exist in the registry (`GET /v1/vendors`).',
      '- **Plan generation takes 20–60s** and is rate-limited to 10/min per IP. Use `POST /v1/extract` first if you just want to preview what a reel says (it\'s free and instant).',
      '- Every example in these docs is one continuous story: the real Strawn Castle reel → the plan it produces → the vendors it matches → a booking.',
    ].join('\n'),
  },
  servers: [{ url: 'http://localhost:8787', description: 'Local dev' }],
  tags: [
    { name: 'Kairi Chat', description: 'Talk to Kairi — she reads your vibe, pins matching places on the map, and suggests what to do next.' },
    { name: 'Itineraries', description: 'The core flow: reel URL (or chat interests) in → saved, shareable trip plan out.' },
    { name: 'Vendors', description: "The local vendor marketplace — Kairi's differentiator. Browse, register, and send booking enquiries." },
    { name: 'Reels', description: 'Read a social post without spending AI credits — useful for previews and validation.' },
    { name: 'System', description: 'Health & discovery.' },
  ],
  paths: {
    '/v1/chat': {
      post: {
        tags: ['Kairi Chat'],
        summary: 'Talk to Kairi',
        description: [
          'Send what the traveller says (plus prior turns as `history`) and Kairi replies in character — spotting the pattern in their interests, naming their vibe, pinning **registry places with real map coordinates**, and suggesting the next step.',
          '',
          '`suggestedActions` tells your UI what buttons to show:',
          '- `plan_itinerary` → call `POST /v1/plan` with `{"interests": "<the vibe + interests>"}`',
          '- `find_guides` → the response already includes matching `guides` from the vendor registry',
          '- `keep_chatting` → Kairi asked a follow-up; keep the conversation going',
          '',
          'The client keeps the conversation — resend prior turns in `history` (last 10 are used).',
        ].join('\n'),
        requestBody: {
          required: true,
          content: {
            'application/json': {
              schema: {
                type: 'object',
                required: ['message'],
                properties: {
                  message: { type: 'string', maxLength: 2000 },
                  history: {
                    type: 'array',
                    maxItems: 30,
                    items: {
                      type: 'object',
                      properties: {
                        role: { type: 'string', enum: ['user', 'kairi'] },
                        text: { type: 'string' },
                      },
                    },
                  },
                },
              },
              example: {
                message: 'hey! i love surfing, yoga on the beach, paddle boarding... anything in the water. also obsessed with fresh seafood',
                history: [],
              },
            },
          },
        },
        responses: {
          '200': {
            description: "Kairi's reply + structured extras for the UI",
            content: {
              'application/json': {
                schema: {
                  type: 'object',
                  properties: {
                    reply: { type: 'string', description: "Kairi's conversational reply — render in the chat" },
                    vibe: { type: 'string', nullable: true, description: 'One-phrase read of the traveller, once Kairi has one' },
                    interests: { type: 'array', items: { type: 'string' } },
                    places: {
                      type: 'array',
                      description: 'Registry places matching their interests — pin these on the map',
                      items: {
                        type: 'object',
                        properties: {
                          id: { type: 'string' },
                          name: { type: 'string' },
                          parish: { type: 'string' },
                          tags: { type: 'array', items: { type: 'string' } },
                          vibe: { type: 'string' },
                          bestTime: { type: 'string' },
                          coords: {
                            type: 'object',
                            properties: {
                              latitude: { type: 'number' },
                              longitude: { type: 'number' },
                            },
                          },
                          why: { type: 'string', description: 'Why this place fits what they said' },
                        },
                      },
                    },
                    suggestedActions: {
                      type: 'array',
                      items: { type: 'string', enum: ['plan_itinerary', 'find_guides', 'keep_chatting'] },
                    },
                    guides: {
                      type: 'array',
                      description: 'Populated when suggestedActions includes find_guides',
                      items: vendorSchema,
                    },
                  },
                },
                example: {
                  reply:
                    "Ah, I see someone who needs that blue ocean energy in their life! 🌊 You basically need a beach that can keep up with your adventurous spirit — and a seafood spot that serves the catch of the day. Tell me, are you more of a 'quiet cove at sunrise' or 'active beach town with a buzz' kind of traveler?",
                  vibe: 'Ocean enthusiast with an active soul',
                  interests: ['surfing', 'yoga', 'paddleboarding', 'fresh seafood'],
                  places: [
                    {
                      id: 'frenchmans-cove',
                      name: "Frenchman's Cove",
                      parish: 'Portland',
                      tags: ['Beach', 'Nature', 'Wellness'],
                      vibe: 'Quiet · Romantic · Untouched',
                      bestTime: 'Midweek afternoons',
                      coords: { latitude: 18.1747, longitude: -76.3856 },
                      why: "Perfect for peaceful beach yoga and paddleboarding in calm, crystal waters — Portland's best-kept secret.",
                    },
                  ],
                  suggestedActions: ['keep_chatting'],
                  guides: [],
                },
              },
            },
          },
          '400': {
            description: 'Empty message',
            content: { 'application/json': { schema: errorSchema, example: { error: 'Say something to Kairi first.' } } },
          },
          '429': {
            description: 'More than 20 chat turns/min from one IP',
            content: { 'application/json': { schema: errorSchema, example: { error: 'Too many requests — slow down a little.' } } },
          },
          '502': {
            description: 'AI failed',
            content: { 'application/json': { schema: errorSchema, example: { error: 'Kairi got tongue-tied — try again.' } } },
          },
        },
      },
    },
    '/v1/places': {
      get: {
        tags: ['Kairi Chat'],
        summary: 'All mappable places',
        description: 'The curated place registry with real coordinates — everything Kairi can pin. Useful for rendering the full map layer.',
        responses: {
          '200': {
            description: 'Curated places',
            content: {
              'application/json': {
                schema: {
                  type: 'object',
                  properties: {
                    places: {
                      type: 'array',
                      items: {
                        type: 'object',
                        properties: {
                          id: { type: 'string' },
                          name: { type: 'string' },
                          parish: { type: 'string' },
                          tags: { type: 'array', items: { type: 'string' } },
                          vibe: { type: 'string' },
                          bestTime: { type: 'string' },
                          coords: {
                            type: 'object',
                            properties: { latitude: { type: 'number' }, longitude: { type: 'number' } },
                          },
                        },
                      },
                    },
                  },
                },
                example: {
                  places: [
                    {
                      id: 'blue-lagoon',
                      name: 'Blue Lagoon',
                      parish: 'Portland',
                      tags: ['Nature', 'Adventure', 'Beach'],
                      vibe: 'Serene · Photogenic · Local favourite',
                      bestTime: 'Morning, before cruise crowds',
                      coords: { latitude: 18.1723, longitude: -76.4046 },
                    },
                  ],
                },
              },
            },
          },
        },
      },
    },
    '/v1/plan': {
      post: {
        tags: ['Itineraries'],
        summary: 'Get a trip plan (from a reel or from chat)',
        description: [
          '**The main endpoint.** Two ways in:',
          '- `{"url": ...}` — a TikTok link: reads the reel (caption, hashtags, creator) and builds the plan around what the reel is actually about. Hashtags are weighted **above** caption text for location signal — `#strauncastle` is more precise than "would go again 😭".',
          '- `{"interests": ...}` — free text from the Kairi chat (the vibe + interests she extracted): builds the plan around the traveller instead of a reel. Use this when `POST /v1/chat` suggests `plan_itinerary`.',
          '',
          'Either way it matches 3–5 vendors from the registry with a reason tied to a specific day. Slow by nature (20–60s of AI generation) — show a loader. The result is saved; keep `itinerary.id` for shareable links.',
        ].join('\n'),
        requestBody: {
          required: true,
          content: {
            'application/json': {
              schema: {
                type: 'object',
                properties: {
                  url: { type: 'string', description: 'A TikTok link (short share links fine). Provide this OR interests.' },
                  interests: { type: 'string', maxLength: 2000, description: 'Free text describing the traveller — usually the vibe + interests from the Kairi chat.' },
                },
              },
              examples: {
                'from a reel': { value: { url: EXAMPLE_REEL_URL } },
                'from the Kairi chat': {
                  value: { interests: 'restorative ocean escape: surfing, sunrise beach yoga, paddle boarding, fresh seafood, quiet coves' },
                },
              },
            },
          },
        },
        responses: {
          '200': {
            description: 'The generated plan + matched vendors',
            content: {
              'application/json': {
                schema: {
                  type: 'object',
                  properties: {
                    itinerary: itinerarySchema,
                    vendors: { type: 'array', items: matchedVendorSchema },
                  },
                },
                example: examplePlanResponse,
              },
            },
          },
          '400': {
            description: 'No URL in the request body',
            content: { 'application/json': { schema: errorSchema, example: { error: 'Paste a link first.' } } },
          },
          '422': {
            description: 'The link is dead, private, or mistyped — no plan is generated',
            content: {
              'application/json': {
                schema: errorSchema,
                example: { error: "Couldn't read this link — the video looks deleted, private, or mistyped." },
              },
            },
          },
          '429': {
            description: 'More than 10 plans/min from one IP',
            content: { 'application/json': { schema: errorSchema, example: { error: 'Too many requests — slow down a little.' } } },
          },
          '502': {
            description: 'AI generation failed',
            content: { 'application/json': { schema: errorSchema, example: { error: 'AI generation failed (502) — try again in a moment.' } } },
          },
        },
      },
    },
    '/v1/itineraries/{id}': {
      get: {
        tags: ['Itineraries'],
        summary: 'Open a saved plan (shareable link)',
        description: 'Every generated plan is saved under the `id` returned by `POST /v1/plan`. This endpoint powers shareable links — same response shape as `/v1/plan`.',
        parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'string' }, example: 'ai-1a2b3c4d' }],
        responses: {
          '200': {
            description: 'The plan with its matched vendors',
            content: {
              'application/json': {
                schema: {
                  type: 'object',
                  properties: {
                    itinerary: itinerarySchema,
                    vendors: { type: 'array', items: matchedVendorSchema },
                  },
                },
                example: examplePlanResponse,
              },
            },
          },
          '404': {
            description: 'Unknown id',
            content: { 'application/json': { schema: errorSchema, example: { error: 'Itinerary not found.' } } },
          },
        },
      },
    },
    '/v1/itineraries': {
      get: {
        tags: ['Itineraries'],
        summary: 'List recent plans',
        description: 'Newest first. Useful for a "recent trips" feed.',
        parameters: [{ name: 'limit', in: 'query', schema: { type: 'integer', default: 20, maximum: 100 } }],
        responses: {
          '200': {
            description: 'Recent plans',
            content: {
              'application/json': {
                schema: { type: 'object', properties: { itineraries: { type: 'array', items: itinerarySchema } } },
                example: { itineraries: [exampleItinerary] },
              },
            },
          },
        },
      },
    },
    '/v1/vendors': {
      get: {
        tags: ['Vendors'],
        summary: 'Browse local vendors',
        description: 'The registry the AI matches from. Filter by `type` (guide, food, stay, transport, attraction, craft) and/or `parish`. Best-rated first.',
        parameters: [
          { name: 'type', in: 'query', schema: { type: 'string', enum: ['guide', 'food', 'stay', 'transport', 'attraction', 'craft'] }, example: 'food' },
          { name: 'parish', in: 'query', schema: { type: 'string' }, example: 'Portland' },
        ],
        responses: {
          '200': {
            description: 'Matching vendors',
            content: {
              'application/json': {
                schema: { type: 'object', properties: { vendors: { type: 'array', items: vendorSchema } } },
                example: { vendors: [exampleVendorAsha, exampleVendorMissP] },
              },
            },
          },
        },
      },
      post: {
        tags: ['Vendors'],
        summary: 'Register a vendor',
        description: 'Onboarding for small businesses with no digital presence — a WhatsApp number is all they need. New vendors start unverified (verification is manual) and immediately become matchable by the AI.',
        requestBody: {
          required: true,
          content: {
            'application/json': {
              schema: {
                type: 'object',
                required: ['name', 'type', 'specialty', 'parish', 'bio'],
                properties: {
                  name: { type: 'string' },
                  type: { type: 'string', enum: ['guide', 'food', 'stay', 'transport', 'attraction', 'craft'] },
                  specialty: { type: 'string', description: 'One line: what they do' },
                  parish: { type: 'string' },
                  bio: { type: 'string', description: 'A couple of sentences in their own voice' },
                  priceFrom: { type: 'number', description: 'Starting price in USD' },
                  whatsapp: { type: 'string' },
                  instagram: { type: 'string' },
                  avatar: { type: 'string', format: 'uri' },
                },
              },
              example: {
                name: 'Blue Hole Tours',
                type: 'attraction',
                specialty: 'Secret falls swims',
                parish: 'St. Ann',
                bio: 'Family-run tours to the Blue Hole, small groups only.',
                priceFrom: 25,
                whatsapp: '+18765550199',
              },
            },
          },
        },
        responses: {
          '201': {
            description: 'Vendor created (unverified)',
            content: {
              'application/json': {
                schema: { type: 'object', properties: { vendor: vendorSchema } },
                example: {
                  vendor: {
                    id: 'v-9f8e7d6c',
                    name: 'Blue Hole Tours',
                    type: 'attraction',
                    specialty: 'Secret falls swims',
                    parish: 'St. Ann',
                    bio: 'Family-run tours to the Blue Hole, small groups only.',
                    priceFrom: 25,
                    whatsapp: '+18765550199',
                    verified: false,
                    reviews: 0,
                    createdAt: '2026-08-06T16:00:00.000Z',
                  },
                },
              },
            },
          },
          '400': {
            description: 'Validation error — the message names the field',
            content: { 'application/json': { schema: errorSchema, example: { error: 'bio: String must contain at least 10 character(s)' } } },
          },
        },
      },
    },
    '/v1/vendors/{id}/contact': {
      post: {
        tags: ['Vendors'],
        summary: 'Contact a vendor (booking enquiry)',
        description: [
          'What happens when a traveller taps **Contact** on a vendor card. Two things:',
          '',
          '1. A **lead** is stored for the vendor (their booking pipeline).',
          '2. You get back a ready-made **`wa.me` WhatsApp link** with a pre-filled message — open it and the traveller is one tap from a conversation with the vendor.',
          '',
          'Pass `itineraryId` so the vendor knows which trip plan the enquiry came from.',
        ].join('\n'),
        parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'string' }, example: 'asha' }],
        requestBody: {
          required: true,
          content: {
            'application/json': {
              schema: {
                type: 'object',
                required: ['contact'],
                properties: {
                  contact: { type: 'string', description: 'Phone or email the vendor can reply to' },
                  name: { type: 'string' },
                  message: { type: 'string', maxLength: 1000 },
                  itineraryId: { type: 'string' },
                },
              },
              example: {
                contact: 'traveller@example.com',
                name: 'Jordan',
                message: 'Want to do the Reach Falls day from my plan!',
                itineraryId: 'ai-1a2b3c4d',
              },
            },
          },
        },
        responses: {
          '200': {
            description: 'Lead stored + WhatsApp deep link',
            content: {
              'application/json': {
                schema: {
                  type: 'object',
                  properties: {
                    ok: { type: 'boolean' },
                    lead: {
                      type: 'object',
                      properties: {
                        id: { type: 'string' },
                        vendorId: { type: 'string' },
                        contact: { type: 'string' },
                        name: { type: 'string' },
                        message: { type: 'string' },
                        itineraryId: { type: 'string' },
                        createdAt: { type: 'string', format: 'date-time' },
                      },
                    },
                    whatsappLink: { type: 'string', format: 'uri', nullable: true },
                  },
                },
                example: {
                  ok: true,
                  lead: {
                    id: 'lead-3c4d5e6f',
                    vendorId: 'asha',
                    contact: 'traveller@example.com',
                    name: 'Jordan',
                    message: 'Want to do the Reach Falls day from my plan!',
                    itineraryId: 'ai-1a2b3c4d',
                    createdAt: '2026-08-06T16:05:00.000Z',
                  },
                  whatsappLink: 'https://wa.me/18765550102?text=Hi%20Asha!%20Found%20you%20on%20Kairi%20via%20my%20trip%20plan%20%E2%80%94%20Want%20to%20do%20the%20Reach%20Falls%20day%20from%20my%20plan!',
                },
              },
            },
          },
          '400': {
            description: 'Missing contact info',
            content: { 'application/json': { schema: errorSchema, example: { error: 'Leave a phone number or email so the vendor can reply.' } } },
          },
          '404': {
            description: 'Unknown vendor',
            content: { 'application/json': { schema: errorSchema, example: { error: 'Vendor not found.' } } },
          },
        },
      },
    },
    '/v1/extract': {
      post: {
        tags: ['Reels'],
        summary: 'Preview a reel (no AI, instant, free)',
        description: [
          'Reads the reel via TikTok\'s public oEmbed endpoint — caption, creator, hashtags, thumbnail. No AI call, no cost, ~1 second.',
          '',
          'Use it to validate a pasted link or show a "here\'s what we found" preview before committing to the slower `/v1/plan`.',
        ].join('\n'),
        requestBody: urlRequestBody,
        responses: {
          '200': {
            description: 'What the reel says',
            content: {
              'application/json': {
                schema: {
                  type: 'object',
                  properties: {
                    post: {
                      type: 'object',
                      properties: {
                        platform: { type: 'string' },
                        url: { type: 'string', format: 'uri' },
                        caption: { type: 'string' },
                        author: { type: 'string' },
                        hashtags: { type: 'array', items: { type: 'string' } },
                        locationHints: { type: 'array', items: { type: 'string' } },
                        thumbnailUrl: { type: 'string', format: 'uri' },
                        source: { type: 'string', enum: ['oembed', 'fallback'] },
                      },
                    },
                  },
                },
                example: { post: examplePost },
              },
            },
          },
          '400': {
            description: 'No URL supplied',
            content: { 'application/json': { schema: errorSchema, example: { error: 'Paste a link first.' } } },
          },
          '422': {
            description: 'Link is dead, private, or mistyped',
            content: {
              'application/json': {
                schema: errorSchema,
                example: { error: "Couldn't read this link — the video looks deleted, private, or mistyped." },
              },
            },
          },
          '502': {
            description: 'Could not reach TikTok',
            content: { 'application/json': { schema: errorSchema, example: { error: 'Could not reach the platform to read the post.' } } },
          },
        },
      },
    },
    '/health': {
      get: {
        tags: ['System'],
        summary: 'Is the API up?',
        description: 'Liveness check — also tells you whether the AI provider key is configured.',
        responses: {
          '200': {
            description: 'Service is up',
            content: {
              'application/json': {
                schema: {
                  type: 'object',
                  properties: {
                    ok: { type: 'boolean' },
                    ai: { type: 'object', properties: { minimax: { type: 'boolean' } } },
                    time: { type: 'string', format: 'date-time' },
                  },
                },
                example: { ok: true, ai: { minimax: true }, time: '2026-08-06T16:00:00.000Z' },
              },
            },
          },
        },
      },
    },
  },
} as const;
