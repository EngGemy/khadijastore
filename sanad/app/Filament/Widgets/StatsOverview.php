<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static bool $isDiscovered = false;

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $todayCount = Order::whereDate('created_at', today())->count();
        $yesterday = Order::whereDate('created_at', today()->subDay())->count();
        $trend = collect(range(6, 0))->map(fn ($d) => Order::whereDate('created_at', today()->subDays($d))->count())->all();

        $monthSales = Order::whereIn('status', OrderStatus::counted())
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('total');

        $new = Order::where('status', OrderStatus::New)->count();
        $finished = Order::whereIn('status', [OrderStatus::Delivered->value, OrderStatus::Cancelled->value, OrderStatus::Returned->value])
            ->where('created_at', '>=', now()->subDays(30));
        $finishedCount = (clone $finished)->count();
        $deliveredRate = $finishedCount
            ? (int) round((clone $finished)->where('status', OrderStatus::Delivered)->count() / $finishedCount * 100)
            : null;

        return [
            Stat::make('طلبات النهارده', number_format($todayCount))
                ->description($todayCount >= $yesterday ? 'أعلى من امبارح ('.$yesterday.')' : 'أقل من امبارح ('.$yesterday.')')
                ->descriptionIcon($todayCount >= $yesterday ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($todayCount >= $yesterday ? 'success' : 'danger')
                ->chart($trend),
            Stat::make('مستنية تأكيد', number_format($new))
                ->description('اتصل أو ابعت واتساب')
                ->descriptionIcon('heroicon-m-phone')
                ->color($new ? 'warning' : 'success')
                ->url(route('filament.admin.resources.orders.index', ['activeTab' => 'new'])),
            Stat::make('مبيعات الشهر', number_format($monthSales).' ج')
                ->description('متأكد + اتشحن + اتسلّم')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('primary'),
            Stat::make('نسبة الاستلام', $deliveredRate === null ? '—' : $deliveredRate.'%')
                ->description('آخر 30 يوم من الطلبات اللي خلصت')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color($deliveredRate !== null && $deliveredRate < 75 ? 'danger' : 'success'),
        ];
    }
}
