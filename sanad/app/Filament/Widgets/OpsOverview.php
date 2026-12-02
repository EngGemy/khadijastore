<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
use App\Filament\Resources\ReviewResource;
use App\Filament\Resources\SalesRequestResource;
use App\Models\Order;
use App\Models\Review;
use App\Models\SalesRequest;
use App\Models\Variant;
use App\Services\GeminiUsageCoach;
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
        $lowStock = Variant::query()
            ->whereNotNull('stock')
            ->where('is_active', true)
            ->where('stock', '<=', 5)
            ->count();

        $staleNew = Order::query()
            ->where('status', OrderStatus::New)
            ->where('created_at', '<', now()->subHours(2))
            ->count();

        $withoutPlan = Order::query()
            ->whereIn('status', [OrderStatus::Confirmed->value, OrderStatus::Shipped->value, OrderStatus::Delivered->value])
            ->whereDoesntHave('usagePlans')
            ->count();

        $geminiOn = app(GeminiUsageCoach::class)->enabled();

        return [
            Stat::make('متابعات متأخرة', number_format($overdue))
                ->description($dueToday ? "{$dueToday} ميعادها النهارده" : 'مفيش مواعيد النهارده')
                ->descriptionIcon('heroicon-m-phone-arrow-up-right')
                ->color($overdue ? 'danger' : 'success')
                ->url(SalesRequestResource::getUrl('index')),
            Stat::make('جديد متأخر', number_format($staleNew))
                ->description($pipeline
                    ? sprintf('في الطريق: جديد %d · متأكد %d · اتشحن %d',
                        (int) ($byStatus[OrderStatus::New->value] ?? 0),
                        (int) ($byStatus[OrderStatus::Confirmed->value] ?? 0),
                        (int) ($byStatus[OrderStatus::Shipped->value] ?? 0))
                    : 'مفيش طلبات مستنية')
                ->descriptionIcon('heroicon-m-clock')
                ->color($staleNew ? 'danger' : 'success')
                ->url(OrderResource::getUrl('index', [
                    'tableFilters' => ['stale_new' => ['isActive' => true]],
                ])),
            Stat::make('من غير خطة أعشاب', number_format($withoutPlan))
                ->description($geminiOn ? 'طلبات مؤكدة/متشحونة محتاجة خطة' : 'مفتاح Gemini مش متضبط')
                ->descriptionIcon('heroicon-m-sparkles')
                ->color($withoutPlan ? 'warning' : 'success')
                ->url(OrderResource::getUrl('index', [
                    'tableFilters' => ['no_usage_plan' => ['isActive' => true]],
                ])),
            Stat::make('تقييمات معلّقة', number_format($pendingReviews))
                ->description($expiring ? "عروض بتنتهي قريب: {$expiring} من {$liveOffers}" : 'مستنية موافقة قبل ما تظهر')
                ->descriptionIcon('heroicon-m-star')
                ->color($pendingReviews ? 'warning' : 'gray')
                ->url(ReviewResource::getUrl('index')),
            Stat::make('مخزون منخفض', number_format($lowStock))
                ->description($lowStock ? '٥ أو أقل / خلصان' : 'الكميات تحت السيطرة')
                ->descriptionIcon('heroicon-m-archive-box')
                ->color($lowStock ? 'danger' : 'success')
                ->url(\App\Filament\Resources\ProductResource::getUrl('index')),
        ];
    }
}
