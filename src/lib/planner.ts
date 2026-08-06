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

async function planWithMiniMax(post: ScrapedPost, vendors: Vendor[]): Promise<RawPlan> {
  const apiKey = process.env.MINIMAX_API_KEY;
  if (!apiKey) throw new PlannerError('Server missing MINIMAX_API_KEY.');

  const res = await fetch(MINIMAX_URL, {
    method: 'POST',
    headers: { Authorization: `Bearer ${apiKey}`, 'Content-Type': 'application/json' },
    body: JSON.stringify({
      model: MINIMAX_MODEL,
      messages: [{ role: 'user', content: buildPrompt(post, vendors) }],
      // M2 is a reasoning model — leave room for thinking + the full JSON plan.
      max_tokens: 8192,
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
  // MiniMax-M2 emits <think>...</think> reasoning before the answer — drop it,
  // then extract the JSON object (may still be wrapped in fences or preamble).
  const text = rawText.replace(/<think>[\s\S]*?<\/think>/g, '').trim();
  const match = text.match(/\{[\s\S]*\}/);
  if (!match) throw new PlannerError('AI returned no parseable plan — try again.');

  let plan: RawPlan;
  try {
    plan = JSON.parse(match[0]) as RawPlan;
  } catch {
    throw new PlannerError('AI returned malformed JSON — try again.');
  }
  if (!plan.title || !Array.isArray(plan.schedule) || plan.schedule.length === 0) {
    throw new PlannerError('AI returned an incomplete plan — try again.');
  }
  plan.tags = (plan.tags ?? []).filter((t) => VALID_TAGS.includes(t));
  plan.vendorMatches = (plan.vendorMatches ?? []).filter((m) => m?.vendorId);
  return plan;
}

export async function generateItinerary(post: ScrapedPost): Promise<Itinerary> {
  const vendors = store.listVendors();
  const raw = await planWithMiniMax(post, vendors);

  // Only keep vendor matches that exist in the directory.
  const vendorMatches = raw.vendorMatches.filter((m) => store.getVendor(m.vendorId));

  const itinerary: Itinerary = {
    id: `ai-${randomUUID().slice(0, 8)}`,
    ...raw,
    vendorMatches,
    reel: {
      url: post.url,
      platform: post.platform,
      author: post.author,
      caption: post.caption,
      hashtags: post.hashtags,
      thumbnailUrl: post.thumbnailUrl,
    },
    generator: 'minimax',
    createdAt: new Date().toISOString(),
  };

  store.saveItinerary(itinerary);
  return itinerary;
}
