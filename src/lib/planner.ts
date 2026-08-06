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
    'You are the trip planner behind Kairi, an app that turns Caribbean travel reels into real, followable Jamaica itineraries — and connects travellers to small local vendors with little or no digital presence.',
    '',
    `Build a day-by-day Jamaica itinerary inspired by this ${post.platform} post:`,
    post.hashtags.length
      ? `Hashtags (strongest location & vibe signal — weight these above the caption): ${post.hashtags.map((h) => `#${h}`).join(' ')}`
      : null,
    `Caption: ${post.caption || '(none)'}`,
    post.author ? `Creator: @${post.author}` : null,
    post.locationHints.length ? `Detected location hints: ${post.locationHints.join(', ')}` : null,
    '',
    'Guidelines:',
    '- Choose a realistic day count (3-7). Honour any day count implied by the reel; default to 4-5.',
    '- Keep travel geographically sensible across Jamaica; name real places, beaches, falls, and food spots.',
    '- If the reel wants quiet/uncrowded vibes, plan around crowds (weekday mornings, lesser-known alternatives).',
    '- morning/afternoon/evening are short activity phrases; tips are genuinely local (timing, what to order, transport).',
    '',
    'Vendor matching — this is core to Kairi, do not skip:',
    'From the directory below, pick 3-5 vendors that genuinely fit this itinerary (right parish, right activity). For each, write a one-sentence reason tied to a specific day or activity in YOUR plan. Use only ids from the directory.',
    '',
    'VENDOR DIRECTORY:',
    vendorDirectoryBlock(vendors),
    '',
    'Respond with ONLY a JSON object (no markdown fences, no prose) matching exactly this shape:',
    '{"title":string,"days":int,"tags":string[],"vibe":string,"description":string,"estimatedBudget":string,"bestFor":string,"schedule":[{"day":int,"title":string,"location":string,"morning":string,"afternoon":string,"evening":string,"tips":string}],"vendorMatches":[{"vendorId":string,"reason":string}]}',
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
    '- Choose a realistic day count (3-7); default to 4-5.',
    '- Keep travel geographically sensible across Jamaica; name real places, beaches, falls, and food spots.',
    '- Shape every day around their stated interests and vibe.',
    '- morning/afternoon/evening are short activity phrases; tips are genuinely local (timing, what to order, transport).',
    '',
    'Vendor matching — this is core to Kairi, do not skip:',
    'From the directory below, pick 3-5 vendors that genuinely fit this itinerary (right parish, right activity). For each, write a one-sentence reason tied to a specific day or activity in YOUR plan. Use only ids from the directory.',
    '',
    'VENDOR DIRECTORY:',
    vendorDirectoryBlock(vendors),
    '',
    'Respond with ONLY a JSON object (no markdown fences, no prose) matching exactly this shape:',
    '{"title":string,"days":int,"tags":string[],"vibe":string,"description":string,"estimatedBudget":string,"bestFor":string,"schedule":[{"day":int,"title":string,"location":string,"morning":string,"afternoon":string,"evening":string,"tips":string}],"vendorMatches":[{"vendorId":string,"reason":string}]}',
    `tags must only use values from: ${VALID_TAGS.join(', ')}`,
  ].join('\n');
}

type RawPlan = {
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
  const rawText: string = json?.choices?.[0]?.message?.content ?? '';
  // MiniMax-M2 emits <think>...</think> reasoning before the answer — drop it.
  return rawText.replace(/<think>[\s\S]*?<\/think>/g, '').trim();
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
  const text = await callMiniMax([{ role: 'user', content: prompt }]);
  const plan = extractJson<RawPlan>(text);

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
