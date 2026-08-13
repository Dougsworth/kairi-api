<?php

namespace App\Services;

use App\Enums\VendorType;
use App\Exceptions\PlannerException;
use App\Models\Vendor;
use App\Support\Places;
use Illuminate\Support\Collection;

class KairiChat
{
    private const ACTIONS = ['plan_itinerary', 'find_guides', 'keep_chatting'];

    public function __construct(private readonly MiniMax $minimax) {}

    /**
     * @param  list<array{role: string, text: string}>  $history
     * @return array<string, mixed>
     *
     * @throws PlannerException
     */
    public function reply(string $message, array $history = []): array
    {
        $messages = collect([['role' => 'system', 'content' => $this->systemPrompt()]])
            // Cap history so a long chat can't blow the token budget.
            ->concat(collect($history)->take(-10)->map(fn (array $turn) => [
                'role' => $turn['role'] === 'kairi' ? 'assistant' : 'user',
                'content' => $turn['text'],
            ]))
            ->push(['role' => 'user', 'content' => $message])
            ->values()
            ->all();

        $raw = $this->minimax->extractJson(
            $this->minimax->chatWithRetry($messages, 3072, 6144)
        );

        if (! is_string($raw['reply'] ?? null) || trim($raw['reply']) === '') {
            throw new PlannerException('Kairi got tongue-tied — try again.');
        }

        // Ground pins in the registry — drop anything the model invented.
        $places = collect($raw['places'] ?? [])
            ->map(function ($match) {
                $place = Places::find($match['id'] ?? null);

                return $place ? [...$place, 'why' => (string) ($match['why'] ?? '')] : null;
            })
            ->filter()
            ->values();

        return [
            'reply' => trim($raw['reply']),
            'vibe' => $raw['vibe'] ?: null,
            'interests' => collect($raw['interests'] ?? [])->filter(fn ($i) => is_string($i))->take(12)->values()->all(),
            'places' => $places->all(),
            'suggestedActions' => collect($raw['suggestedActions'] ?? [])
                ->intersect(self::ACTIONS)
                ->values()
                ->all(),
        ];
    }

    /**
     * Guides near the places Kairi pinned. Falls back to every guide rather
     * than an empty list, so "find_guides" always returns something useful.
     *
     * @param  list<string>  $parishes
     * @return Collection<int, Vendor>
     */
    public function guidesFor(array $parishes): Collection
    {
        $guides = Vendor::query()->where('type', VendorType::Guide)->get();

        if (! $parishes) {
            return $guides;
        }

        $wanted = array_map('mb_strtolower', $parishes);

        $nearby = $guides->filter(fn (Vendor $v) => collect($wanted)
            ->contains(fn (string $p) => str_contains(mb_strtolower($v->parish), $p)));

        return $nearby->isNotEmpty() ? $nearby->values() : $guides;
    }

    private function systemPrompt(): string
    {
        return <<<PROMPT
        You are Kairi — a travel companion who knows Jamaica inside out and helps people figure out the trip they actually want.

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
        {$this->placeRegistry()}

        Respond with ONLY a JSON object (no markdown fences, no prose outside it):
        {"reply":string,"vibe":string|null,"interests":string[],"places":[{"id":string,"why":string}],"suggestedActions":("plan_itinerary"|"find_guides"|"keep_chatting")[]}
        PROMPT;
    }

    private function placeRegistry(): string
    {
        return Places::registryBlock();
    }
}
