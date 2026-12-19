<?php

namespace App\Filament\Pages;

use App\Filament\Resources\OrderResource;
use App\Filament\Widgets\AlertsOverview;
use App\Filament\Widgets\ExpiringOffers;
use App\Filament\Widgets\GovernoratesChart;
use App\Filament\Widgets\LatestOrders;
use App\Filament\Widgets\OpsOverview;
use App\Filament\Widgets\OrdersChart;
use App\Filament\Widgets\ReviewsQueue;
use App\Filament\Widgets\SmartAiOverview;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\TodayActions;
use App\Filament\Widgets\TopProducts;
use App\Filament\Widgets\UtmSourcesChart;
use App\Filament\Widgets\WellnessConversionOverview;
use Filament\Actions\Action;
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

    protected static string $view = 'filament.pages.dashboard';

    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static ?string $navigationLabel = 'الرئيسية';

    protected static ?int $navigationSort = -1;

    protected static ?string $title = 'شغل النهارده';

    public function getHeading(): string
    {
        $hour = (int) now()->format('G');
        $hello = $hour < 12 ? 'صباح الخير' : ($hour < 18 ? 'مساء الخير' : 'مساء الخير');

        return $hello.' · شغل النهارده';
    }

    public function getSubheading(): ?string
    {
        return now()->translatedFormat('l j F Y').' · الطلبات والمهام المستنية الأول، وبعدين أرقام الفترة.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('newOrder')
                ->label('طلب جديد')
                ->icon('heroicon-o-plus')
                ->url(OrderResource::getUrl('create')),
            Action::make('dailyOps')
                ->label('مهام اليوم')
                ->icon('heroicon-o-clipboard-document-check')
                ->color('gray')
                ->url(DailyOps::getUrl()),
            Action::make('quote')
                ->label('عرض سعر')
                ->icon('heroicon-o-document-currency-dollar')
                ->color('gray')
                ->url(QuoteBuilder::getUrl()),
        ];
    }

    public function mount(): void
    {
        $this->filters = array_merge($this->defaultFilters(), $this->filters ?? []);
    }

    /** @return array{preset:string,startDate:string,endDate:string} */
    protected function defaultFilters(): array
    {
        return [
            'preset' => 'today',
            'startDate' => today()->toDateString(),
            'endDate' => today()->toDateString(),
        ];
    }

    public function filtersForm(Form $form): Form
    {
        return $form->schema([
            Section::make('فترة الأرقام')
                ->description('الأرقام والرسم بس. شغل النهارده فوق مش بيتغير.')
                ->compact()
                ->collapsed()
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
                                default => [today(), today()],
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

    public function getHeaderWidgetsColumns(): int|string|array
    {
        return $this->getColumns();
    }

    public function getFooterWidgetsColumns(): int|string|array
    {
        return $this->getColumns();
    }

    public function getWidgetData(): array
    {
        return [
            'filters' => $this->filters,
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            TodayActions::class,
            AlertsOverview::class,
        ];
    }

    public function getWidgets(): array
    {
        return [
            StatsOverview::class,
            OpsOverview::class,
            LatestOrders::class,
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [
            OrdersChart::class,
            TopProducts::class,
            UtmSourcesChart::class,
            GovernoratesChart::class,
            ExpiringOffers::class,
            ReviewsQueue::class,
            WellnessConversionOverview::class,
            SmartAiOverview::class,
        ];
    }
}
