<?php

namespace App\Filament\Resources\SalesRequestResource\Pages;

use App\Enums\SalesRequestStatus;
use App\Filament\Resources\SalesRequestResource;
use App\Models\SalesRequest;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditSalesRequest extends EditRecord
{
    protected static string $resource = SalesRequestResource::class;

    protected function getHeaderActions(): array
    {
        /** @var SalesRequest $record */
        $record = $this->record;

        return [
            Actions\Action::make('wa')->label('واتساب')->icon('heroicon-o-chat-bubble-left-right')->color('success')
                ->url($record->whatsapp_url, shouldOpenInNewTab: true),
            Actions\Action::make('call')->label('اتصال')->icon('heroicon-o-phone')->color('gray')
                ->url('tel:'.$record->phone),
            Actions\Action::make('done')->label('اتعملت')->icon('heroicon-o-check-circle')->color('success')
                ->visible($record->status === SalesRequestStatus::Open)
                ->action(function () {
                    $this->record->update(['status' => SalesRequestStatus::Done]);
                    $this->fillForm();
                    Notification::make()->title('تمت المتابعة')->success()->send();
                }),
            Actions\DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): ?string
    {
        return $this->getResource()::getUrl('index');
    }
}
