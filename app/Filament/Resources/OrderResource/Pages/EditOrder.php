<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'طلب '.$this->record->code;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('invoice')
                ->label('الفاتورة')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->url(fn () => route('filament.admin.orders.invoice', $this->record), shouldOpenInNewTab: true),
            Actions\Action::make('wa_card')->label('واتساب + صورة')->icon('heroicon-o-photo')->color('success')
                ->modalHeading('رسالة واتساب للعميل')
                ->modalDescription('الرسالة بتتغيّر حسب حالة الطلب الحالية')
                ->modalContent(fn () => view('filament.orders.wa-card', ['order' => $this->record]))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('إغلاق'),
            Actions\Action::make('wa')->label('واتساب نص')->icon('heroicon-o-chat-bubble-left-right')->color('gray')
                ->url(fn () => $this->record->whatsapp_url, shouldOpenInNewTab: true),
            Actions\Action::make('call')->label('اتصال')->icon('heroicon-o-phone')->color('gray')->url(fn () => 'tel:'.$this->record->phone),
            Actions\DeleteAction::make(),
        ];
    }

    public function advanceStatus(): void
    {
        /** @var Order $order */
        $order = $this->getRecord();
        $next = $order->status->next();
        if (! $next) {
            Notification::make()->title('مفيش خطوة تالية')->warning()->send();

            return;
        }

        $order->update(['status' => $next]);
        $this->refreshFormData(['status']);
        $this->record->refresh();

        Notification::make()->title("الطلب {$order->code}: {$next->label()}")->success()->send();
    }

    protected function afterSave(): void
    {
        $this->record->recalc();
        $this->record->refresh();
    }
}
