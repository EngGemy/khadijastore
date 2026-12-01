<?php

namespace App\Filament\Resources\SalesRequestResource\Pages;

use App\Enums\SalesRequestStatus;
use App\Filament\Resources\SalesRequestResource;
use App\Models\SalesRequest;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListSalesRequests extends ListRecords
{
    protected static string $resource = SalesRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('متابعة جديدة')->icon('heroicon-o-plus'),
        ];
    }

    // Filament injects the query by the parameter name `$query`, so keep that name.
    public function getTabs(): array
    {
        return [
            'overdue' => Tab::make('متأخرة')->icon('heroicon-m-exclamation-triangle')
                ->badge(SalesRequest::overdue()->count() ?: null)->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->overdue()),
            'today' => Tab::make('النهارده')->icon('heroicon-m-calendar-days')
                ->badge(SalesRequest::dueToday()->count() ?: null)->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->dueToday()),
            'site' => Tab::make('من الموقع')->icon('heroicon-m-globe-alt')
                ->badge(SalesRequest::open()->where('source', 'site')->count() ?: null)->badgeColor('primary')
                ->modifyQueryUsing(fn (Builder $query) => $query->open()->where('source', 'site')),
            'done' => Tab::make('اتعملت')->icon('heroicon-m-check-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', SalesRequestStatus::Done)),
            'all' => Tab::make('الكل'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return match (true) {
            SalesRequest::overdue()->exists() => 'overdue',
            SalesRequest::dueToday()->exists() => 'today',
            default => 'all',
        };
    }
}
