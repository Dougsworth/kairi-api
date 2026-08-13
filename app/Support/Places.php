<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Curated Jamaica places with real map coordinates. Kairi's chat can only pin
 * places from this registry — anything the model invents is dropped.
 */
class Places
{
    /** @var list<array<string, mixed>> */
    private const PLACES = [
        [
            'id' => 'blue-lagoon',
            'name' => 'Blue Lagoon',
            'parish' => 'Portland',
            'tags' => ['Nature', 'Adventure', 'Beach'],
            'vibe' => 'Serene · Photogenic · Local favourite',
            'bestTime' => 'Morning, before cruise crowds',
            'coords' => ['latitude' => 18.1723, 'longitude' => -76.4046],
        ],
        [
            'id' => 'hidden-waterfalls',
            'name' => 'Hidden Waterfalls',
            'parish' => 'Portland',
            'tags' => ['Nature', 'Adventure'],
            'vibe' => 'Wild · Adventurous · Off-grid',
            'bestTime' => 'Weekday mornings after light rain',
            'coords' => ['latitude' => 18.0303, 'longitude' => -76.3222],
        ],
        [
            'id' => 'negril-cliffs',
            'name' => 'Negril West End Cliffs',
            'parish' => 'Westmoreland',
            'tags' => ['Beach', 'Nightlife', 'Food'],
            'vibe' => 'Sunset · Social · Iconic',
            'bestTime' => 'Golden hour into late evening',
            'coords' => ['latitude' => 18.2745, 'longitude' => -78.3772],
        ],
        [
            'id' => 'blue-mountains',
            'name' => 'Blue Mountain Peak',
            'parish' => 'St. Andrew',
            'tags' => ['Adventure', 'Nature', 'Wellness'],
            'vibe' => 'Epic · Early rise · Unforgettable',
            'bestTime' => 'Overnight hike for sunrise',
            'coords' => ['latitude' => 18.0458, 'longitude' => -76.6547],
        ],
        [
            'id' => 'dunns-river',
            'name' => "Dunn's River Falls",
            'parish' => 'St. Ann',
            'tags' => ['Adventure', 'Nature'],
            'vibe' => 'Energetic · Classic · Family-friendly',
            'bestTime' => 'Early morning to avoid crowds',
            'coords' => ['latitude' => 18.4147, 'longitude' => -77.137],
        ],
        [
            'id' => 'frenchmans-cove',
            'name' => "Frenchman's Cove",
            'parish' => 'Portland',
            'tags' => ['Beach', 'Nature', 'Wellness'],
            'vibe' => 'Quiet · Romantic · Untouched',
            'bestTime' => 'Midweek afternoons',
            'coords' => ['latitude' => 18.1747, 'longitude' => -76.3856],
        ],
        [
            'id' => 'boston-jerk',
            'name' => 'Boston Bay Jerk',
            'parish' => 'Portland',
            'tags' => ['Food', 'Culture'],
            'vibe' => 'Authentic · Spicy · Essential',
            'bestTime' => 'Lunch through late afternoon',
            'coords' => ['latitude' => 18.1447, 'longitude' => -76.3494],
        ],
        [
            'id' => 'ys-falls',
            'name' => 'YS Falls',
            'parish' => 'St. Elizabeth',
            'tags' => ['Nature', 'Adventure', 'Wellness'],
            'vibe' => 'Playful · Scenic · Relaxed',
            'bestTime' => 'Morning before school groups',
            'coords' => ['latitude' => 18.1972, 'longitude' => -77.7859],
        ],
        [
            'id' => 'kingston-street-food',
            'name' => 'Kingston Street Eats',
            'parish' => 'Kingston',
            'tags' => ['Food', 'Culture', 'Nightlife'],
            'vibe' => 'Urban · Bold · Local',
            'bestTime' => 'Friday evenings',
            'coords' => ['latitude' => 17.9714, 'longitude' => -76.793],
        ],
        [
            'id' => 'treasure-beach',
            'name' => 'Treasure Beach',
            'parish' => 'St. Elizabeth',
            'tags' => ['Beach', 'Culture', 'Wellness'],
            'vibe' => 'Bohemian · Slow · Genuine',
            'bestTime' => 'Dry season, weekdays',
            'coords' => ['latitude' => 17.8886, 'longitude' => -77.7599],
        ],
    ];

    /** @return Collection<int, array<string, mixed>> */
    public static function all(): Collection
    {
        return collect(self::PLACES);
    }

    /** @return array<string, mixed>|null */
    public static function find(?string $id): ?array
    {
        if ($id === null) {
            return null;
        }

        return self::all()->firstWhere('id', $id);
    }

    /** One line per place, for the prompt's place registry. */
    public static function registryBlock(): string
    {
        return self::all()
            ->map(fn (array $p) => sprintf(
                '- id:%s | %s | %s | %s | %s | best: %s',
                $p['id'], $p['name'], $p['parish'], implode('/', $p['tags']), $p['vibe'], $p['bestTime']
            ))
            ->implode("\n");
    }
}
