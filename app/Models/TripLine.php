<?php

namespace App\Models;

use App\Enums\TripLineKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TripLine extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'trip_id', 'kind', 'label', 'detail', 'amount', 'currency', 'position',
    ];

    protected function casts(): array
    {
        return [
            'kind' => TripLineKind::class,
            'amount' => 'decimal:2',
            'position' => 'integer',
        ];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }
}
