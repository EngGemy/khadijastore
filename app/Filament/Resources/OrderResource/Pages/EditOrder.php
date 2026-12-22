<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Enums\OrderStatus;
use App\Filament\Concerns\HasGinsengOrderShortcuts;
use App\Filament\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\DeletionAuditor;
use App\Services\GeminiUsageCoach;
use App\Services\UsagePlanGenerator;
use App\Support\CustomerIntakeQuestions;
use App\Support\OfferIngredientsParser;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Throwable;

class EditOrder extends EditRecord
{
    use HasGinsengOrderShortcuts;

    protected static string $resource = OrderResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'طلب '.$this->record->code;
    }

    protected function getHeaderActions(): array
    {
        $this->record->loadMissing(['items', 'usagePlans']);

        return [
            OrderResource::collectionPageAction()
                ->after(function () {
                    $this->record->refresh();
                    $this->refreshFormData([
                        'collected_amount',
                        'collected_at',
                        'collection_proof',
                        'collection_note',
                    ]);
                    Notification::make()
                        ->title($this->record->isCollected()
                            ? "تم التحصيل · {$this->record->code}"
                            : "لم يتم التحصيل · {$this->record->code}")
                        ->success()
                        ->send();
                }),

            Actions\Action::make('invoice')
                ->label('الفاتورة')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->url(fn () => route('filament.admin.orders.invoice', $this->record), shouldOpenInNewTab: true),

            Actions\Action::make('shipping_slip')
                ->label('نص الشحن')
                ->icon('heroicon-o-clipboard-document')
                ->color('gray')
                ->modalHeading(fn () => 'نص شركة الشحن · '.$this->record->code)
                ->modalContent(fn () => view('filament.orders.shipping-slip', [
                    'order' => $this->record->loadMissing('governorate'),
                    'compact' => true,
                ]))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('إغلاق'),

            Actions\Action::make('usage_schedule')
                ->label('خطة الاعشاب')
                ->icon('heroicon-o-sparkles')
                ->color('primary')
                ->modalHeading('استبيان سريع - جرعات وخلطات')
                ->modalDescription('اسال العميل الاسئلة، والـ AI يطلع جرعات وخلطات ويحفظ الخطة على الطلب.')
                ->modalSubmitActionLabel('حلل واحفظ الخطة')
                ->fillForm(function (): array {
                    $this->record->loadMissing('items');

                    return [
                        'start' => now()->toDateString(),
                        'use_ai' => true,
                        'goals' => ['sexual_power'],
                        'erection' => 'prefer_not',
                        'activity' => 'weekly',
                        'medications' => ['none'],
                        'competitor' => 'none',
                        'taste' => 'honey',
                        'focus_item_id' => $this->record->items->first()?->id
                            ? (string) $this->record->items->first()->id
                            : null,
                    ];
                })
                ->form([
                    Forms\Components\Section::make('1) الهدف')->compact()->schema([
                        Forms\Components\CheckboxList::make('goals')
                            ->label('عاوز ايه من الاعشاب؟ (ممكن اكتر من اختيار)')
                            ->options(CustomerIntakeQuestions::goals())
                            ->columns(2)
                            ->required(),
                        Forms\Components\Grid::make(3)->schema([
                            Forms\Components\Select::make('erection')
                                ->label('الانتصاب')
                                ->options(CustomerIntakeQuestions::erectionLevels())
                                ->native(),
                            Forms\Components\Select::make('activity')
                                ->label('النشاط الجنسي')
                                ->options(CustomerIntakeQuestions::activityLevels())
                                ->native(),
                            Forms\Components\Select::make('age_range')
                                ->label('العمر')
                                ->options(CustomerIntakeQuestions::ageRanges())
                                ->native(),
                        ]),
                    ]),

                    Forms\Components\Section::make('2) امان - ادوية')->compact()->schema([
                        Forms\Components\CheckboxList::make('medications')
                            ->label('بياخد ادوية او عنده ايه؟')
                            ->options(CustomerIntakeQuestions::medications())
                            ->columns(3)
                            ->required(),
                        Forms\Components\TextInput::make('medication_notes')
                            ->label('تفاصيل الادوية (لو قال)')
                            ->placeholder('مثال: سياليس حسب الحاجة - دواء ضغط صباحي'),
                    ]),

                    Forms\Components\Section::make('3) اسلوب حياة + منافسين')->compact()->schema([
                        Forms\Components\Grid::make(3)->schema([
                            Forms\Components\Select::make('sleep')
                                ->label('النوم')
                                ->options(CustomerIntakeQuestions::sleepQuality())
                                ->native(),
                            Forms\Components\Select::make('smoking')
                                ->label('التدخين')
                                ->options(CustomerIntakeQuestions::smoking())
                                ->native(),
                            Forms\Components\Select::make('taste')
                                ->label('تفضيل التحضير')
                                ->options(CustomerIntakeQuestions::tastePreference())
                                ->native(),
                        ]),
                        Forms\Components\Select::make('competitor')
                            ->label('جرب عند محل تاني؟')
                            ->options(CustomerIntakeQuestions::competitorExperience())
                            ->native(),
                        Forms\Components\TextInput::make('competitor_notes')
                            ->label('ايه اللي جربه؟ والنتيجة؟')
                            ->placeholder('مثال: جينسنج من عطارة تانية اسبوعين ومفيش فرق'),
                        Forms\Components\Textarea::make('notes')
                            ->label('ملاحظات داخلية من المكالمة')
                            ->rows(2),
                        Forms\Components\Textarea::make('customer_notes')
                            ->label('ملاحظات تظهر للعميل على الخطة / PDF')
                            ->rows(3)
                            ->placeholder('مثال: ابدا من اول مساء بعد الاستلام - لو حسيت بثقل قلل الجرعة وكلمنا'),
                    ]),

                    Forms\Components\Section::make('4) الطلب والجدول')->compact()->schema([
                        Forms\Components\Placeholder::make('items_preview')
                            ->label('اصناف الطلب (العروض بتتفك لمكونات)')
                            ->content(function (): string {
                                $this->record->loadMissing('items.variant');
                                $lines = [];
                                foreach ($this->record->items as $item) {
                                    $note = $item->variant?->note;
                                    $isOffer = (bool) $item->variant?->is_offer;
                                    $components = OfferIngredientsParser::parse($note);
                                    if (OfferIngredientsParser::looksLikeOfferBundle($note, $isOffer)) {
                                        $lines[] = 'عرض: '.trim($item->product_name.' / '.$item->variant_name, ' /');
                                        foreach ($components as $c) {
                                            $gift = $c['gift'] ? ' (هدية)' : '';
                                            $lines[] = '  - '.$c['grams'].'ج '.$c['name'].$gift;
                                        }
                                    } else {
                                        $lines[] = '- '.$item->product_name.' / '.$item->variant_name;
                                    }
                                }

                                if ($lines === []) {
                                    return 'مفيش اصناف';
                                }

                                return new HtmlString(nl2br(e(implode("\n", $lines))));
                            }),
                        Forms\Components\Select::make('focus_item_id')
                            ->label('العرض / المنتج الاساسي لايقاع التقويم')
                            ->options(function (): array {
                                return $this->record->items
                                    ->mapWithKeys(fn (OrderItem $i) => [
                                        (string) $i->id => $i->product_name.' / '.$i->variant_name,
                                    ])
                                    ->all();
                            })
                            ->native()
                            ->helperText('لو عرض: التحليل بياخد كل المكونات اللي جوه. الاختيار ده بس لترتيب التقويم.'),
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
                                    : 'مفيش مفتاح - هنستخدم قواعد سند الجاهزة.')
                                ->default(true)
                                ->inline(false),
                        ]),
                    ]),
                ])
                ->action(function (array $data) {
                    if ($this->record->items->isEmpty()) {
                        Notification::make()->title('مفيش اصناف في الطلب')->warning()->send();

                        return;
                    }

                    try {
                        $result = app(UsagePlanGenerator::class)->generateAndStore($this->record, $data);
                    } catch (Throwable $e) {
                        report($e);
                        Notification::make()
                            ->title('مقدرناش نولد الخطة')
                            ->body($e->getMessage() ?: 'حاول تاني.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $this->record->unsetRelation('usagePlans');

                    $source = $result['plan']['coach']['source'] ?? 'fallback';
                    Notification::make()
                        ->title('تم حفظ الخطة')
                        ->body(match ($source) {
                            'gemini' => 'Gemini حلل الإجابات والخطة محفوظة على الطلب.',
                            'manual' => 'اتبنيت بالقيم اليدوية واتحفظت.',
                            default => 'اتبنيت بقواعد سند واتحفظت على الطلب.',
                        })
                        ->success()
                        ->send();

                    $url = route('filament.admin.orders.usage-schedule', $this->record).'?token='.urlencode($result['token']);
                    $this->js('window.open('.json_encode($url).', "_blank")');
                }),

            Actions\Action::make('saved_usage_plans')
                ->label('الخطط المحفوظة')
                ->icon('heroicon-o-archive-box')
                ->color('gray')
                ->badge(fn () => $this->record->usagePlans()->count() ?: null)
                ->modalHeading('خطط الاعشاب المحفوظة')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('اغلاق')
                ->modalContent(fn () => view('filament.orders.saved-usage-plans', [
                    'order' => $this->record->load('usagePlans'),
                ])),

            Actions\Action::make('wa_card')->label('واتساب + صورة')->icon('heroicon-o-photo')->color('success')
                ->modalHeading('رسالة واتساب للعميل')
                ->modalDescription('الرسالة بتتغير حسب حالة الطلب الحالية')
                ->modalContent(fn () => view('filament.orders.wa-card', ['order' => $this->record]))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('اغلاق'),
            Actions\Action::make('wa')->label('واتساب نص')->icon('heroicon-o-chat-bubble-left-right')->color('gray')
                ->url(fn () => $this->record->whatsapp_url, shouldOpenInNewTab: true),
            Actions\Action::make('call')->label('اتصال')->icon('heroicon-o-phone')->color('gray')->url(fn () => 'tel:'.$this->record->phone),
            Actions\Action::make('cancel')
                ->label('إلغاء')
                ->icon('heroicon-o-x-circle')
                ->color('gray')
                ->visible(fn () => ! $this->record->status->isTerminal())
                ->requiresConfirmation()
                ->action(function () {
                    $this->record->update(['status' => OrderStatus::Cancelled]);
                    $this->refreshFormData(['status']);
                    Notification::make()->title('الطلب اتلغى')->success()->send();
                }),
            Actions\Action::make('return')
                ->label('مرتجع')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('danger')
                ->visible(fn () => in_array($this->record->status, [OrderStatus::Shipped, OrderStatus::Delivered], true))
                ->requiresConfirmation()
                ->action(function () {
                    $this->record->update(['status' => OrderStatus::Returned]);
                    $this->refreshFormData(['status']);
                    Notification::make()->title('اتسجّل مرتجع')->success()->send();
                }),
            Actions\DeleteAction::make()
                ->label('حذف الطلب')
                ->visible(fn () => auth()->user()?->isAdmin() ?? false)
                ->modalHeading('حذف الطلب '.$this->record->code)
                ->modalDescription('الحذف بيتسجل في تقرير الحذف باسم الأدمن والسبب. الطلب بيختفي من القائمة العادية.')
                ->form([
                    Forms\Components\Textarea::make('deletion_reason')
                        ->label('سبب الحذف')
                        ->required()
                        ->minLength(5)
                        ->rows(3)
                        ->placeholder('مثال: طلب مكرر / تجربة / طلب غلط'),
                ])
                ->before(function (array $data) {
                    DeletionAuditor::setReason($data['deletion_reason'] ?? null);
                })
                ->successNotificationTitle('تم حذف الطلب وتسجيله في تقرير الحذف'),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $proof = $data['collection_proof'] ?? null;
        if (is_array($proof)) {
            $data['collection_proof'] = collect($proof)->filter()->first();
        }

        $amount = (int) ($data['collected_amount'] ?? 0);
        $data['collected_amount'] = max(0, $amount);

        if ($amount > 0) {
            $data['collected_at'] = $data['collected_at'] ?? now();
        } else {
            $data['collected_amount'] = 0;
            $data['collected_at'] = null;
        }

        return $data;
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
        $this->refreshFormData([
            'subtotal',
            'discount',
            'discount_type',
            'discount_value',
            'shipping_fee',
            'total',
            'collected_amount',
            'collected_at',
            'collection_proof',
            'collection_note',
        ]);
    }
}
