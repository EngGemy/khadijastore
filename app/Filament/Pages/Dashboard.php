<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\AlertsOverview;
use App\Filament\Widgets\ExpiringOffers;
use App\Filament\Widgets\GovernoratesChart;
use App\Filament\Widgets\LatestOrders;
use App\Filament\Widgets\OpsOverview;
use App\Filament\Widgets\OrdersChart;
use App\Filament\Widgets\ReviewsQueue;
use App\Filament\Widgets\SmartAiOverview;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\TopProducts;
use App\Filament\Widgets\UtmSourcesChart;
use App\Filament\Widgets\WellnessConversionOverview;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static ?string $navigationLabel = 'الرئيسية';

    protected static ?int $navigationSort = -1;

    protected static ?string $title = 'لوحة التشغيل';

    public function getSubheading(): ?string
    {
        return 'ملخص سريع للمبيعات والكتالوج والمتابعات';
    }

    public function getColumns(): int|array
    {
        return [
            'default' => 1,
            'md' => 2,
            'xl' => 12,
        ];
    }

    public function getWidgets(): array
    {
        return [
            AlertsOverview::class,
            SmartAiOverview::class,
            StatsOverview::class,
            WellnessConversionOverview::class,
            OpsOverview::class,
            OrdersChart::class,
            TopProducts::class,
            UtmSourcesChart::class,
            GovernoratesChart::class,
            LatestOrders::class,
            ExpiringOffers::class,
            ReviewsQueue::class,
        ];
    }
}
