<?php

namespace App\Filament\Pages;

use App\Filament\Resources\ProductResource;
use App\Models\Product;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class SeoHealth extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-magnifying-glass-circle';

    protected static ?string $navigationGroup = 'التقارير والظهور';

    protected static ?string $navigationLabel = 'صحة SEO';

    protected static ?string $title = 'صحة SEO للمنتجات';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.seo-health';

    public function getRowsProperty(): Collection
    {
        return Product::query()
            ->with(['images', 'variants'])
            ->orderBy('name')
            ->get()
            ->map(function (Product $p) {
                $issues = [];
                if (blank($p->meta_title)) {
                    $issues[] = 'بدون عنوان SEO';
                }
                if (blank($p->meta_description)) {
                    $issues[] = 'بدون وصف SEO';
                }
                if ($p->images->isEmpty()) {
                    $issues[] = 'بدون صورة';
                }
                if (blank($p->video)) {
                    $issues[] = 'بدون فيديو';
                }
                if (blank($p->benefits) || count((array) $p->benefits) === 0) {
                    $issues[] = 'بدون فوائد';
                }
                if ($p->variants->whereNotNull('price')->whereNull('cost')->isNotEmpty() && $p->cost_per_gram === null) {
                    $issues[] = 'بدون تكلفة';
                }
                if (! $p->is_active) {
                    $issues[] = 'غير نشط';
                }

                $score = max(0, 100 - (count($issues) * 15));

                return (object) [
                    'product' => $p,
                    'issues' => $issues,
                    'score' => $score,
                    'edit_url' => ProductResource::getUrl('edit', ['record' => $p]),
                ];
            })
            ->sortBy('score')
            ->values();
    }

    public function getSummaryProperty(): array
    {
        $rows = $this->rows;

        return [
            'total' => $rows->count(),
            'healthy' => $rows->where('score', '>=', 85)->count(),
            'needs_work' => $rows->where('score', '<', 85)->count(),
            'avg' => $rows->isEmpty() ? 0 : (int) round($rows->avg('score')),
        ];
    }
}
