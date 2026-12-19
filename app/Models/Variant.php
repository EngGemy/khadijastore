<?php

namespace App\Models;

use App\Support\Currency;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Variant extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_offer' => 'boolean',
        'is_active' => 'boolean',
        'free_shipping' => 'boolean',
        'offer_ends_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeOffers(Builder $q): Builder
    {
        return $q->where('is_active', true)->where('is_offer', true)
            ->where(fn ($q) => $q->whereNull('offer_ends_at')->orWhere('offer_ends_at', '>', now()))
            ->whereHas('product', fn ($p) => $p->where('is_active', true))
            ->orderBy('sort');
    }

    /**
     * One shared definition of an offer's state, used by the dashboard table, tabs and badge.
     * live | ended | paused | noprice | hidden
     */
    public function getOfferStatusAttribute(): string
    {
        if (! $this->is_active) {
            return 'paused';
        }
        if ($this->offer_ends_at && $this->offer_ends_at->isPast()) {
            return 'ended';
        }
        if ($this->price === null) {
            return 'noprice';
        }
        if ($this->product && ! $this->product->is_active) {
            return 'hidden';
        }

        return 'live';
    }

    public function getBuyableAttribute(): bool
    {
        return $this->is_active && $this->price !== null;
    }

    public function getPriceAttribute(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) Currency::convert((int) $value);
    }

    public function getOldPriceAttribute(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) Currency::convert((int) $value);
    }

    public function getSavingAttribute(): ?int
    {
        return $this->old_price && $this->price && $this->old_price > $this->price ? $this->old_price - $this->price : null;
    }

    public function getImageUrlAttribute(): ?string
    {
        return media_url($this->offer_image) ?? $this->product?->cover;
    }

    public function getLabelAttribute(): string
    {
        return $this->product->name.' — '.$this->name;
    }

    /** null stock = unlimited / not tracked. */
    public function tracksStock(): bool
    {
        return $this->stock !== null;
    }

    public function inStock(int $qty = 1): bool
    {
        return ! $this->tracksStock() || $this->stock >= $qty;
    }

    public function lowStockThreshold(): int
    {
        return (int) ($this->low_stock_threshold ?? 5);
    }

    public function isLowStock(?int $threshold = null): bool
    {
        $limit = $threshold ?? $this->lowStockThreshold();

        return $this->tracksStock() && $this->stock > 0 && $this->stock <= $limit;
    }

    public function isOutOfStock(): bool
    {
        return $this->tracksStock() && $this->stock <= 0;
    }

    public function stockMovements(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StockMovement::class)->latest();
    }
}
