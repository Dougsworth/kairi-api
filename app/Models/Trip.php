<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trip extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'itinerary_id', 'passenger', 'email', 'origin', 'depart_date',
        'return_date', 'flight_booking_reference', 'total_amount',
        'total_currency', 'status', 'sandbox',
    ];

    protected function casts(): array
    {
        return [
            'depart_date' => 'date',
            'return_date' => 'date',
            'total_amount' => 'decimal:2',
            'sandbox' => 'boolean',
        ];
    }

    public function itinerary(): BelongsTo
    {
        return $this->belongsTo(Itinerary::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(TripLine::class)->orderBy('position');
    }
}
