import { randomUUID } from 'node:crypto';
import type { Itinerary, ScrapedPost, Vendor } from '../types.js';
import { store } from './store.js';

const MINIMAX_MODEL = 'MiniMax-M2';
const MINIMAX_URL = 'https://api.minimax.io/v1/chat/completions';

const VALID_TAGS = ['Adventure', 'Nature', 'Food', 'Culture', 'Beach', 'Nightlife', 'Wellness'];

export class PlannerError extends Error {
  status = 502;
  constructor(message: string) {
    super(message);
    this.name = 'PlannerError';
  }
}

function vendorDirectoryBlock(vendors: Vendor[]): string {
  const lines = vendors.map(
    (v) => `- id:${v.id} | ${v.name} (${v.type}) | ${v.parish} | ${v.specialty} | from $${v.priceFrom ?? '?'} | ${v.bio}`
  );
  return lines.join('\n');
}

function buildPrompt(post: ScrapedPost, vendors: Vendor[]): string {
  return [
    'You are the trip planner behind Kairi, an app that turns travel reels into real, followable itineraries — and connects travellers to small local vendors with little or no digital presence.',
    '',
    `Build a day-by-day itinerary for the EXACT destination this ${post.platform} post is about:`,
    post.hashtags.length
      ? `Hashtags (strongest location & vibe signal — weight these above the caption): ${post.hashtags.map((h) => `#${h}`).join(' ')}`
      : null,
    `Caption: ${post.caption || '(none)'}`,
    post.author ? `Creator: @${post.author}` : null,
    post.locationHints.length ? `Detected location hints: ${post.locationHints.join(', ')}` : null,
    '',
    'Guidelines:',
    '- reelDestination = the place the reel is about (e.g. "Santorini, Greece" or "Jamaica"). Plan THAT destination — the trip the viewer just fell in love with, not a substitute.',
    '- 3-5 days (default 4). Keep travel geographically sensible; name real places, beaches, viewpoints, food spots.',
    '- If the reel wants quiet/uncrowded vibes, plan around crowds (weekday mornings, lesser-known alternatives).',
    '- Each day: coords = approximate {latitude, longitude} of that day\'s main location, for map pins.',
    '- destinationAirport = IATA code of the main arrival airport for this trip (Jamaica → "KIN" or "MBJ", Santorini → "JTR").',
    '- BE FAST AND CONCISE: morning/afternoon/evening max 10 words each; tips max 14 words; description max 25 words. Do not overthink — a good plan now beats a perfect plan later.',
    '',
    'Vendor matching: ONLY if the destination is in Jamaica, pick 3-5 vendors from the directory below that genuinely fit (right parish, right activity), each with a one-sentence reason tied to a specific day. Use only ids from the directory. For any non-Jamaica destination, vendorMatches must be [].',
    '',
    'VENDOR DIRECTORY (Jamaica):',
    vendorDirectoryBlock(vendors),
    '',
    'Respond with ONLY a JSON object (no markdown fences, no prose) matching exactly this shape:',
    '{"reelDestination":string,"destinationAirport":string,"title":string,"days":int,"tags":string[],"vibe":string,"description":string,"estimatedBudget":string,"bestFor":string,"schedule":[{"day":int,"title":string,"location":string,"coords":{"latitude":number,"longitude":number},"morning":string,"afternoon":string,"evening":string,"tips":string}],"vendorMatches":[{"vendorId":string,"reason":string}]}',
    `tags must only use values from: ${VALID_TAGS.join(', ')}`,
  ]
    .filter(Boolean)
    .join('\n');
}

/** Prompt variant for chat-driven planning — no reel, just what the user told Kairi. */
function buildInterestsPrompt(interests: string, vendors: Vendor[]): string {
  return [
    'You are the trip planner behind Kairi, an app that turns what travellers love into real, followable Jamaica itineraries — and connects them to small local vendors with little or no digital presence.',
    '',
    'Build a day-by-day Jamaica itinerary for a traveller who told Kairi this about themselves:',
    `"${interests}"`,
    '',
    'Guidelines:',
    '- 3-5 days (default 4). Keep travel geographically sensible across Jamaica; name real places.',
    '- Shape every day around their stated interests and vibe.',
    '- BE FAST AND CONCISE: morning/afternoon/evening max 10 words each; tips max 14 words; description max 25 words. Do not overthink — a good plan now beats a perfect plan later.',
    '',
    'Vendor matching — this is core to Kairi, do not skip:',
    'From the directory below, pick 3-5 vendors that genuinely fit this itinerary (right parish, right activity). For each, write a one-sentence reason tied to a specific day or activity in YOUR plan. Use only ids from the directory.',
    '',
    'VENDOR DIRECTORY:',
    vendorDirectoryBlock(vendors),
    '',
    'Each day: coords = approximate {latitude, longitude} of that day\'s main location, for map pins.',
    'destinationAirport = IATA code of the main arrival airport (Jamaica → "KIN" or "MBJ").',
    '',
    'Respond with ONLY a JSON object (no markdown fences, no prose) matching exactly this shape:',
    '{"title":string,"destinationAirport":string,"days":int,"tags":string[],"vibe":string,"description":string,"estimatedBudget":string,"bestFor":string,"schedule":[{"day":int,"title":string,"location":string,"coords":{"latitude":number,"longitude":number},"morning":string,"afternoon":string,"evening":string,"tips":string}],"vendorMatches":[{"vendorId":string,"reason":string}]}',
    `tags must only use values from: ${VALID_TAGS.join(', ')}`,
  ].join('\n');
}

