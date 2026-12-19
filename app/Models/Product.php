<?php

namespace App\Models;

use App\Support\Audience;
use App\Support\ProductBenefits;
use App\Support\ProductUsage;
use App\Support\ReethaCopy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $guarded = [];

    protected $casts = [
        'benefits' => 'array',
        'benefits_female' => 'array',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'cost_per_gram' => 'float',
        'price_per_gram' => 'float',
        'discount_price_per_gram' => 'float',
        'dose_grams' => 'float',
        'take_days' => 'integer',
        'rest_days' => 'integer',
        'usage_methods' => 'array',
        'usage_methods_female' => 'array',
        'best_for' => 'array',
        'pairs_with' => 'array',
        'show_dose_calculator' => 'boolean',
    ];

    /**
     * Audience-aware storefront copy (Gemini-persisted when available).
     *
     * @return array{description: ?string, benefits: list<string>, how_to_use: ?string, usage_methods: list<array{title?: string, body?: string}>}
     */
    public function contentFor(?string $audience = null): array
    {
        if (ReethaCopy::isProduct($this)) {
            return ReethaCopy::contentFor($audience);
        }

        $audience = Audience::normalize($audience) ?? Audience::current() ?? Audience::MALE;

        if ($audience === Audience::FEMALE) {
            $benefits = array_values(array_filter((array) ($this->benefits_female ?: [])));
            $methods = array_values(array_filter((array) ($this->usage_methods_female ?: []), fn ($r) => is_array($r)));

            return [
                'description' => filled($this->description_female) ? (string) $this->description_female : (string) $this->description,
                'benefits' => $benefits !== []
                    ? $benefits
                    : ProductBenefits::forAudience($this->slug, $this->benefits ?? [], Audience::FEMALE),
                'how_to_use' => filled($this->how_to_use_female)
                    ? (string) $this->how_to_use_female
                    : (ProductUsage::forSlug($this->slug, Audience::FEMALE)['how_to_use'] ?? (string) $this->how_to_use),
                'usage_methods' => $methods !== []
                    ? $methods
                    : (ProductUsage::forSlug($this->slug, Audience::FEMALE)['usage_methods'] ?? []),
            ];
        }

        return [
            'description' => (string) $this->description,
            'benefits' => array_values(array_filter((array) ($this->benefits ?? []))),
            'how_to_use' => (string) $this->how_to_use,
            'usage_methods' => array_values(array_filter((array) ($this->usage_methods ?? []), fn ($r) => is_array($r))),
        ];
    }

    /** Whether this product has enough defaults to auto-build a usage schedule. */
    public function hasUsageScheduleDefaults(): bool
    {
        if (ReethaCopy::isProduct($this)) {
            return false;
        }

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

    /** Complementary products from pairs_with product IDs (keeps admin order). */
    public function pairedProducts(int $limit = 4)
    {
        $ids = collect($this->pairs_with ?: [])->map(fn ($id) => (int) $id)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        $products = static::active()->with(['images', 'activeVariants', 'category'])
            ->whereIn('id', $ids)
            ->whereKeyNot($this->id)
            ->get()
            ->keyBy('id');

        return $ids
            ->map(fn (int $id) => $products->get($id))
            ->filter()
            ->take($limit)
            ->values();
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
