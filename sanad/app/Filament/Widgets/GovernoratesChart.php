<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Widgets\ChartWidget;

class GovernoratesChart extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected static ?string $heading = 'أعلى المحافظات';

    protected static ?string $description = 'آخر 30 يوم';

    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = [
        'md' => 2,
        'xl' => 4,
    ];

    protected static ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $rows = Order::query()
            ->where('orders.created_at', '>=', now()->subDays(30))
            ->whereIn('orders.status', OrderStatus::counted())
            ->leftJoin('governorates', 'governorates.id', '=', 'orders.governorate_id')
            ->selectRaw("coalesce(governorates.name, 'غير محدد') as gname, count(*) as c, sum(orders.total) as s")
            ->groupBy('gname')
            ->orderByDesc('c')
            ->limit(8)
            ->get();

        return [
            'datasets' => [[
                'label' => 'طلبات',
                'data' => $rows->pluck('c')->map(fn ($v) => (int) $v)->all() ?: [0],
                'backgroundColor' => 'rgba(47, 74, 16, 0.8)',
                'borderRadius' => 6,
                'barThickness' => 16,
            ]],
            'labels' => $rows->pluck('gname')->all() ?: ['—'],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'maintainAspectRatio' => false,
            'indexAxis' => 'y',
            'plugins' => ['legend' => ['display' => false]],
            'scales' => [
                'x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
