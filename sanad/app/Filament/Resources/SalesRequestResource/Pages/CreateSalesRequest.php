<?php

namespace App\Filament\Resources\SalesRequestResource\Pages;

use App\Filament\Resources\SalesRequestResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSalesRequest extends CreateRecord
{
    protected static string $resource = SalesRequestResource::class;

    protected static bool $canCreateAnother = false;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['source'] = 'manual';
        $data['assigned_to'] ??= auth()->id();

        return $data;
    }
}
