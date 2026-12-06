<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class HerbGuide extends Model
{
    protected $guarded = [];

    protected $casts = [
        'product_ids' => 'array',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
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

        return Product::active()->with(['images', 'activeVariants', 'category'])
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn (Product $p) => array_search($p->id, $ids, true))
            ->values();
    }

    public function getCoverUrlAttribute(): ?string
    {
        return media_url($this->cover);
    }

    /** @return array<string, string> */
    public static function topics(): array
    {
        return [
            'usage' => 'طريقة الاستخدام',
            'compare' => 'مقارنات',
            'origin' => 'الأصل والجودة',
            'calm' => 'هدوء وتأمل',
            'stack' => 'خلطات وتجميع',
        ];
    }
}
