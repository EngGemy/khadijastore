<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\OfferResource;
use App\Filament\Resources\ProductResource;
use App\Filament\Resources\ReviewResource;
use App\Models\Product;
use App\Models\Review;
use App\Models\Variant;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CatalogStats extends BaseWidget
{
    protected static ?int $sort = 5;

    protected static ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $active = Product::where('is_active', true)->count();
        $missingMeta = Product::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('meta_title')->orWhere('meta_title', '')
                    ->orWhereNull('meta_description')->orWhere('meta_description', '');
            })
            ->count();
        $liveOffers = Variant::offers()->count();
        $expiring = Variant::query()
            ->where('is_offer', true)
            ->where('is_active', true)
            ->whereNotNull('offer_ends_at')
            ->whereBetween('offer_ends_at', [now(), now()->addDays(7)])
            ->count();
        $pendingReviews = Review::where('is_approved', false)->count();

        return [
            Stat::make('منتجات نشطة', $active)
                ->description($missingMeta ? "{$missingMeta} بدون meta SEO" : 'كل المنتجات فيها meta')
                ->descriptionIcon($missingMeta ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-circle')
                ->color($missingMeta ? 'warning' : 'success')
                ->url(ProductResource::getUrl('index')),
            Stat::make('عروض شغالة', $liveOffers)
                ->description($expiring ? "{$expiring} بتنتهي خلال أسبوع" : 'مفيش عروض قريبة الانتهاء')
                ->descriptionIcon('heroicon-m-tag')
                ->color($expiring ? 'warning' : 'success')
                ->url(OfferResource::getUrl('index')),
            Stat::make('تقييمات معلّقة', $pendingReviews)
                ->description('مستنية موافقة')
                ->descriptionIcon('heroicon-m-star')
                ->color($pendingReviews ? 'warning' : 'gray')
                ->url(ReviewResource::getUrl('index')),
        ];
    }
}
