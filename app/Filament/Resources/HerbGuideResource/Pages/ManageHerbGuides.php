<?php

namespace App\Filament\Resources\HerbGuideResource\Pages;

use App\Filament\Resources\HerbGuideResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageHerbGuides extends ManageRecords
{
    protected static string $resource = HerbGuideResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
