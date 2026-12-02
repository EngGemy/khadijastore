<?php

namespace App\Filament\Widgets;

use App\Models\AiCrawlerHit;
use App\Support\AiCrawlers;
use Filament\Widgets\ChartWidget;

class AiCrawlerChart extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected static ?string $heading = 'زيارات بوتات الذكاء الاصطناعي · آخر 14 يوم';

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $maxHeight = '280px';

    protected static bool $isLazy = false;

    protected function getData(): array
    {
        $days = collect(range(13, 0))->map(fn ($d) => today()->subDays($d));
        $rows = AiCrawlerHit::recent(14)
            ->selectRaw('hit_date, bot, sum(hits) as total')
            ->groupBy('hit_date', 'bot')
            ->get()
            ->groupBy(fn ($r) => $r->hit_date->toDateString());

        $bots = AiCrawlerHit::recent(14)
            ->selectRaw('bot, sum(hits) as total')
            ->groupBy('bot')
            ->orderByDesc('total')
            ->limit(6)
            ->pluck('bot');

        if ($bots->isEmpty()) {
            $bots = collect(['GPTBot', 'ClaudeBot', 'PerplexityBot', 'Bingbot']);
        }

        $palette = ['#2C4702', '#D9A441', '#3B82F6', '#B23A2E', '#8B5CF6', '#0EA5E9'];

        $datasets = $bots->values()->map(function ($bot, $i) use ($days, $rows, $palette) {
            return [
                'label' => AiCrawlers::label($bot),
                'data' => $days->map(function ($d) use ($rows, $bot) {
                    $day = $rows[$d->toDateString()] ?? collect();

                    return (int) ($day->firstWhere('bot', $bot)?->total ?? 0);
                })->all(),
                'borderColor' => $palette[$i % count($palette)],
                'backgroundColor' => $palette[$i % count($palette)],
                'tension' => 0.35,
                'fill' => false,
            ];
        })->all();

        return [
            'datasets' => $datasets,
            'labels' => $days->map(fn ($d) => $d->format('d/m'))->all(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['position' => 'bottom', 'rtl' => true, 'textDirection' => 'rtl']],
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
