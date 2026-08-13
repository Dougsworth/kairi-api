<?php

namespace App\Support;

use App\Enums\SocialPlatform;

/** What we managed to read off a pasted reel link. */
readonly class ScrapedPost
{
    /**
     * @param  list<string>  $hashtags
     * @param  list<string>  $locationHints
     */
    public function __construct(
        public SocialPlatform $platform,
        public string $url,
        public string $caption,
        public array $hashtags = [],
        public array $locationHints = [],
        public ?string $author = null,
        public ?string $thumbnailUrl = null,
        public string $source = 'fallback',
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'platform' => $this->platform->value,
            'url' => $this->url,
            'caption' => $this->caption,
            'author' => $this->author,
            'hashtags' => $this->hashtags,
            'locationHints' => $this->locationHints,
            'thumbnailUrl' => $this->thumbnailUrl,
            'source' => $this->source,
        ];
    }
}
