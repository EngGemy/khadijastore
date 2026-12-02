<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
use App\Filament\Resources\SalesRequestResource;
use App\Models\Order;
use App\Models\SalesRequest;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SalesOpsStats extends BaseWidget
{
    protected static ?int $sort = 6;

    protected static ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $overdue = SalesRequest::overdue()->count();
        $dueToday = SalesRequest::dueToday()->count();
        $openFollowups = SalesRequest::open()->count();

        $byStatus = Order::query()
            ->selectRaw('status, count(*) c')
            ->whereIn('status', [OrderStatus::New->value, OrderStatus::Confirmed->value, OrderStatus::Shipped->value])
            ->groupBy('status')
            ->pluck('c', 'status');

        $pipeline = (int) ($byStatus[OrderStatus::New->value] ?? 0)
            + (int) ($byStatus[OrderStatus::Confirmed->value] ?? 0)
            + (int) ($byStatus[OrderStatus::Shipped->value] ?? 0);

        $pipelineLabel = sprintf(
            'جديد %d · متأكد %d · اتشحن %d',
            (int) ($byStatus[OrderStatus::New->value] ?? 0),
            (int) ($byStatus[OrderStatus::Confirmed->value] ?? 0),
            (int) ($byStatus[OrderStatus::Shipped->value] ?? 0),
        );

        return [
            Stat::make('متابعات متأخرة', $overdue)
                ->description($dueToday ? "{$dueToday} ميعادها النهارده" : 'مفيش مواعيد النهارده')
                ->descriptionIcon('heroicon-m-phone-arrow-up-right')
                ->color($overdue ? 'danger' : 'success')
                ->url(SalesRequestResource::getUrl('index')),
            Stat::make('متابعات مفتوحة', $openFollowups)
                ->description('كل الحالات المفتوحة')
                ->color($openFollowups ? 'warning' : 'gray')
                ->url(SalesRequestResource::getUrl('index')),
            Stat::make('طلبات في الطريق', $pipeline)
                ->description($pipelineLabel)
                ->descriptionIcon('heroicon-m-truck')
                ->color($pipeline ? 'info' : 'gray')
                ->url(OrderResource::getUrl('index')),
        ];
    }
}
