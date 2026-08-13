<?php

namespace App\Http\Resources;

use App\Models\TripLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Trip */
class TripResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'itineraryId' => $this->itinerary_id,
            'passenger' => $this->passenger,
            'email' => $this->email,
            'origin' => $this->origin,
            'departDate' => $this->depart_date?->toDateString(),
            'returnDate' => $this->return_date?->toDateString(),
            'flightBookingReference' => $this->flight_booking_reference,
            'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn (TripLine $line) => [
                'kind' => $line->kind->value,
                'label' => $line->label,
                'detail' => $line->detail,
                'amount' => $line->amount !== null ? (float) $line->amount : null,
                'currency' => $line->currency,
            ])),
            'totalAmount' => (float) $this->total_amount,
            'totalCurrency' => $this->total_currency,
            'status' => $this->status,
            'sandbox' => $this->sandbox,
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
