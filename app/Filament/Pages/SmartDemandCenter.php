<?php

namespace App\Filament\Pages;

use App\Models\Governorate;
use App\Models\Product;
use App\Services\Smart\AdminIntelligenceService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class SmartDemandCenter extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationGroup = 'ذكاء سند';

    protected static ?string $navigationLabel = 'الطلب والمخزون';

    protected static ?string $title = 'توقع الطلب والمخزون';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.smart-demand-center';

    public ?array $forecast = null;

    public ?array $reorder = null;

    public ?array $govHeat = null;

    public ?array $stockAlerts = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(): void
    {
        $this->loadData();
    }

    public function loadData(): void
    {
        $intel = app(AdminIntelligenceService::class);
        $forecast = $intel->demandForecast(14);
        $this->forecast = $forecast;
        $this->reorder = $intel->reorderSuggestions();
        $this->govHeat = $intel->govDemandHeat(30);
        $this->stockAlerts = $intel->smartStockAlerts();

        $names = Product::query()->pluck('name', 'id');
        $govs = Governorate::query()->pluck('name', 'id');

        if (is_array($this->forecast['top'] ?? null)) {
            $this->forecast['top'] = collect($this->forecast['top'])->map(function ($row) use ($names) {
                $row['product_name'] = $names[$row['product_id'] ?? 0] ?? '—';

                return $row;
            })->all();
        }

        if (is_array($this->govHeat['rows'] ?? null)) {
            $this->govHeat['rows'] = collect($this->govHeat['rows'])->map(function ($row) use ($govs) {
                $gid = is_array($row) ? ($row['governorate_id'] ?? null) : ($row->governorate_id ?? null);
                $count = is_array($row) ? ($row['c'] ?? 0) : ($row->c ?? 0);

                return ['name' => $govs[$gid] ?? 'غير محدد', 'orders' => (int) $count];
            })->all();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh')
                ->label('تحديث البيانات')
                ->icon('heroicon-o-arrow-path')
                ->action(function () {
                    $this->loadData();
                    Notification::make()->title('تم التحديث')->success()->send();
                }),
        ];
    }
}