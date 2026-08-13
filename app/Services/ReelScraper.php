<?php

namespace App\Services;

use App\Enums\SocialPlatform;
use App\Exceptions\DeadLinkException;
use App\Exceptions\UpstreamException;
use App\Support\ScrapedPost;
use Illuminate\Support\Facades\Http;

/**
 * Reads a pasted reel link. Uses free oEmbed endpoints where they exist — no
 * auth, no token to expire — and falls back to reading the URL slug elsewhere.
 */
class ReelScraper
{
    private const JAMAICA_HINTS = [
        'jamaica', 'jamaican', 'kingston', 'montego', 'mo bay', 'negril', 'ocho rios',
        'port antonio', 'portland', 'blue mountain', 'blue lagoon', 'dunns river',
        "dunn's river", 'treasure beach', 'falmouth', 'runaway bay', 'frenchman',
        "doctor's cave", 'seven mile', 'boston bay', 'ys falls', "rick's cafe", 'bob marley',
    ];

    public function scrape(string $rawUrl): ScrapedPost
    {
        $url = $this->normalizeUrl($rawUrl);
        $platform = SocialPlatform::detect($url);

        return match ($platform) {
            // A dead TikTok must surface as an error, never a generic itinerary.
            SocialPlatform::TikTok => $this->viaOEmbed($url, $platform, "https://www.tiktok.com/oembed?url=".urlencode($url)),
            SocialPlatform::YouTube => $this->viaOEmbed($url, $platform, "https://www.youtube.com/oembed?format=json&url=".urlencode($url)),
            default => $this->fromUrlSlug($url, $platform),
        };
    }

    /** Shared links often arrive wrapped in text — pull the first URL and clean it. */
    public function normalizeUrl(string $raw): string
    {
        $url = trim($raw);

        if (preg_match('~https?://[^\s<>"\']+~i', $url, $match)) {
            $url = $match[0];
        }

        $url = rtrim($url, '),.;');

        if (! preg_match('~^https?://~i', $url) && str_contains($url, '.')) {
            $url = "https://{$url}";
        }

        return $url;
    }

    private function viaOEmbed(string $url, SocialPlatform $platform, string $endpoint): ScrapedPost
    {
        try {
            $response = Http::timeout(15)->acceptJson()->get($endpoint);
        } catch (\Throwable) {
            throw new UpstreamException;
        }

        $json = $response->json();

        // TikTok answers {"code":400} for videos that are gone or private.
        if ($response->failed() || ! is_array($json) || ! empty($json['code']) || ! is_string($json['title'] ?? null)) {
            throw new DeadLinkException;
        }

        $caption = trim($json['title']);
        $hashtags = $this->hashtags($caption);

        return new ScrapedPost(
            platform: $platform,
            url: $url,
            caption: $caption,
            hashtags: $hashtags,
            locationHints: $this->locationHints($caption.' '.implode(' ', $hashtags)),
            author: $json['author_unique_id'] ?? $json['author_name'] ?? null,
            thumbnailUrl: is_string($json['thumbnail_url'] ?? null) ? $json['thumbnail_url'] : null,
            source: 'oembed',
        );
    }

    /** Best-effort read from the URL slug when no reader covers the platform. */
    private function fromUrlSlug(string $url, SocialPlatform $platform): ScrapedPost
    {
        $slug = urldecode(explode('?', $url)[0] ?: $url);
        $caption = preg_replace('~[-_/]+~', ' ', preg_replace('~https?://~', '', $slug));

        return new ScrapedPost(
            platform: $platform,
            url: $url,
            caption: $caption,
            hashtags: $this->hashtags($caption),
            locationHints: $this->locationHints($caption),
            source: 'fallback',
        );
    }

    /** @return list<string> */
    private function hashtags(string $text): array
    {
        preg_match_all('/#[\p{L}\p{N}_]+/u', $text, $matches);

        return array_values(array_unique(array_map(
            fn (string $h) => ltrim($h, '#'),
            $matches[0] ?? []
        )));
    }

    /** @return list<string> */
    private function locationHints(string $text): array
    {
        $lower = mb_strtolower($text);

        return array_values(array_map(
            fn (string $hint) => mb_convert_case($hint, MB_CASE_TITLE),
            array_filter(self::JAMAICA_HINTS, fn (string $hint) => str_contains($lower, $hint))
        ));
    }
}
