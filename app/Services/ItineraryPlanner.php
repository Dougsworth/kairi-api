<?php

namespace App\Services;

use App\Exceptions\PlannerException;
use App\Models\Itinerary;
use App\Models\Vendor;
use App\Support\ScrapedPost;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ItineraryPlanner
{
    public const VALID_TAGS = ['Adventure', 'Nature', 'Food', 'Culture', 'Beach', 'Nightlife', 'Wellness'];

    public function __construct(private readonly MiniMax $minimax) {}

    /**
     * Build and save an itinerary from either a scraped reel or free text the
     * traveller gave Kairi in chat.
     *
     * @throws PlannerException
     */
    public function generate(?ScrapedPost $post = null, ?string $interests = null): Itinerary
    {
        $vendors = Vendor::query()->get();

        $prompt = $post
            ? $this->reelPrompt($post, $vendors)
            : $this->interestsPrompt($interests ?? '', $vendors);

        $messages = [['role' => 'user', 'content' => $prompt]];

        $plan = $this->minimax->extractJson(
            $this->minimax->chatWithRetry($messages, 16384, 24576)
        );

        if (empty($plan['title']) || empty($plan['schedule']) || ! is_array($plan['schedule'])) {
            throw new PlannerException('AI returned an incomplete plan — try again.');
        }

        return $this->persist($plan, $post, $interests);
    }

    /** @param array<string, mixed> $plan */
    private function persist(array $plan, ?ScrapedPost $post, ?string $interests): Itinerary
    {
        return DB::transaction(function () use ($plan, $post, $interests) {
            $itinerary = Itinerary::create([
                'id' => 'ai-'.substr(Str::uuid()->toString(), 0, 8),
                'title' => $plan['title'],
                'days' => $plan['days'] ?? count($plan['schedule']),
                'tags' => collect($plan['tags'] ?? [])
                    ->intersect(self::VALID_TAGS)
                    ->values()
                    ->all(),
                'vibe' => $plan['vibe'] ?? null,
                'description' => $plan['description'] ?? '',
                'estimated_budget' => $plan['estimatedBudget'] ?? '',
                'best_for' => $plan['bestFor'] ?? '',
                'reel_destination' => $plan['reelDestination'] ?? null,
                'destination_airport' => $plan['destinationAirport'] ?? null,
                'reel_url' => $post?->url,
                'reel_platform' => $post?->platform->value ?? 'other',
                'reel_author' => $post?->author,
                'reel_caption' => $post?->caption ?? ($interests ?? ''),
                'reel_hashtags' => $post?->hashtags ?? [],
                'reel_thumbnail_url' => $post?->thumbnailUrl,
                'generator' => 'minimax',
            ]);

            foreach ($plan['schedule'] as $day) {
                $itinerary->schedule()->create([
                    'day' => $day['day'] ?? 1,
                    'title' => $day['title'] ?? '',
                    'location' => $day['location'] ?? '',
                    'latitude' => data_get($day, 'coords.latitude'),
                    'longitude' => data_get($day, 'coords.longitude'),
                    'morning' => $day['morning'] ?? '',
                    'afternoon' => $day['afternoon'] ?? '',
                    'evening' => $day['evening'] ?? '',
                    'tips' => $day['tips'] ?? null,
                ]);
            }

            // Only keep matches pointing at vendors that actually exist.
            $matches = collect($plan['vendorMatches'] ?? [])
                ->filter(fn ($m) => ! empty($m['vendorId']) && Vendor::whereKey($m['vendorId'])->exists())
                ->mapWithKeys(fn ($m) => [$m['vendorId'] => ['reason' => $m['reason'] ?? '']])
                ->all();

            $itinerary->vendors()->sync($matches);

            return $itinerary->load(['schedule', 'vendors']);
        });
    }

    /** @param Collection<int, Vendor> $vendors */
    private function reelPrompt(ScrapedPost $post, Collection $vendors): string
    {
        return collect([
            'You are the trip planner behind Kairi, an app that turns travel reels into real, followable itineraries — and connects travellers to small local vendors with little or no digital presence.',
            '',
            "Build a day-by-day itinerary for the EXACT destination this {$post->platform->value} post is about:",
            $post->hashtags
                ? 'Hashtags (strongest location & vibe signal — weight these above the caption): '.collect($post->hashtags)->map(fn ($h) => "#{$h}")->implode(' ')
                : null,
            'Caption: '.($post->caption ?: '(none)'),
            $post->author ? "Creator: @{$post->author}" : null,
            $post->locationHints ? 'Detected location hints: '.implode(', ', $post->locationHints) : null,
            '',
            'Guidelines:',
            '- reelDestination = the place the reel is about (e.g. "Santorini, Greece" or "Jamaica"). Plan THAT destination — the trip the viewer just fell in love with, not a substitute.',
            '- 3-5 days (default 4). Keep travel geographically sensible; name real places, beaches, viewpoints, food spots.',
            '- If the reel wants quiet/uncrowded vibes, plan around crowds (weekday mornings, lesser-known alternatives).',
            "- Each day: coords = approximate {latitude, longitude} of that day's main location, for map pins.",
            '- destinationAirport = IATA code of the main arrival airport for this trip (Jamaica → "KIN" or "MBJ", Santorini → "JTR").',
            '- BE FAST AND CONCISE: morning/afternoon/evening max 10 words each; tips max 14 words; description max 25 words. Do not overthink — a good plan now beats a perfect plan later.',
            '',
            'Vendor matching: ONLY if the destination is in Jamaica, pick 3-5 vendors from the directory below that genuinely fit (right parish, right activity), each with a one-sentence reason tied to a specific day. Use only ids from the directory. For any non-Jamaica destination, vendorMatches must be [].',
            '',
            'VENDOR DIRECTORY (Jamaica):',
            $this->vendorDirectory($vendors),
            '',
            'Respond with ONLY a JSON object (no markdown fences, no prose) matching exactly this shape:',
            '{"reelDestination":string,"destinationAirport":string,"title":string,"days":int,"tags":string[],"vibe":string,"description":string,"estimatedBudget":string,"bestFor":string,"schedule":[{"day":int,"title":string,"location":string,"coords":{"latitude":number,"longitude":number},"morning":string,"afternoon":string,"evening":string,"tips":string}],"vendorMatches":[{"vendorId":string,"reason":string}]}',
            'tags must only use values from: '.implode(', ', self::VALID_TAGS),
        ])->filter()->implode("\n");
    }

    /** @param Collection<int, Vendor> $vendors */
    private function interestsPrompt(string $interests, Collection $vendors): string
    {
        return collect([
            'You are the trip planner behind Kairi, an app that turns what travellers love into real, followable Jamaica itineraries — and connects them to small local vendors with little or no digital presence.',
            '',
            'Build a day-by-day Jamaica itinerary for a traveller who told Kairi this about themselves:',
            "\"{$interests}\"",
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
            $this->vendorDirectory($vendors),
            '',
            "Each day: coords = approximate {latitude, longitude} of that day's main location, for map pins.",
            'destinationAirport = IATA code of the main arrival airport (Jamaica → "KIN" or "MBJ").',
            '',
            'Respond with ONLY a JSON object (no markdown fences, no prose) matching exactly this shape:',
            '{"title":string,"destinationAirport":string,"days":int,"tags":string[],"vibe":string,"description":string,"estimatedBudget":string,"bestFor":string,"schedule":[{"day":int,"title":string,"location":string,"coords":{"latitude":number,"longitude":number},"morning":string,"afternoon":string,"evening":string,"tips":string}],"vendorMatches":[{"vendorId":string,"reason":string}]}',
            'tags must only use values from: '.implode(', ', self::VALID_TAGS),
        ])->implode("\n");
    }

    /** @param Collection<int, Vendor> $vendors */
    private function vendorDirectory(Collection $vendors): string
    {
        return $vendors->map(fn (Vendor $v) => sprintf(
            '- id:%s | %s (%s) | %s | %s | from $%s | %s',
            $v->id, $v->name, $v->type->value, $v->parish, $v->specialty, $v->price_from ?? '?', $v->bio
        ))->implode("\n");
    }
}
