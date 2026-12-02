<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->where(fn (Builder $inner) => $inner->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $inner) => $inner->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    public static function normalizeCode(?string $code): ?string
    {
        $code = strtoupper(trim((string) $code));

        return $code !== '' ? $code : null;
    }

    public function isExpired(): bool
    {
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return true;
        }

        return (bool) ($this->ends_at && $this->ends_at->isPast());
    }

    public function isExhausted(): bool
    {
        return $this->usage_limit !== null && $this->used_count >= $this->usage_limit;
    }

    public function canUse(): bool
    {
        return $this->is_active && ! $this->isExpired() && ! $this->isExhausted();
    }

    /** Discount amount in EGP for a given subtotal (never exceeds subtotal). */
    public function discountFor(int $subtotal): int
    {
        if ($subtotal <= 0 || ! $this->canUse()) {
            return 0;
        }

        if ($this->min_subtotal !== null && $subtotal < $this->min_subtotal) {
            return 0;
        }

        $discount = $this->type === 'fixed'
            ? (int) $this->value
            : (int) round($subtotal * min(100, max(0, (int) $this->value)) / 100);

        if ($this->max_discount !== null) {
            $discount = min($discount, (int) $this->max_discount);
        }

        return max(0, min($discount, $subtotal));
    }

    public function typeLabel(): string
    {
        return $this->type === 'fixed' ? 'مبلغ ثابت' : 'نسبة %';
    }
}
