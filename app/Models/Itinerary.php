<?php

namespace App\Models;

use App\Enums\Generator;
use App\Enums\SocialPlatform;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Itinerary extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $table = 'itineraries';

    protected $fillable = [
        'id', 'title', 'days', 'tags', 'vibe', 'description', 'estimated_budget',
        'best_for', 'reel_destination', 'destination_airport', 'reel_url',
        'reel_platform', 'reel_author', 'reel_caption', 'reel_hashtags',
        'reel_thumbnail_url', 'generator',
    ];

    protected function casts(): array
    {
        return [
            'days' => 'integer',
            'tags' => 'array',
            'reel_hashtags' => 'array',
            'reel_platform' => SocialPlatform::class,
            'generator' => Generator::class,
        ];
    }

    /**
     * Named `schedule`, not `days` — the `days` column already holds the trip
     * length, and an attribute of the same name would shadow this relation.
     */
    public function schedule(): HasMany
    {
        return $this->hasMany(ItineraryDay::class)->orderBy('day');
    }

    public function vendors(): BelongsToMany
    {
        return $this->belongsToMany(Vendor::class)->withPivot('reason');
    }

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }
}
