<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $guarded = [];

    protected $casts = [
        'benefits' => 'array',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'cost_per_gram' => 'float',
        'price_per_gram' => 'float',
        'discount_price_per_gram' => 'float',
        'dose_grams' => 'float',
        'take_days' => 'integer',
        'rest_days' => 'integer',
        'usage_methods' => 'array',
        'best_for' => 'array',
        'pairs_with' => 'array',
        'show_dose_calculator' => 'boolean',
    ];

    /** Whether this product has enough defaults to auto-build a usage schedule. */
    public function hasUsageScheduleDefaults(): bool
    {
        return (float) $this->dose_grams > 0 && (int) $this->take_days > 0;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(Variant::class)->orderBy('sort');
    }

    public function activeVariants(): HasMany
    {
        return $this->variants()->where('is_active', true);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->reviews()->where('is_approved', true)->latest();
    }

    public function questions(): HasMany
    {
        return $this->hasMany(ProductQuestion::class);
    }

    public function publishedQuestions(): HasMany
    {
        return $this->questions()->published();
    }

    /** Complementary products from pairs_with product IDs. */
    public function pairedProducts(int $limit = 4)
    {
        $ids = collect($this->pairs_with ?: [])->map(fn ($id) => (int) $id)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        return static::active()->with(['images', 'activeVariants', 'category'])
            ->whereIn('id', $ids)
            ->whereKeyNot($this->id)
            ->take($limit)
            ->get();
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort');
    }

    public function getCoverAttribute(): ?string
    {
        $img = $this->relationLoaded('images') ? $this->images->first() : $this->images()->first();

        return $img ? media_url($img->path) : asset('seed/placeholder.jpg');
    }

    public function getVideoUrlAttribute(): ?string
    {
        return media_url($this->video);
    }

    public function getPosterUrlAttribute(): ?string
    {
        return media_url($this->video_poster) ?? $this->cover;
    }

    /** First active non-offer variant (usually «100 جرام»), used for cards / default price. */
    public function getDefaultVariantAttribute(): ?Variant
    {
        $v = $this->relationLoaded('activeVariants') ? $this->activeVariants : $this->activeVariants()->get();

        return $v->first(fn (Variant $x) => ! $x->is_offer) ?? $v->first();
    }

    public function getRatingAttribute(): ?float
    {
        $avg = $this->approvedReviews()->avg('rating');

        return $avg ? round($avg, 1) : null;
    }
}
