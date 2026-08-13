<?php

namespace App\Models;

use App\Enums\VendorType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'name', 'type', 'specialty', 'parish', 'bio', 'price_from',
        'whatsapp', 'instagram', 'avatar', 'rating', 'reviews', 'quotes',
        'verified', 'sample',
    ];

    protected function casts(): array
    {
        return [
            'type' => VendorType::class,
            'price_from' => 'decimal:2',
            'rating' => 'decimal:1',
            'reviews' => 'integer',
            'quotes' => 'array',
            'verified' => 'boolean',
            'sample' => 'boolean',
        ];
    }

    public function itineraries(): BelongsToMany
    {
        return $this->belongsToMany(Itinerary::class)->withPivot('reason');
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function scopeOfType(Builder $query, ?string $type): Builder
    {
        return $query->when($type, fn (Builder $q) => $q->where('type', $type));
    }

    public function scopeInParish(Builder $query, ?string $parish): Builder
    {
        return $query->when($parish, fn (Builder $q) => $q->whereRaw('lower(parish) = ?', [strtolower($parish)]));
    }

    /**
     * Vendors with no digital presence get reached over WhatsApp, so hand the
     * client a ready-made deep link rather than a bare number.
     */
    public function whatsappLink(string $message): ?string
    {
        if (! $this->whatsapp) {
            return null;
        }

        $number = preg_replace('/\D/', '', $this->whatsapp);

        return "https://wa.me/{$number}?text=".rawurlencode($message);
    }
}
