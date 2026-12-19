<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\SmartAiHub;
use App\Filament\Pages\SmartCustomersAi;
use App\Filament\Pages\SmartQualityDesk;
use App\Models\Product;
use App\Models\SmartFeatureStat;
use App\Models\SmartInsight;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SmartAiOverview extends BaseWidget
{
    protected static bool $isDiscovered = false;

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $openInsights = SmartInsight::query()->current()->count();

        $featureHits = (int) SmartFeatureStat::query()
            ->where('stat_date', '>=', now()->subDays(7)->toDateString())
            ->sum('impressions');

        $active = Product::active()->count();
        $withBlurb = Product::active()->whereNotNull('compare_blurb')->where('compare_blurb', '!=', '')->count();
        $contentGaps = max(0, $active - $withBlurb);

        $cut = now()->subDays(60);
        $churnQuery = DB::table('orders')->select('phone');
        if (Schema::hasColumn('orders', 'deleted_at')) {
            $churnQuery->whereNull('deleted_at');
        }
        $churnCandidates = (int) $churnQuery
            ->groupBy('phone')
            ->havingRaw('MAX(created_at) < ?', [$cut])
            ->get()
            ->count();

        return [
            Stat::make('رؤى ذكية مفتوحة', number_format($openInsights))
                ->description('ملاحظات لسه محتاجة مراجعة')
                ->descriptionIcon('heroicon-m-light-bulb')
                ->color('info')
                ->url(SmartAiHub::getUrl()),
            Stat::make('استخدام الميزات (٧ أيام)', number_format($featureHits))
                ->description('مجموع الانطباعات في لوحة التحكم والمتجر')
                ->descriptionIcon('heroicon-m-sparkles')
                ->color('primary')
                ->url(SmartAiHub::getUrl()),
            Stat::make('فجوات المحتوى', number_format($contentGaps))
                ->description('منتجات بدون جملة مقارنة')
                ->descriptionIcon('heroicon-m-document-minus')
                ->color($contentGaps ? 'warning' : 'success')
                ->url(SmartQualityDesk::getUrl()),
            Stat::make('مرشّحو تسرب', number_format($churnCandidates))
                ->description('بدون طلب منذ ٦٠ يوم')
                ->descriptionIcon('heroicon-m-user-minus')
                ->color($churnCandidates ? 'danger' : 'success')
                ->url(SmartCustomersAi::getUrl()),
        ];
    }
}
