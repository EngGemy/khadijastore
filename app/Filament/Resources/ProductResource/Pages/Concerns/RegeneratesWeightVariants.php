<?php

namespace App\Filament\Resources\ProductResource\Pages\Concerns;

use App\Filament\Resources\ProductResource;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;

trait RegeneratesWeightVariants
{
    public function regenerateWeightsFromPricing(): void
    {
        $state = $this->form->getRawState();
        [$ppg, $discount, $cost] = ProductResource::pricingFromFormState($state);

        if ($ppg === null || $ppg <= 0) {
            Notification::make()
                ->title('حط سعر بيع الكيلو الأول')
                ->body('الأوزان بتتولد من سعر الجرام / الكيلو.')
                ->danger()
                ->send();

            return;
        }

        $record = $this->getRecord();

        if ($record && $record->exists) {
            $record->update([
                'price_per_gram' => $ppg,
                'discount_price_per_gram' => $discount,
                'cost_per_gram' => $cost,
            ]);

            ProductResource::ensureWeightVariants($record->fresh(), force: true);

            $this->record = $record->fresh();
            $this->fillForm();

            Notification::make()
                ->title('تم توليد الأوزان')
                ->body('100 / 250 / 500 جرام + كيلو — والعروض زي ما هي.')
                ->success()
                ->send();

            return;
        }

        $weights = collect(ProductResource::buildWeightVariantRows($ppg, $discount, $cost))
            ->mapWithKeys(fn (array $row) => [(string) Str::uuid() => $row]);

        $offers = collect($state['variants'] ?? [])
            ->filter(fn ($v) => ! empty($v['is_offer']));

        $this->form->fill([
            ...ProductResource::fillWeightPricing([
                ...$state,
                'price_per_gram' => $ppg,
                'discount_price_per_gram' => $discount,
                'cost_per_gram' => $cost,
            ]),
            'variants' => $weights->union($offers)->all(),
        ]);

        Notification::make()
            ->title('تم تجهيز الأوزان')
            ->body('احفظ المنتج عشان تثبت الاختيارات.')
            ->success()
            ->send();
    }
}
