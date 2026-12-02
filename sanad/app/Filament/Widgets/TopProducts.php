<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\OrderItem;
use Filament\Widgets\ChartWidget;

class TopProducts extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected static ?string $heading = 'الأكثر مبيعًا';

    protected static ?string $description = 'آخر 30 يوم';

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = [
        'md' => 1,
        'xl' => 4,
    ];

    protected static ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $rows = OrderItem::query()
            ->whereHas('order', fn ($q) => $q->whereIn('status', array_merge(OrderStatus::counted(), [OrderStatus::New->value]))->where('created_at', '>=', now()->subDays(30)))
            ->selectRaw('product_name, sum(qty) q')->groupBy('product_name')->orderByDesc('q')->limit(6)->get();

        return [
            'datasets' => [[
                'label' => 'قطع',
                'data' => $rows->pluck('q')->map(fn ($v) => (int) $v)->all(),
                'backgroundColor' => ['#2C4702', '#D9A441', '#7FA33A', '#8B2E1F', '#3E6110', '#F2CD7E'],
            ]],
            'labels' => $rows->pluck('product_name')->all() ?: ['—'],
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
