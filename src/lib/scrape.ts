import type { ScrapedPost, SocialPlatform } from '../types.js';

/** The pasted link points at a video that is deleted, private, or mistyped. */
export class DeadLinkError extends Error {
  status = 422;
  constructor(message = "Couldn't read this link — the video looks deleted, private, or mistyped.") {
    super(message);
    this.name = 'DeadLinkError';
  }
}

export class UpstreamError extends Error {
  status = 502;
  constructor(message = 'Could not reach the platform to read the post.') {
    super(message);
    this.name = 'UpstreamError';
  }
}

export function detectPlatform(url: string): SocialPlatform {
  const lower = url.toLowerCase();
  if (lower.includes('tiktok.com')) return 'tiktok';
  if (lower.includes('instagram.com') || lower.includes('instagr.am')) return 'instagram';
  if (lower.includes('facebook.com') || lower.includes('fb.watch') || lower.includes('fb.com')) return 'facebook';
  if (lower.includes('twitter.com') || lower.includes('x.com') || lower.includes('t.co/')) return 'twitter';
  if (lower.includes('youtube.com') || lower.includes('youtu.be')) return 'youtube';
  return 'other';
}

/** Shared links often arrive wrapped in text — pull the first URL and clean it. */
export function normalizeUrl(raw: string): string {
  let url = raw.trim();
  const match = url.match(/https?:\/\/[^\s<>"']+/i);
  if (match) url = match[0];
  url = url.replace(/[),.;]+$/g, '');
  if (!/^https?:\/\//i.test(url) && /\./.test(url)) url = `https://${url}`;
  return url;
}

function extractHashtags(text: string): string[] {
  return [...new Set((text.match(/#[\wÀ-￿]+/g) || []).map((h) => h.replace(/^#/, '')))];
}

const JAMAICA_HINTS = [
  'jamaica', 'jamaican', 'kingston', 'montego', 'mo bay', 'negril', 'ocho rios',
  'port antonio', 'portland', 'blue mountain', 'blue lagoon', 'dunns river',
  "dunn's river", 'treasure beach', 'falmouth', 'runaway bay', 'frenchman',
  "doctor's cave", 'seven mile', 'boston bay', 'ys falls', "rick's cafe", 'bob marley',
];

function extractLocationHints(text: string): string[] {
  const lower = text.toLowerCase();
  return JAMAICA_HINTS.filter((h) => lower.includes(h)).map((h) =>
    h.split(' ').map((w) => w.charAt(0).toUpperCase() + w.slice(1)).join(' ')
  );
}

type OEmbed = {
  title?: string;
  author_name?: string;
  author_unique_id?: string;
  thumbnail_url?: string;
  code?: number;
};

/**
 * Free oEmbed readers — no auth, no token to expire. TikTok's endpoint accepts
 * short vt.tiktok.com / vm.tiktok.com share links directly; a {"code":400}
 * body means the video is dead/private → DeadLinkError, never a generic plan.
 */
const OEMBED_ENDPOINTS: Partial<Record<SocialPlatform, (url: string) => string>> = {
  tiktok: (url) => `https://www.tiktok.com/oembed?url=${encodeURIComponent(url)}`,
  youtube: (url) => `https://www.youtube.com/oembed?format=json&url=${encodeURIComponent(url)}`,
};

async function scrapeOEmbed(url: string, platform: SocialPlatform): Promise<ScrapedPost> {
  const endpoint = OEMBED_ENDPOINTS[platform]!(url);
  let res: Response;
  try {
    res = await fetch(endpoint, { signal: AbortSignal.timeout(15_000) });
  } catch {
    throw new UpstreamError();
  }

  const json = (await res.json().catch(() => null)) as OEmbed | null;
  if (!res.ok || !json || json.code || typeof json.title !== 'string') {
    throw new DeadLinkError();
  }

  const caption = json.title.trim();
  const author = json.author_unique_id || json.author_name || undefined;
  const hashtags = extractHashtags(caption);

  return {
    platform,
    url,
    caption,
    author,
    hashtags,
    locationHints: extractLocationHints(`${caption} ${hashtags.join(' ')}`),
    thumbnailUrl: typeof json.thumbnail_url === 'string' ? json.thumbnail_url : undefined,
    source: 'oembed',
  };
}

/** Best-effort read from the URL slug when no scraper covers the platform. */
function fallbackFromUrl(url: string, platform: SocialPlatform): ScrapedPost {
  const slug = decodeURIComponent(url.split('?')[0] || url);
  const caption = slug.replace(/https?:\/\//, '').replace(/[-_/]+/g, ' ');
  return {
    platform,
    url,
    caption,
    hashtags: extractHashtags(caption),
    locationHints: extractLocationHints(caption),
    source: 'fallback',
  };
}

export async function scrapePost(rawUrl: string): Promise<ScrapedPost> {
  const url = normalizeUrl(rawUrl);
  const platform = detectPlatform(url);

  if (OEMBED_ENDPOINTS[platform]) {
    // DeadLinkError deliberately propagates — a dead TikTok must surface as an
    // error, not silently produce a generic itinerary.
    return scrapeOEmbed(url, platform);
  }
  return fallbackFromUrl(url, platform);
}
