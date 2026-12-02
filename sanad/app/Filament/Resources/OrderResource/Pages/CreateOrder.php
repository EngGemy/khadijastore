<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Services\CouponService;
use App\Services\Inventory;
use Filament\Resources\Pages\CreateRecord;
use InvalidArgumentException;

class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['source'] = 'manual';
        $data['discount_amount'] = (int) ($data['discount_amount'] ?? 0);

        if (filled($data['coupon_code'] ?? null)) {
            try {
                $items = $this->data['items'] ?? [];
                $subtotal = collect($items)->sum(fn ($i) => (int) ($i['price'] ?? 0) * (int) ($i['qty'] ?? 1));
                $resolved = app(CouponService::class)->resolve((string) $data['coupon_code'], $subtotal);
                $data['coupon_id'] = $resolved['coupon']->id;
                $data['coupon_code'] = $resolved['coupon']->code;
                $data['discount_amount'] = $resolved['discount'];
            } catch (InvalidArgumentException $e) {
                // Keep manual discount_amount if coupon fails; validation should catch it.
                unset($data['coupon_id'], $data['coupon_code']);
            }
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->recalc();
        app(Inventory::class)->deductForOrder($this->record);

        if ($this->record->coupon_id) {
            app(CouponService::class)->markUsed($this->record->coupon);
        }
    }
}
