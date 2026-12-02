<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\OfferResource;
use App\Filament\Resources\OrderResource;
use App\Filament\Resources\ReviewResource;
use App\Filament\Resources\SalesRequestResource;
use App\Models\Order;
use App\Models\Review;
use App\Models\SalesRequest;
use App\Models\Variant;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Second KPI strip: action items that need attention today. */
class OpsOverview extends BaseWidget
{
    protected static bool $isDiscovered = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $overdue = SalesRequest::overdue()->count();
        $dueToday = SalesRequest::dueToday()->count();

        $byStatus = Order::query()
            ->selectRaw('status, count(*) c')
            ->whereIn('status', [OrderStatus::New->value, OrderStatus::Confirmed->value, OrderStatus::Shipped->value])
            ->groupBy('status')
            ->pluck('c', 'status');

        $pipeline = (int) ($byStatus[OrderStatus::New->value] ?? 0)
            + (int) ($byStatus[OrderStatus::Confirmed->value] ?? 0)
            + (int) ($byStatus[OrderStatus::Shipped->value] ?? 0);

        $liveOffers = Variant::offers()->count();
        $expiring = Variant::query()
            ->where('is_offer', true)
            ->where('is_active', true)
            ->whereNotNull('offer_ends_at')
            ->whereBetween('offer_ends_at', [now(), now()->addDays(7)])
            ->count();

        $pendingReviews = Review::where('is_approved', false)->count();

        return [
            Stat::make('متابعات متأخرة', number_format($overdue))
                ->description($dueToday ? "{$dueToday} ميعادها النهارده" : 'مفيش مواعيد النهارده')
                ->descriptionIcon('heroicon-m-phone-arrow-up-right')
                ->color($overdue ? 'danger' : 'success')
                ->url(SalesRequestResource::getUrl('index')),
            Stat::make('طلبات في الطريق', number_format($pipeline))
                ->description(sprintf(
                    'جديد %d · متأكد %d · اتشحن %d',
                    (int) ($byStatus[OrderStatus::New->value] ?? 0),
                    (int) ($byStatus[OrderStatus::Confirmed->value] ?? 0),
                    (int) ($byStatus[OrderStatus::Shipped->value] ?? 0),
                ))
                ->descriptionIcon('heroicon-m-truck')
                ->color($pipeline ? 'info' : 'gray')
                ->url(OrderResource::getUrl('index')),
            Stat::make('عروض شغالة', number_format($liveOffers))
                ->description($expiring ? "{$expiring} بتنتهي خلال أسبوع" : 'مفيش عروض قريبة الانتهاء')
                ->descriptionIcon('heroicon-m-tag')
                ->color($expiring ? 'warning' : 'success')
                ->url(OfferResource::getUrl('index')),
            Stat::make('تقييمات معلّقة', number_format($pendingReviews))
                ->description('مستنية موافقة قبل ما تظهر')
                ->descriptionIcon('heroicon-m-star')
                ->color($pendingReviews ? 'warning' : 'gray')
                ->url(ReviewResource::getUrl('index')),
        ];
    }
}
