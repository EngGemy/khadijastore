<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Carbon\Carbon;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon as IlluminateCarbon;

class StatsOverview extends BaseWidget
{
    use InteractsWithPageFilters;

    protected static bool $isDiscovered = false;

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        [$from, $to] = $this->period();

        $periodCount = Order::query()
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->count();

        $daySpan = max(1, $from->diffInDays($to) + 1);
        $prevTo = $from->copy()->subDay();
        $prevFrom = $prevTo->copy()->subDays($daySpan - 1);
        $prevCount = Order::query()
            ->whereDate('created_at', '>=', $prevFrom)
            ->whereDate('created_at', '<=', $prevTo)
            ->count();

        $trendDays = min(14, $daySpan);
        $trend = collect(range($trendDays - 1, 0))->map(function ($d) use ($to) {
            return Order::whereDate('created_at', $to->copy()->subDays($d))->count();
        })->all();

        $periodSales = (int) Order::query()
            ->whereIn('status', OrderStatus::counted())
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->sum('total');

        $new = Order::where('status', OrderStatus::New)->count();
        $finished = Order::query()
            ->whereIn('status', [OrderStatus::Delivered->value, OrderStatus::Cancelled->value, OrderStatus::Returned->value])
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to);
        $finishedCount = (clone $finished)->count();
        $deliveredRate = $finishedCount
            ? (int) round((clone $finished)->where('status', OrderStatus::Delivered)->count() / $finishedCount * 100)
            : null;

        $periodLabel = $from->equalTo($to)
            ? $from->translatedFormat('j M')
            : $from->translatedFormat('j M').' → '.$to->translatedFormat('j M');

        return [
            Stat::make('طلبات الفترة', number_format($periodCount))
                ->description(
                    $periodCount >= $prevCount
                        ? 'أعلى من الفترة السابقة ('.number_format($prevCount).') · '.$periodLabel
                        : 'أقل من الفترة السابقة ('.number_format($prevCount).') · '.$periodLabel
                )
                ->descriptionIcon($periodCount >= $prevCount ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($periodCount >= $prevCount ? 'success' : 'danger')
                ->chart($trend),
            Stat::make('مستنية تأكيد', number_format($new))
                ->description('اتصل أو ابعت واتساب')
                ->descriptionIcon('heroicon-m-phone')
                ->color($new ? 'warning' : 'success')
                ->url(route('filament.admin.resources.orders.index', ['activeTab' => 'new'])),
            Stat::make('مبيعات الفترة', number_format($periodSales).' ج')
                ->description('متأكد + اتشحن + اتسلّم · '.$periodLabel)
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('primary'),
            Stat::make('نسبة الاستلام', $deliveredRate === null ? '—' : $deliveredRate.'%')
                ->description('من الطلبات اللي خلصت في الفترة')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color($deliveredRate !== null && $deliveredRate < 75 ? 'danger' : 'success'),
        ];
    }

    /** @return array{0: Carbon|IlluminateCarbon, 1: Carbon|IlluminateCarbon} */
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
