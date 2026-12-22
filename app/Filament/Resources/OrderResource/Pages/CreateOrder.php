<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Concerns\HasGinsengOrderShortcuts;
use App\Filament\Resources\OrderResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreateOrder extends CreateRecord
{
    use HasGinsengOrderShortcuts;

    protected static string $resource = OrderResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['source'] = 'manual';
        $data['currency'] = 'EGP';

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->recalc();
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('احفظ الطلب');
    }

    protected function getCreateAnotherFormAction(): Action
    {
        return parent::getCreateAnotherFormAction()->label('احفظ واكتب طلب تاني');
    }
}
