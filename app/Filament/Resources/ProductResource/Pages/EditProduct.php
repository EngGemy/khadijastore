<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Filament\Resources\ProductResource\Pages\Concerns\RegeneratesWeightVariants;
use App\Services\Smart\AdminCopyStudio;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    use RegeneratesWeightVariants;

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
            Actions\Action::make('smart_enhance')
                ->label('تحسين بالذكاء')
                ->icon('heroicon-o-sparkles')
                ->color('warning')
                ->modalHeading('تحسين المحتوى بالذكاء')
                ->modalDescription('يملأ الحقول في النموذج — راجع النتائج واحفظ إذا مناسبة.')
                ->form([
                    Forms\Components\CheckboxList::make('tools')->label('ماذا نولّد؟')->required()
                        ->options([
                            'meta' => 'عنوان ووصف البحث',
                            'faq' => 'أسئلة شائعة (نص مساعد)',
                            'copy' => 'إعادة صياغة الوصف والمقارنة',
                        ])
                        ->columns(1),
                ])
                ->action(function (array $data): void {
                    $studio = app(AdminCopyStudio::class);
                    $product = $this->record;
                    $state = $this->form->getState();
                    $tools = $data['tools'] ?? [];

                    if (in_array('meta', $tools, true)) {
                        $meta = $studio->metaSeo($product);
                        $state['meta_title'] = $meta['meta']['meta_title'] ?? $state['meta_title'] ?? null;
                        $state['meta_description'] = $meta['meta']['meta_description'] ?? $state['meta_description'] ?? null;
                    }
                    if (in_array('copy', $tools, true)) {
                        $copy = $studio->rewriteProductCopy($product);
                        $state['subtitle'] = $copy['copy']['subtitle'] ?? $state['subtitle'] ?? null;
                        $state['compare_blurb'] = $copy['copy']['compare_blurb'] ?? $state['compare_blurb'] ?? null;
                    }
                    $faqLines = '';
                    if (in_array('faq', $tools, true)) {
                        $faqs = $studio->faqGenerator($product);
                        $faqLines = collect($faqs['faqs'] ?? [])->map(fn ($row) => ($row['q'] ?? '').' — '.($row['a'] ?? ''))->implode("\n");
                    }

                    $this->form->fill($state);
                    Notification::make()
                        ->title('تم التوليد')
                        ->body($faqLines !== '' ? "راجع الحقول واحفظ.\n\nأسئلة مقترحة:\n".$faqLines : 'راجع الحقول ثم احفظ المنتج.')
                        ->success()
                        ->persistent($faqLines !== '')
                        ->send();
                }),
            Actions\Action::make('regen_weights')
                ->label('ولّد الأوزان من السعر')
                ->icon('heroicon-o-scale')
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('توليد الأوزان من سعر الجرام')
                ->modalDescription('هيتحدّث اختيارات الوزن (100 / 250 / 500 جرام + كيلو) حسب السعر الحالي. العروض هتفضل زي ما هي.')
                ->action(fn () => $this->regenerateWeightsFromPricing()),
            Actions\Action::make('view')->label('افتح في المتجر')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                ->url(fn () => route('product', $this->record), shouldOpenInNewTab: true),
            Actions\DeleteAction::make(),
        ];
    }
}
