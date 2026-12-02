<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Widgets\ChartWidget;

class OrdersChart extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected static ?string $heading = 'الطلبات والمبيعات';

    protected static ?string $description = 'آخر 14 يوم';

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $maxHeight = '300px';

    protected function getData(): array
    {
        $days = collect(range(13, 0))->map(fn ($d) => today()->subDays($d));
        $rows = Order::where('created_at', '>=', today()->subDays(13))
            ->selectRaw('date(created_at) d, count(*) c, sum(case when status in (?, ?, ?) then total else 0 end) s', OrderStatus::counted())
            ->groupBy('d')->get()->keyBy('d');

        return [
            'datasets' => [
                [
                    'label' => 'الطلبات',
                    'data' => $days->map(fn ($d) => (int) ($rows[$d->toDateString()]->c ?? 0))->all(),
                    'borderColor' => '#D9A441',
                    'backgroundColor' => 'rgba(217,164,65,.15)',
                    'fill' => true,
                    'tension' => .35,
                    'yAxisID' => 'y',
                ],
                [
                    'label' => 'المبيعات (ج)',
                    'data' => $days->map(fn ($d) => (int) ($rows[$d->toDateString()]->s ?? 0))->all(),
                    'borderColor' => '#2C4702',
                    'tension' => .35,
                    'yAxisID' => 'y1',
                ],
            ],
            'labels' => $days->map(fn ($d) => $d->format('d/m'))->all(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'maintainAspectRatio' => false,
            'plugins' => ['legend' => ['position' => 'top', 'rtl' => true, 'textDirection' => 'rtl']],
            'scales' => [
                'y' => ['beginAtZero' => true, 'position' => 'left', 'ticks' => ['precision' => 0]],
                'y1' => ['beginAtZero' => true, 'position' => 'right', 'ticks' => ['precision' => 0], 'grid' => ['drawOnChartArea' => false]],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
