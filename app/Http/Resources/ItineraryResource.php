<?php

namespace App\Http\Resources;

use App\Models\ItineraryDay;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Itinerary */
class ItineraryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reelDestination' => $this->reel_destination,
            'destinationAirport' => $this->destination_airport,
            'title' => $this->title,
            'days' => $this->days,
            'tags' => $this->tags,
            'vibe' => $this->vibe,
            'description' => $this->description,
            'estimatedBudget' => $this->estimated_budget,
            'bestFor' => $this->best_for,
            'schedule' => $this->whenLoaded('schedule', fn () => $this->schedule->map(fn (ItineraryDay $day) => [
                'day' => $day->day,
                'title' => $day->title,
                'location' => $day->location,
                'coords' => $day->hasCoords()
                    ? ['latitude' => $day->latitude, 'longitude' => $day->longitude]
                    : null,
                'morning' => $day->morning,
                'afternoon' => $day->afternoon,
                'evening' => $day->evening,
                'tips' => $day->tips,
            ])),
            'vendorMatches' => $this->whenLoaded('vendors', fn () => $this->vendors->map(fn (Vendor $v) => [
                'vendorId' => $v->id,
                'reason' => $v->pivot->reason,
            ])),
            'reel' => [
                'url' => $this->reel_url ?? '',
                'platform' => $this->reel_platform->value,
                'author' => $this->reel_author,
                'caption' => $this->reel_caption,
                'hashtags' => $this->reel_hashtags,
                'thumbnailUrl' => $this->reel_thumbnail_url,
            ],
            'generator' => $this->generator->value,
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
