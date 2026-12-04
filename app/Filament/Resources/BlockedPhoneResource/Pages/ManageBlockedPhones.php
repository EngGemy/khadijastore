<?php

namespace App\Filament\Resources\BlockedPhoneResource\Pages;

use App\Filament\Resources\BlockedPhoneResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageBlockedPhones extends ManageRecords
{
    protected static string $resource = BlockedPhoneResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('حظر رقم')
                ->mutateFormDataUsing(function (array $data) {
                    $data['user_id'] = auth()->id();

                    return $data;
                }),
        ];
    }
}
