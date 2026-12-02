<?php

namespace App\Filament\Widgets;

use App\Models\AiCrawlerHit;
use App\Support\AiCrawlers;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AiCrawlerStats extends BaseWidget
{
    protected static bool $isDiscovered = false;

    protected static ?int $sort = 0;

    protected static ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $today = (int) AiCrawlerHit::query()->whereDate('hit_date', today())->sum('hits');
        $week = (int) AiCrawlerHit::recent(7)->sum('hits');
        $top = AiCrawlerHit::recent(30)
            ->selectRaw('bot, sum(hits) as total')
            ->groupBy('bot')
            ->orderByDesc('total')
            ->first();
        $paths = (int) AiCrawlerHit::recent(14)->selectRaw('count(distinct path) as c')->value('c');

        return [
            Stat::make('زيارات النهارده', $today)
                ->description('بوتات AI وبحث')
                ->descriptionIcon('heroicon-m-sparkles')
                ->color($today ? 'success' : 'gray'),
            Stat::make('آخر 7 أيام', $week)
                ->description($paths.' صفحة اتزورت')
                ->color($week ? 'info' : 'gray'),
            Stat::make('الأكثر نشاطًا', $top ? AiCrawlers::label($top->bot) : '—')
                ->description($top ? number_format((int) $top->total).' زيارة / 30 يوم' : 'لسه مفيش زيارات مسجّلة')
                ->color($top ? 'primary' : 'gray'),
        ];
    }
}
