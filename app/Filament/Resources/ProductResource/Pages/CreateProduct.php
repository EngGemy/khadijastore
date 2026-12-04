<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Filament\Resources\ProductResource\Pages\Concerns\RegeneratesWeightVariants;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    use RegeneratesWeightVariants;

    protected static string $resource = ProductResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->record]);
    }

    protected function afterCreate(): void
    {
        ProductResource::ensureWeightVariants($this->record);
    }
}