type RawPlan = {
  reelDestination?: string;
  destinationAirport?: string;
  title: string;
  days: number;
  tags: string[];
  vibe: string;
  description: string;
  estimatedBudget: string;
  bestFor: string;
  schedule: Itinerary['schedule'];
  vendorMatches: Itinerary['vendorMatches'];
};

/** Shared MiniMax chat-completion call. Returns the assistant text with <think> blocks stripped. */
export async function callMiniMax(
  messages: Array<{ role: string; content: string }>,
  maxTokens = 8192
): Promise<string> {
  const apiKey = process.env.MINIMAX_API_KEY;
  if (!apiKey) throw new PlannerError('Server missing MINIMAX_API_KEY.');

  const res = await fetch(MINIMAX_URL, {
    method: 'POST',
    headers: { Authorization: `Bearer ${apiKey}`, 'Content-Type': 'application/json' },
    body: JSON.stringify({
      model: MINIMAX_MODEL,
      messages,
      // M2 is a reasoning model — leave room for thinking + the answer.
      max_tokens: maxTokens,
    }),
    signal: AbortSignal.timeout(120_000),
  });

  if (!res.ok) throw new PlannerError(`AI generation failed (${res.status}) — try again in a moment.`);
  const json: any = await res.json();
  // MiniMax returns HTTP 200 even on failures — the real status lives in base_resp.
  if (json?.base_resp?.status_code && json.base_resp.status_code !== 0) {
    throw new PlannerError(`MiniMax error ${json.base_resp.status_code}: ${json.base_resp.status_msg}`);
  }
  // M2 thinks before answering; if it hits the token cap the JSON is cut off.
  if (json?.choices?.[0]?.finish_reason === 'length') {
    throw new TruncatedError();
  }
  const rawText: string = json?.choices?.[0]?.message?.content ?? '';
  // MiniMax-M2 emits <think>...</think> reasoning before the answer — drop it.
  return rawText.replace(/<think>[\s\S]*?<\/think>/g, '').trim();
}

/** The model ran out of output tokens mid-answer — retry with a bigger budget. */
export class TruncatedError extends PlannerError {
  constructor() {
    super('AI response was cut short — try again.');
    this.name = 'TruncatedError';
  }
}

/** Extract and parse the first JSON object from model output (may be fenced or have preamble). */
export function extractJson<T>(text: string): T {
  const match = text.match(/\{[\s\S]*\}/);
  if (!match) throw new PlannerError('AI returned no parseable answer — try again.');
  try {
    return JSON.parse(match[0]) as T;
  } catch {
    throw new PlannerError('AI returned malformed JSON — try again.');
  }
}

async function planWithMiniMax(post: ScrapedPost | null, interests: string | null, vendors: Vendor[]): Promise<RawPlan> {
  const prompt = post ? buildPrompt(post, vendors) : buildInterestsPrompt(interests ?? '', vendors);

  // M2's thinking counts against max_tokens and its length varies run to run —
  // a long think can truncate the plan JSON. Retry once with a bigger budget.
  let plan: RawPlan;
  try {
    const text = await callMiniMax([{ role: 'user', content: prompt }], 16384);
    plan = extractJson<RawPlan>(text);
  } catch (err) {
    if (!(err instanceof PlannerError)) throw err;
    console.warn('Plan attempt 1 failed, retrying with larger budget:', err.message);
    const text = await callMiniMax([{ role: 'user', content: prompt }], 24576);
    plan = extractJson<RawPlan>(text);
  }

  if (!plan.title || !Array.isArray(plan.schedule) || plan.schedule.length === 0) {
    throw new PlannerError('AI returned an incomplete plan — try again.');
  }
  plan.tags = (plan.tags ?? []).filter((t) => VALID_TAGS.includes(t));
  plan.vendorMatches = (plan.vendorMatches ?? []).filter((m) => m?.vendorId);
  // The model occasionally omits optional prose fields — never let them be undefined.
  plan.days = plan.days || plan.schedule.length;
  plan.vibe = plan.vibe || '';
  plan.description = plan.description || '';
  plan.estimatedBudget = plan.estimatedBudget || '';
  plan.bestFor = plan.bestFor || '';
  return plan;
}

export async function generateItinerary(source: { post?: ScrapedPost; interests?: string }): Promise<Itinerary> {
  const vendors = store.listVendors();
  const post = source.post ?? null;
  const raw = await planWithMiniMax(post, source.interests ?? null, vendors);

  // Only keep vendor matches that exist in the directory.
  const vendorMatches = raw.vendorMatches.filter((m) => store.getVendor(m.vendorId));

  const itinerary: Itinerary = {
    id: `ai-${randomUUID().slice(0, 8)}`,
    ...raw,
    vendorMatches,
    reel: post
      ? {
          url: post.url,
          platform: post.platform,
          author: post.author,
          caption: post.caption,
          hashtags: post.hashtags,
          thumbnailUrl: post.thumbnailUrl,
        }
      : {
          url: '',
          platform: 'other',
          caption: source.interests ?? '',
          hashtags: [],
        },
    generator: 'minimax',
    createdAt: new Date().toISOString(),
  };

  store.saveItinerary(itinerary);
  return itinerary;
}
