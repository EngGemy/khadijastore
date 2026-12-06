<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class Comparison extends Model
{
    protected $guarded = [];

    protected $casts = [
        'product_ids' => 'array',
        'highlight_rows' => 'array',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function ctaVariant(): BelongsTo
    {
        return $this->belongsTo(Variant::class, 'cta_variant_id');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort')->orderByDesc('id');
    }

    public function products(): Collection
    {
        $ids = $this->product_ids ?: [];
        if (! $ids) {
            return collect();
        }

        return Product::active()->with(['images', 'activeVariants', 'category', 'approvedReviews'])
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn (Product $p) => array_search($p->id, $ids, true))
            ->values();
    }
}
