<?php

namespace App\Filament\Resources\OrderResource\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OrderStatsOverview extends BaseWidget
{
    /** Shown only on the orders list via getHeaderWidgets — not the main dashboard. */
    protected static bool $isDiscovered = false;

    protected static ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $todayOrders = Order::whereDate('created_at', today())->count();

        $todaySales = (int) Order::query()
            ->whereDate('created_at', today())
            ->whereIn('status', OrderStatus::counted())
            ->sum('total');

        $pendingConfirm = Order::where('status', OrderStatus::New)->count();

        $delivered = Order::where('status', OrderStatus::Delivered)->count();
        $returned = Order::where('status', OrderStatus::Returned)->count();
        $rateBase = $delivered + $returned;
        $receiveRate = $rateBase > 0 ? (int) round(($delivered / $rateBase) * 100) : null;
        $awaitingCollection = Order::query()->awaitingCollection()->count();
        $collectedToday = (int) Order::query()->collected()->whereDate('collected_at', today())->sum('collected_amount');

        return [
            Stat::make('طلبات النهارده', (string) $todayOrders)
                ->description('كل الطلبات اللي دخلت النهارده')
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color(OrderStatus::New->color())
                ->url(route('filament.admin.resources.orders.index', ['activeTab' => 'all'])),

            Stat::make('مبيعات النهارده', money($todaySales))
                ->description('متأكد + اتشحن + اتسلّم')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color(OrderStatus::Delivered->color()),

            Stat::make('طلبات مستنية تأكيد', (string) $pendingConfirm)
                ->description('اتصل أو ابعت واتساب')
                ->descriptionIcon(OrderStatus::New->icon())
                ->color(OrderStatus::New->color())
                ->url(route('filament.admin.resources.orders.index', ['activeTab' => 'new'])),

            Stat::make('معدل الاستلام', $receiveRate === null ? '—' : $receiveRate.'%')
                ->description('اتسلّم ÷ (اتسلّم + مرتجع)')
                ->descriptionIcon(OrderStatus::Delivered->icon())
                ->color($receiveRate !== null && $receiveRate < 75
                    ? OrderStatus::Returned->color()
                    : OrderStatus::Delivered->color()),

            Stat::make('لم يتم التحصيل', (string) $awaitingCollection)
                ->description($collectedToday > 0 ? 'تم التحصيل النهارده '.money($collectedToday) : 'طلبات اتشحنت ولسه فلوسها ما وصلتش')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color($awaitingCollection > 0 ? 'warning' : 'success')
                ->url(route('filament.admin.resources.orders.index', ['activeTab' => 'awaiting_collection'])),
        ];
    }
}
