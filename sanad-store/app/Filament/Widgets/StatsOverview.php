<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected static ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $today = Order::whereDate('created_at', today());
        $yesterday = Order::whereDate('created_at', today()->subDay())->count();
        $todayCount = (clone $today)->count();
        $trend = collect(range(6, 0))->map(fn ($d) => Order::whereDate('created_at', today()->subDays($d))->count())->all();

        $counted = OrderStatus::counted();
        $monthSales = Order::whereIn('status', $counted)->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->sum('total');
        $new = Order::where('status', OrderStatus::New)->count();
        $finished = Order::whereIn('status', [OrderStatus::Delivered->value, OrderStatus::Cancelled->value, OrderStatus::Returned->value])->where('created_at', '>=', now()->subDays(30));
        $deliveredRate = ($all = (clone $finished)->count()) ? round((clone $finished)->where('status', OrderStatus::Delivered)->count() / $all * 100) : null;

        return [
            Stat::make('طلبات النهارده', $todayCount)
                ->description($todayCount >= $yesterday ? 'امبارح '.$yesterday : 'أقل من امبارح ('.$yesterday.')')
                ->descriptionIcon($todayCount >= $yesterday ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($todayCount >= $yesterday ? 'success' : 'danger')->chart($trend),
            Stat::make('مستنية تأكيد', $new)->description('اتصل أو ابعت واتساب')->descriptionIcon('heroicon-m-phone')
                ->color($new ? 'warning' : 'success')->url(route('filament.admin.resources.orders.index', ['activeTab' => 'new'])),
            Stat::make('مبيعات الشهر', number_format($monthSales).' ج')->description('متأكد + اتشحن + اتسلّم')->color('primary'),
            Stat::make('نسبة الاستلام', $deliveredRate === null ? '—' : $deliveredRate.'%')->description('آخر 30 يوم: اتسلّم من اللي خلص')
                ->color($deliveredRate !== null && $deliveredRate < 75 ? 'danger' : 'success'),
        ];
    }
}
