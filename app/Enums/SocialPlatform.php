<?php

namespace App\Enums;

enum SocialPlatform: string
{
    case TikTok = 'tiktok';
    case Instagram = 'instagram';
    case Facebook = 'facebook';
    case Twitter = 'twitter';
    case YouTube = 'youtube';
    case Other = 'other';

    /** Which platform a pasted link belongs to. */
    public static function detect(string $url): self
    {
        $lower = strtolower($url);

        return match (true) {
            str_contains($lower, 'tiktok.com') => self::TikTok,
            str_contains($lower, 'instagram.com'), str_contains($lower, 'instagr.am') => self::Instagram,
            str_contains($lower, 'facebook.com'), str_contains($lower, 'fb.watch'), str_contains($lower, 'fb.com') => self::Facebook,
            str_contains($lower, 'twitter.com'), str_contains($lower, 'x.com'), str_contains($lower, 't.co/') => self::Twitter,
            str_contains($lower, 'youtube.com'), str_contains($lower, 'youtu.be') => self::YouTube,
            default => self::Other,
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
