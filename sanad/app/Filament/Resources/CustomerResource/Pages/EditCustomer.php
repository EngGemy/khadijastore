<?php

namespace App\Filament\Resources\CustomerResource\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\CustomerResource;
use App\Models\Order;
use App\Services\DeletionAuditor;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditCustomer extends EditRecord
{
    protected static string $resource = CustomerResource::class;

    public function getTitle(): string|Htmlable
    {
        return $this->record->name;
    }

    public function getHeading(): string|Htmlable
    {
        return $this->record->name;
    }

    public function getSubheading(): string|Htmlable|null
    {
        $spent = money($this->lifetimeValue());
        $orders = (int) $this->record->orders_count;

        return "{$orders} طلب · قيمة العميل {$spent}";
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('wa')
                ->label('واتساب')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->color('success')
                ->url(fn () => ($wa = $this->record->whatsappDigits()) ? 'https://wa.me/'.$wa : null, shouldOpenInNewTab: true)
                ->visible(fn () => (bool) $this->record->whatsappDigits()),
            Actions\Action::make('call')
                ->label('اتصال')
                ->icon('heroicon-o-phone')
                ->url(fn () => ($local = phone_display_local($this->record->phone, $this->record->country_code ?: 'EG'))
                    ? 'tel:'.$local
                    : 'tel:'.$this->record->phone),
            Actions\DeleteAction::make()
                ->label('حذف العميل')
                ->visible(fn () => auth()->user()?->isAdmin() ?? false)
                ->modalHeading('حذف العميل')
                ->modalDescription('الحذف بيتسجل في تقرير الحذف. العميل بيختفي من القائمة.')
                ->form([
                    Forms\Components\Textarea::make('deletion_reason')
                        ->label('سبب الحذف')
                        ->required()
                        ->minLength(5)
                        ->rows(3),
                ])
                ->before(function (array $data) {
                    DeletionAuditor::setReason($data['deletion_reason'] ?? null);
                }),
        ];
    }

    private function lifetimeValue(): int
    {
        $phone = $this->record->phone;

        return (int) Order::query()
            ->where(fn ($q) => $q->where('customer_id', $this->record->id)->orWhere('phone', $phone))
            ->whereIn('status', OrderStatus::counted())
            ->sum('total');
    }
}
