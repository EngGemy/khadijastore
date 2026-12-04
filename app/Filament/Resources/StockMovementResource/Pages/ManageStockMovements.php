<?php

namespace App\Filament\Resources\StockMovementResource\Pages;

use App\Filament\Pages\InventoryHub;
use App\Filament\Resources\StockMovementResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageStockMovements extends ManageRecords
{
    protected static string $resource = StockMovementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('hub')
                ->label('مركز المخزون')
                ->icon('heroicon-o-cube-transparent')
                ->url(InventoryHub::getUrl()),
        ];
    }
}
