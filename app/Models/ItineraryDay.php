<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItineraryDay extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'itinerary_id', 'day', 'title', 'location', 'latitude', 'longitude',
        'morning', 'afternoon', 'evening', 'tips',
    ];

    protected function casts(): array
    {
        return [
            'day' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function itinerary(): BelongsTo
    {
        return $this->belongsTo(Itinerary::class);
    }

    /** Map pins only exist for days the planner gave coordinates to. */
    public function hasCoords(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }
}
