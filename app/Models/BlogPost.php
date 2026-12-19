<?php

namespace App\Models;

use App\Support\BlogTaxonomy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class BlogPost extends Model
{
    protected $guarded = [];

    protected $casts = [
        'sections' => 'array',
        'faqs' => 'array',
        'product_ids' => 'array',
        'tags' => 'array',
        'key_facts' => 'array',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderByDesc('published_at');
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

    public function categoryLabel(): ?string
    {
        return BlogTaxonomy::categoryLabel($this->category);
    }

    /** @return list<array{slug: string, label: string}> */
    public function tagLinks(): array
    {
        return collect($this->tags ?: [])
            ->map(fn ($slug) => [
                'slug' => (string) $slug,
                'label' => BlogTaxonomy::tagLabel((string) $slug) ?: (string) $slug,
            ])
            ->filter(fn (array $tag) => $tag['label'] !== '')
            ->values()
            ->all();
    }

    public function getCoverUrlAttribute(): ?string
    {
        return media_url($this->cover) ?: $this->products()->first()?->cover;
    }

    public function getReadingMinutesAttribute(): int
    {
        $text = collect($this->sections ?: [])
            ->map(fn ($s) => ($s['heading'] ?? '').' '.($s['body'] ?? ''))
            ->implode(' ');
        if (! $text) {
            $text = (string) $this->body;
        }
        $words = preg_split('/\s+/u', trim(strip_tags($text))) ?: [];
        $count = max(1, count(array_filter($words)));

        return max(1, (int) ceil($count / 180));
    }

    /** Render body paragraphs from stored sections or legacy plain body. */
    public function contentBlocks(): array
    {
        if (is_array($this->sections) && $this->sections !== []) {
            return collect($this->sections)->map(fn ($s) => [
                'heading' => trim((string) ($s['heading'] ?? '')),
                'body' => trim((string) ($s['body'] ?? '')),
            ])->filter(fn ($s) => $s['heading'] !== '' || $s['body'] !== '')->values()->all();
        }

        return collect(preg_split("/\n\s*\n/", trim((string) $this->body)) ?: [])
            ->map(fn ($p) => ['heading' => '', 'body' => trim($p)])
            ->filter(fn ($s) => $s['body'] !== '')
            ->values()
            ->all();
    }

    public static function uniqueSlug(string $base): string
    {
        $slug = Str::slug($base) ?: 'post-'.Str::lower(Str::random(8));
        $candidate = $slug;
        $i = 2;
        while (static::where('slug', $candidate)->exists()) {
            $candidate = $slug.'-'.$i;
            $i++;
        }

        return $candidate;
    }
}
