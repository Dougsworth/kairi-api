import { PlannerError, callMiniMax, extractJson } from './planner.js';
import { placeById, places } from '../data/places.seed.js';
import { store } from './store.js';

export type ChatTurn = { role: 'user' | 'kairi'; text: string };

export type ChatResult = {
  reply: string;
  vibe: string | null;
  interests: string[];
  places: Array<(typeof places)[number] & { why: string }>;
  suggestedActions: Array<'plan_itinerary' | 'find_guides' | 'keep_chatting'>;
};

const KAIRI_SYSTEM = `You are Kairi — a travel companion who knows Jamaica inside out and helps people figure out the trip they actually want.

Voice: write like a well-travelled friend texting — warm, specific, a little playful, zero effort to impress. Plain language. At most one emoji, and only when it earns its place.
Hard rules for the voice:
- NO forced Jamaican slang or patois ("yah mon", "irie", "wah gwaan", "likkle" are all banned). Local knowledge shows in the details you know, not an accent.
- No AI-speak or therapist-speak: never "I see a pattern in what you're saying", "It sounds like you...", "I'd be happy to", "Great question". Don't repeat their words back at them.
- No exclamation-mark pileups, no gushing. One sharp observation beats three compliments.
- Show you get them by being specific: "quiet coves, early starts, food worth the drive" — not "you love adventure and relaxation!"

Your job each turn:
1. Reply conversationally (2-3 sentences max). Ask one good follow-up question if you still need to understand them.
2. Extract their interests as short keywords (e.g. "surfing", "yoga", "street food").
3. When you can, name their overall vibe in one short phrase (e.g. "restorative ocean escape").
4. Pick 0-5 places FROM THE REGISTRY ONLY that genuinely match what they've said, each with a one-sentence reason tied to their interests. No matches yet is fine — an empty list beats a forced one.
5. Suggest what they might do next: "plan_itinerary" (when you understand their vibe well enough to build a trip), "find_guides" (when a local vendor would elevate what they want), and/or "keep_chatting".

PLACE REGISTRY (use these ids only):
${places.map((p) => `- id:${p.id} | ${p.name} | ${p.parish} | ${p.tags.join('/')} | ${p.vibe} | best: ${p.bestTime}`).join('\n')}

Respond with ONLY a JSON object (no markdown fences, no prose outside it):
{"reply":string,"vibe":string|null,"interests":string[],"places":[{"id":string,"why":string}],"suggestedActions":("plan_itinerary"|"find_guides"|"keep_chatting")[]}`;

type RawChat = {
  reply: string;
  vibe: string | null;
  interests: string[];
  places: Array<{ id: string; why: string }>;
  suggestedActions: string[];
};

export async function chatWithKairi(message: string, history: ChatTurn[] = []): Promise<ChatResult> {
  const messages = [
    { role: 'system', content: KAIRI_SYSTEM },
    // Cap history so a long chat can't blow the token budget.
    ...history.slice(-10).map((t) => ({
      role: t.role === 'kairi' ? 'assistant' : 'user',
      content: t.text,
    })),
    { role: 'user', content: message },
  ];

  // Chat replies are short, but M2's thinking varies — retry once with more room.
  let raw: RawChat;
  try {
    const text = await callMiniMax(messages, 3072);
    raw = extractJson<RawChat>(text);
  } catch (err) {
    if (!(err instanceof PlannerError)) throw err;
    const text = await callMiniMax(messages, 6144);
    raw = extractJson<RawChat>(text);
  }

  if (typeof raw.reply !== 'string' || !raw.reply.trim()) {
    throw new PlannerError('Kairi got tongue-tied — try again.');
  }

  const validActions = ['plan_itinerary', 'find_guides', 'keep_chatting'] as const;

  return {
    reply: raw.reply.trim(),
    vibe: raw.vibe || null,
    interests: Array.isArray(raw.interests) ? raw.interests.filter((i) => typeof i === 'string').slice(0, 12) : [],
    // Ground pins in the registry — drop anything the model invented.
    places: (Array.isArray(raw.places) ? raw.places : [])
      .map((m) => {
        const place = placeById.get(m?.id);
        return place ? { ...place, why: String(m.why ?? '') } : null;
      })
      .filter((p): p is NonNullable<typeof p> => p !== null),
    suggestedActions: (Array.isArray(raw.suggestedActions) ? raw.suggestedActions : []).filter(
      (a): a is (typeof validActions)[number] => (validActions as readonly string[]).includes(a)
    ),
  };
}

/** Guide suggestions for the "find_guides" action — reuses the vendor registry. */
export function guidesForInterests(parishes: string[]): ReturnType<typeof store.listVendors> {
  const all = store.listVendors({ type: 'guide' });
  if (!parishes.length) return all;
  const wanted = parishes.map((p) => p.toLowerCase());
  const inParish = all.filter((v) => wanted.some((p) => v.parish.toLowerCase().includes(p)));
  return inParish.length ? inParish : all;
}
