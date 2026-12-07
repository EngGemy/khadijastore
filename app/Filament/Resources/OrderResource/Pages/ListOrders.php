<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Enums\OrderStatus;
use App\Filament\Exports\OrderExporter;
use App\Filament\Resources\OrderResource;
use App\Filament\Resources\OrderResource\Widgets\OrderStatsOverview;
use App\Models\Order;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ExportAction::make()
                ->label('تصدير Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->exporter(OrderExporter::class),
            Actions\CreateAction::make()->label('طلب مندوب (واتساب/تليفون)'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [OrderStatsOverview::class];
    }

    public function getTabs(): array
    {
        $counts = Order::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $tabs = [
            'all' => Tab::make('الكل')->badge($counts->sum() ?: null),
        ];

        foreach (OrderStatus::cases() as $s) {
            $tabs[$s->value] = Tab::make($s->label())
                ->icon($s->icon())
                ->badge($counts[$s->value] ?? null)
                ->badgeColor($s->color())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $s));
        }

        return $tabs;
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'new';
    }
}
