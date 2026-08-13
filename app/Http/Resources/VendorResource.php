<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Vendor */
class VendorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type->value,
            'specialty' => $this->specialty,
            'parish' => $this->parish,
            'bio' => $this->bio,
            'priceFrom' => $this->price_from !== null ? (float) $this->price_from : null,
            'whatsapp' => $this->whatsapp,
            'instagram' => $this->instagram,
            'avatar' => $this->avatar,
            'rating' => $this->rating !== null ? (float) $this->rating : null,
            'reviews' => $this->reviews,
            'quotes' => $this->quotes,
            'verified' => $this->verified,
            'sample' => $this->sample,
            'createdAt' => $this->created_at?->toIso8601String(),
            // Present only when the vendor was loaded through an itinerary.
            'matchReason' => $this->whenPivotLoaded('itinerary_vendor', fn () => $this->pivot->reason),
        ];
    }
}
