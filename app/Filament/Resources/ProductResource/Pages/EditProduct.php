<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return ProductResource::fillWeightPricing($data);
    }

    protected function afterSave(): void
    {
        if (ProductResource::ensureWeightVariants($this->record)) {
            $this->record->refresh();
            $this->fillForm();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('regen_weights')
                ->label('ولّد الأوزان من السعر')
                ->icon('heroicon-o-scale')
                ->color('gray')
                ->visible(fn () => (float) $this->record->price_per_gram > 0)
                ->requiresConfirmation()
                ->modalHeading('توليد الأوزان من سعر الجرام')
                ->modalDescription('هيتبدل اختيارات الوزن (100 / 250 / 500 جرام + كيلو) حسب السعر الحالي. العروض هتفضل زي ما هي.')
                ->action(function () {
                    ProductResource::ensureWeightVariants($this->record, force: true);
                    $this->record->refresh();
                    $this->fillForm();
                }),
            Actions\Action::make('view')->label('افتح في المتجر')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                ->url(fn () => route('product', $this->record), shouldOpenInNewTab: true),
            Actions\DeleteAction::make(),
        ];
    }
}
