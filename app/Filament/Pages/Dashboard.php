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
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static ?string $navigationLabel = 'الرئيسية';

    protected static ?int $navigationSort = -1;

    protected static ?string $title = 'لوحة التشغيل';

    public function getSubheading(): ?string
    {
        return 'ملخص سريع للمبيعات والكتالوج والمتابعات — غيّر الفترة من الفلتر تحت.';
    }

    public function mount(): void
    {
        $this->filters = array_merge($this->defaultFilters(), $this->filters ?? []);
    }

    /** @return array{preset:string,startDate:string,endDate:string} */
    protected function defaultFilters(): array
    {
        return [
            'preset' => '14',
            'startDate' => today()->subDays(13)->toDateString(),
            'endDate' => today()->toDateString(),
        ];
    }

    public function filtersForm(Form $form): Form
    {
        return $form->schema([
            Section::make('فترة لوحة التحكم')
                ->description('الفلتر بيطبّق على الإحصائيات والرسم البياني والمنتجات الأكثر مبيعًا.')
                ->compact()
                ->columns(['default' => 1, 'md' => 3])
                ->schema([
                    Select::make('preset')
                        ->label('اختصار')
                        ->options([
                            'today' => 'النهارده',
                            '7' => 'آخر 7 أيام',
                            '14' => 'آخر 14 يوم',
                            '30' => 'آخر 30 يوم',
                            'month' => 'الشهر الحالي',
                            'last_month' => 'الشهر اللي فات',
                        ])
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set) {
                            if (! $state) {
                                return;
                            }

                            [$from, $to] = match ($state) {
                                'today' => [today(), today()],
                                '7' => [today()->subDays(6), today()],
                                '14' => [today()->subDays(13), today()],
                                '30' => [today()->subDays(29), today()],
                                'month' => [now()->startOfMonth(), today()],
                                'last_month' => [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()],
                                default => [today()->subDays(13), today()],
                            };

                            $set('startDate', $from->toDateString());
                            $set('endDate', $to->toDateString());
                        }),
                    DatePicker::make('startDate')
                        ->label('من')
                        ->native(false)
                        ->live()
                        ->maxDate(fn (Get $get) => $get('endDate') ?: today()),
                    DatePicker::make('endDate')
                        ->label('إلى')
                        ->native(false)
                        ->live()
                        ->minDate(fn (Get $get) => $get('startDate'))
                        ->maxDate(today()),
                ]),
        ]);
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
