<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class OrdersChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static bool $isDiscovered = false;

    protected static ?string $heading = 'الطلبات والمبيعات';

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $maxHeight = '300px';

    public function getDescription(): ?string
    {
        [$from, $to] = $this->period();

        if ($from->equalTo($to)) {
            return $from->translatedFormat('j F Y');
        }

        return $from->translatedFormat('j M').' → '.$to->translatedFormat('j M Y');
    }

    protected function getData(): array
    {
        [$from, $to] = $this->period();
        $daySpan = min(62, max(1, $from->diffInDays($to) + 1));
        $days = collect(range($daySpan - 1, 0))->map(fn ($d) => $to->copy()->subDays($d));

        $rows = Order::query()
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->selectRaw('date(created_at) d, count(*) c, sum(case when status in (?, ?, ?) then total else 0 end) s', OrderStatus::counted())
            ->groupBy('d')
            ->get()
            ->keyBy('d');

        return [
            'datasets' => [
                [
                    'label' => 'الطلبات',
                    'data' => $days->map(fn ($d) => (int) ($rows[$d->toDateString()]->c ?? 0))->all(),
                    'borderColor' => '#E8A33D',
                    'backgroundColor' => 'rgba(232,163,61,.16)',
                    'fill' => true,
                    'tension' => .35,
                    'yAxisID' => 'y',
                ],
                [
                    'label' => 'المبيعات (ج)',
                    'data' => $days->map(fn ($d) => (int) ($rows[$d->toDateString()]->s ?? 0))->all(),
                    'borderColor' => '#2F4A10',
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
