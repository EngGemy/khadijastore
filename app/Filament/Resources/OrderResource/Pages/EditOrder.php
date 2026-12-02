<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\GeminiUsageCoach;
use App\Services\UsagePlanGenerator;
use App\Support\CustomerIntakeQuestions;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Throwable;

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
            Actions\Action::make('usage_schedule')
                ->label('خطة الأعشاب')
                ->icon('heroicon-o-sparkles')
                ->color('primary')
                ->modalHeading('استبيان سريع → جرعات وخلطات')
                ->modalDescription('اسأل العميل الأسئلة دي، والـ AI هيحلّل ويطلع جرعات وخلطات من أصناف الطلب + جدول للطباعة/PDF.')
                ->modalSubmitActionLabel('حلّل وطلع الخطة')
                ->fillForm(fn (): array => [
                    'start' => now()->toDateString(),
                    'use_ai' => true,
                    'goals' => ['sexual_power'],
                    'erection' => 'prefer_not',
                    'activity' => 'weekly',
                    'medications' => ['none'],
                    'competitor' => 'none',
                    'taste' => 'honey',
                    'focus_item_id' => $this->record->items->first()?->id,
                ])
                ->form([
                    Forms\Components\Section::make('١) الهدف')->compact()->schema([
                        Forms\Components\CheckboxList::make('goals')
                            ->label('عاوز إيه من الأعشاب؟ (ممكن أكتر من اختيار)')
                            ->options(CustomerIntakeQuestions::goals())
                            ->columns(2)
                            ->required(),
                        Forms\Components\Grid::make(3)->schema([
                            Forms\Components\Select::make('erection')
                                ->label('الانتصاب')
                                ->options(CustomerIntakeQuestions::erectionLevels())
                                ->native(false),
                            Forms\Components\Select::make('activity')
                                ->label('النشاط الجنسي')
                                ->options(CustomerIntakeQuestions::activityLevels())
                                ->native(false),
                            Forms\Components\Select::make('age_range')
                                ->label('العمر')
                                ->options(CustomerIntakeQuestions::ageRanges())
                                ->native(false),
                        ]),
                    ]),

                    Forms\Components\Section::make('٢) أمان · أدوية')->compact()->schema([
                        Forms\Components\CheckboxList::make('medications')
                            ->label('بياخد أدوية أو عنده إيه؟')
                            ->options(CustomerIntakeQuestions::medications())
                            ->columns(3)
                            ->required(),
                        Forms\Components\TextInput::make('medication_notes')
                            ->label('تفاصيل الأدوية (لو قال)')
                            ->placeholder('مثال: سياليس حسب الحاجة · دواء ضغط صباحي'),
                    ]),

                    Forms\Components\Section::make('٣) أسلوب حياة + منافسين')->compact()->schema([
                        Forms\Components\Grid::make(3)->schema([
                            Forms\Components\Select::make('sleep')
                                ->label('النوم')
                                ->options(CustomerIntakeQuestions::sleepQuality())
                                ->native(false),
                            Forms\Components\Select::make('smoking')
                                ->label('التدخين')
                                ->options(CustomerIntakeQuestions::smoking())
                                ->native(false),
                            Forms\Components\Select::make('taste')
                                ->label('تفضيل التحضير')
                                ->options(CustomerIntakeQuestions::tastePreference())
                                ->native(false),
                        ]),
                        Forms\Components\Select::make('competitor')
                            ->label('جرّب عند محل تاني؟')
                            ->options(CustomerIntakeQuestions::competitorExperience())
                            ->native(false),
                        Forms\Components\TextInput::make('competitor_notes')
                            ->label('إيه اللي جرّبه؟ والنتيجة؟')
                            ->placeholder('مثال: جينسنج من عطارة تانية أسبوعين ومفيش فرق'),
                        Forms\Components\Textarea::make('notes')
                            ->label('ملاحظات داخلية من المكالمة')
                            ->rows(2),
                        Forms\Components\Textarea::make('customer_notes')
                            ->label('ملاحظات تظهر للعميل على الخطة / PDF')
                            ->rows(3)
                            ->placeholder('مثال: ابدأ من أول مساء بعد الاستلام · لو حسيت بثقل قلّل الجرعة وكلمنا'),
                    ]),

                    Forms\Components\Section::make('٤) الطلب والجدول')->compact()->schema([
                        Forms\Components\Placeholder::make('items_preview')
                            ->label('أصناف الطلب (الـ AI هيشتغل عليها كلها)')
                            ->content(fn () => $this->record->items->map(
                                fn (OrderItem $i) => '• '.$i->product_name.' — '.$i->variant_name
                            )->implode("\n") ?: 'مفيش أصناف'),
                        Forms\Components\Select::make('focus_item_id')
                            ->label('المنتج الأساسي لجدول الأيام')
                            ->options(fn () => $this->record->items->mapWithKeys(
                                fn (OrderItem $i) => [$i->id => $i->product_name.' — '.$i->variant_name]
                            )->all())
                            ->native(false)
                            ->helperText('الباقي يظهر في الجرعات والخلطات. ده بس لإيقاع التقويم.'),
                        Forms\Components\Grid::make(2)->schema([
                            Forms\Components\DatePicker::make('start')
                                ->label('تاريخ البداية')
                                ->required()
                                ->native(false)
                                ->displayFormat('Y/m/d'),
                            Forms\Components\Toggle::make('use_ai')
                                ->label('تحليل Gemini (جرعات + خلطات)')
                                ->helperText(fn () => app(GeminiUsageCoach::class)->enabled()
                                    ? 'المفتاح شغال.'
                                    : 'مفيش مفتاح — هنستخدم قواعد سند الجاهزة.')
                                ->default(true)
                                ->inline(false),
                        ]),
                    ]),
                ])
                ->action(function (array $data) {
                    if ($this->record->items->isEmpty()) {
                        Notification::make()->title('مفيش أصناف في الطلب')->warning()->send();

                        return;
                    }

                    try {
                        $result = app(UsagePlanGenerator::class)->generateAndStore($this->record, $data);
                    } catch (Throwable $e) {
                        report($e);
                        Notification::make()
                            ->title('مقدرناش نولّد الخطة')
                            ->body($e->getMessage() ?: 'حاول تاني.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $source = $result['plan']['coach']['source'] ?? 'fallback';
                    Notification::make()
                        ->title('الخطة جاهزة للطباعة / PDF')
                        ->body(match ($source) {
                            'gemini' => 'Gemini حلّل الإجابات وطلع جرعات وخلطات.',
                            'manual' => 'اتبنيت بالقيم اليدوية.',
                            default => 'اتبنيت بقواعد سند (fallback).',
                        })
                        ->success()
                        ->send();

                    $url = route('filament.admin.orders.usage-schedule', $this->record).'?token='.urlencode($result['token']);
                    $this->js('window.open('.json_encode($url).', "_blank")');
                }),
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
