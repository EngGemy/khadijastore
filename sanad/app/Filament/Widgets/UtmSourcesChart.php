<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Widgets\ChartWidget;

class UtmSourcesChart extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected static ?string $heading = 'قنوات الجذب';

    protected static ?string $description = 'آخر 30 يوم';

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = [
        'md' => 1,
        'xl' => 4,
    ];

    protected static ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $rows = Order::query()
            ->where('created_at', '>=', now()->subDays(30))
            ->whereIn('status', array_merge(OrderStatus::counted(), [OrderStatus::New->value]))
            ->selectRaw("coalesce(nullif(utm_source, ''), 'مباشر') as src, count(*) as c")
            ->groupBy('src')
            ->orderByDesc('c')
            ->limit(8)
            ->get();

        $colors = ['#2C4702', '#D9A441', '#3B82F6', '#7FA33A', '#B23A2E', '#8B5CF6', '#0EA5E9', '#F59E0B'];

        return [
            'datasets' => [[
                'label' => 'طلبات',
                'data' => $rows->pluck('c')->map(fn ($v) => (int) $v)->all() ?: [0],
                'backgroundColor' => array_slice($colors, 0, max(1, $rows->count() ?: 1)),
            ]],
            'labels' => $rows->pluck('src')->all() ?: ['—'],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'maintainAspectRatio' => false,
            'scales' => ['x' => ['display' => false], 'y' => ['display' => false]],
            'plugins' => ['legend' => ['position' => 'bottom', 'rtl' => true, 'textDirection' => 'rtl']],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
