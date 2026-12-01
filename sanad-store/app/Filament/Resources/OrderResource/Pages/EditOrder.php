<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string
    {
        return 'طلب '.$this->record->code;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('wa')->label('تأكيد واتساب')->icon('heroicon-o-chat-bubble-left-right')->color('success')
                ->url(fn () => $this->record->whatsapp_url, shouldOpenInNewTab: true),
            Actions\Action::make('call')->label('اتصال')->icon('heroicon-o-phone')->color('gray')->url(fn () => 'tel:'.$this->record->phone),
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $this->record->recalc();
    }
}
