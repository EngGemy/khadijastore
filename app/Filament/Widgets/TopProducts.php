<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\OrderItem;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class TopProducts extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static bool $isDiscovered = false;

    protected static ?string $heading = 'الأكثر مبيعًا';

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = [
        'md' => 1,
        'xl' => 4,
    ];

    protected static ?string $maxHeight = '260px';

    public function getDescription(): ?string
    {
        [$from, $to] = $this->period();

        if ($from->equalTo($to)) {
            return $from->translatedFormat('j F Y');
        }

        return $from->translatedFormat('j M').' → '.$to->translatedFormat('j M');
    }

    protected function getData(): array
    {
        [$from, $to] = $this->period();

        $rows = OrderItem::query()
            ->whereHas('order', fn ($q) => $q
                ->whereIn('status', array_merge(OrderStatus::counted(), [OrderStatus::New->value]))
                ->whereDate('created_at', '>=', $from)
                ->whereDate('created_at', '<=', $to))
            ->selectRaw('product_name, sum(qty) q')
            ->groupBy('product_name')
            ->orderByDesc('q')
            ->limit(6)
            ->get();

        return [
            'datasets' => [[
                'label' => 'قطع',
                'data' => $rows->pluck('q')->map(fn ($v) => (int) $v)->all(),
                'backgroundColor' => ['#2F4A10', '#E8A33D', '#7FA33A', '#B23A2E', '#3E6110', '#F2CD7E'],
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

    /** @return array{0: Carbon, 1: Carbon} */
    protected function period(): array
    {
        $from = filled($this->filters['startDate'] ?? null)
            ? Carbon::parse($this->filters['startDate'])->startOfDay()
            : today()->subDays(13)->startOfDay();
        $to = filled($this->filters['endDate'] ?? null)
            ? Carbon::parse($this->filters['endDate'])->startOfDay()
            : today()->startOfDay();

        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }
}
