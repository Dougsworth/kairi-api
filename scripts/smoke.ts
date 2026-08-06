/**
 * End-to-end smoke test against a running local server.
 * Usage: npm run smoke  (server must be up on PORT or 8787)
 */
export {};

const json = async (r: Response): Promise<any> => r.json();

const BASE = `http://localhost:${process.env.PORT ?? 8787}`;
const TIKTOK = 'https://vt.tiktok.com/ZS4CFS4pd/'; // Strawn Castle reel (@itsbrialicia)

async function step<T>(name: string, fn: () => Promise<T>): Promise<T> {
  process.stdout.write(`→ ${name} ... `);
  try {
    const out = await fn();
    console.log('ok');
    return out;
  } catch (err) {
    console.log('FAIL');
    throw err;
  }
}

const health = await step('health', async () => {
  const r = await fetch(`${BASE}/health`);
  if (!r.ok) throw new Error(String(r.status));
  return json(r);
});
console.log('  ', JSON.stringify(health.ai));

await step('vendors list', async () => {
  const r = await fetch(`${BASE}/v1/vendors`);
  const j = await json(r);
  if (!r.ok || !Array.isArray(j.vendors) || j.vendors.length < 5) throw new Error('vendor seed missing');
  return j;
});

const chat = await step('Kairi chat (AI — may take a minute)', async () => {
  const r = await fetch(`${BASE}/v1/chat`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ message: 'i love surfing, beach yoga, paddle boarding and fresh seafood' }),
  });
  const j = await json(r);
  if (!r.ok || !j.reply) throw new Error(JSON.stringify(j).slice(0, 300));
  return j;
});
console.log(`   Kairi: "${chat.reply.slice(0, 80)}..."`);
console.log(`   vibe=${chat.vibe} | pins=${chat.places.map((p: any) => p.name).join(', ') || 'none yet'} | actions=${chat.suggestedActions.join(',')}`);

await step('places registry', async () => {
  const r = await fetch(`${BASE}/v1/places`);
  const j = await json(r);
  if (!r.ok || !j.places?.[0]?.coords?.latitude) throw new Error('places missing coords');
  return j;
});

await step('dead link rejected (422)', async () => {
  const r = await fetch(`${BASE}/v1/extract`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ url: 'https://www.tiktok.com/@nobody/video/000000' }),
  });
  if (r.status !== 422) throw new Error(`expected 422, got ${r.status}`);
  return json(r);
});

const extract = await step('extract real reel', async () => {
  const r = await fetch(`${BASE}/v1/extract`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ url: TIKTOK }),
  });
  const j = await json(r);
  if (!r.ok || !j.post?.caption) throw new Error(JSON.stringify(j));
  return j;
});
console.log(`   @${extract.post.author}: "${extract.post.caption.slice(0, 60)}..." tags=${extract.post.hashtags.join(',')}`);

const plan = await step('full plan (AI — may take a minute)', async () => {
  const r = await fetch(`${BASE}/v1/plan`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ url: TIKTOK }),
  });
  const j = await json(r);
  if (!r.ok || !j.itinerary?.schedule?.length) throw new Error(JSON.stringify(j).slice(0, 400));
  return j;
});
console.log(`   [${plan.itinerary.generator}] "${plan.itinerary.title}" — ${plan.itinerary.days} days, ${plan.vendors.length} vendors matched`);
for (const v of plan.vendors) console.log(`     • ${v.name} (${v.type}, ${v.parish}): ${v.matchReason}`);

await step('shareable itinerary fetch', async () => {
  const r = await fetch(`${BASE}/v1/itineraries/${plan.itinerary.id}`);
  const j = await json(r);
  if (!r.ok || j.itinerary.id !== plan.itinerary.id) throw new Error('itinerary not persisted');
  return j;
});

await step('vendor contact → lead + wa.me link', async () => {
  const vendorId = plan.vendors[0]?.id ?? 'asha';
  const r = await fetch(`${BASE}/v1/vendors/${vendorId}/contact`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      contact: 'traveller@example.com',
      message: 'Interested in day 2 of my plan!',
      itineraryId: plan.itinerary.id,
    }),
  });
  const j = await json(r);
  if (!r.ok || !j.ok) throw new Error(JSON.stringify(j));
  return j;
});

console.log('\nAll smoke tests passed.');
