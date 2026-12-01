<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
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
        return [Actions\CreateAction::make()->label('طلب يدوي (من واتساب/تليفون)')];
    }

    public function getTabs(): array
    {
        $counts = Order::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $tabs = ['all' => Tab::make('الكل')->badge(array_sum($counts->all()) ?: null)];
        foreach (OrderStatus::cases() as $s) {
            $tabs[$s->value] = Tab::make($s->getLabel())->icon($s->getIcon())
                ->badge($counts[$s->value] ?? null)->badgeColor($s->getColor())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $s));
        }

        return $tabs;
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return Order::where('status', OrderStatus::New)->exists() ? 'new' : 'all';
    }
}
