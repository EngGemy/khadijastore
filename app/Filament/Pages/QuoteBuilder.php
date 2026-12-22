<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Models\Setting;
use App\Models\Variant;
use App\Support\ArabicMoney;
use App\Support\GinsengQuickPicks;
use App\Support\QuoteDoseDefaults;
use App\Support\QuoteDosePlanner;
use App\Support\QuoteStudy;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Pages\Page;
use Filament\Support\Enums\MaxWidth;

class QuoteBuilder extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-document-currency-dollar';

    protected static ?string $navigationGroup = 'المبيعات';

    protected static ?string $navigationLabel = 'عرض سعر';

    protected static ?string $title = 'عرض السعر';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.quote-builder';

    protected ?string $maxContentWidth = MaxWidth::Full->value;

    public ?array $data = [];

    public string $quoteCode = '';

    public function mount(): void
    {
        $this->quoteCode = 'QS-'.now()->format('ymd-Hi');

        $this->form->fill([
            'customer_name' => null,
            'customer_phone' => null,
            'valid_days' => 3,
            'shipping_fee' => null,
            'discount_type' => 'percent',
            'discount_value' => null,
            'include_doses' => true,
            'is_diabetic' => false,
            'customer_note' => null,
            'items' => [],
        ]);
    }

    public function getSubheading(): ?string
    {
        return 'جهّز عرض سعر للعميل مع جدول الجرعات، واختيار مريض السكر لو محتاج، ودراسة داخلية قبل الإرسال.';
    }

    public function addQuoteQuick(string $key, int $qty = 100): void
    {
        $item = GinsengQuickPicks::quoteItem($key, $qty);
        if (! $item) {
            return;
        }

        $items = array_values($this->data['items'] ?? []);
        $items[] = $item;
        $this->data['items'] = $items;
        $this->form->fill($this->data);
    }

    /** "g:12" = product sold by weight, "v:5" = a packaged variant/offer. */
    private static function parseItem(?string $key): array
    {
        [$type, $id] = array_pad(explode(':', (string) $key, 2), 2, null);

        return [$type, (int) $id];
    }

    private static function isGram(?string $key): bool
    {
        return self::parseItem($key)[0] === 'g';
    }

    private static function fmt(float $n, int $max = 3): string
    {
        return rtrim(rtrim(number_format($n, $max, '.', ','), '0'), '.');
    }

    public function form(Form $form): Form
    {
        return $form->statePath('data')->schema([
            Forms\Components\Section::make('بيانات العرض')
                ->description('البيانات دي بتظهر للعميل على الكارت ونص الواتساب.')
                ->icon('heroicon-o-user')
                ->columns(3)
                ->schema([
                    Forms\Components\TextInput::make('customer_name')->label('اسم العميل')->live(debounce: 400),
                    Forms\Components\TextInput::make('customer_phone')->label('موبايل العميل')->tel()->live(debounce: 400),
                    Forms\Components\TextInput::make('valid_days')->label('صلاحية العرض')->numeric()->minValue(1)->maxValue(30)->default(3)->suffix('يوم')->live(debounce: 400),
                    Forms\Components\Select::make('discount_type')->label('نوع الخصم الإضافي')->live()
                        ->options(['percent' => 'نسبة %', 'fixed' => 'مبلغ ثابت (ج)'])->default('percent')->selectablePlaceholder(false),
                    Forms\Components\TextInput::make('discount_value')->label('خصم إضافي على الإجمالي')->numeric()->minValue(0)->live(debounce: 400)
                        ->suffix(fn (Get $get) => $get('discount_type') === 'fixed' ? 'ج' : '%')
                        ->maxValue(fn (Get $get) => $get('discount_type') === 'fixed' ? null : 100),
                    Forms\Components\TextInput::make('shipping_fee')->label('الشحن (اختياري)')->numeric()->minValue(0)->live(debounce: 400)->suffix('ج')
                        ->helperText('سيبه فاضي لو الشحن هيتفق عليه بعدين'),
                    Forms\Components\Textarea::make('customer_note')->label('ملاحظة للعميل')->rows(2)->live(debounce: 400)->columnSpanFull()
                        ->placeholder('مثال: التسليم خلال 48 ساعة داخل القاهرة'),
                ]),

            Forms\Components\Section::make('الجرعات وحالة العميل')
                ->description('جدول الجرعات جزء من عرض السعر. خيار السكر اختياري ومش بيغيّر الجرعة لوحده.')
                ->icon('heroicon-o-clipboard-document-list')
                ->columns(2)
                ->schema([
                    Forms\Components\Toggle::make('include_doses')->label('ضم جدول الجرعات داخل عرض السعر')->default(true)->live()
                        ->helperText('الجرعة والميعاد وأيام التغطية بيظهروا تحت الأصناف على كارت العميل.'),
                    Forms\Components\Toggle::make('is_diabetic')->label('العميل مريض سكر؟')->default(false)->live()
                        ->helperText('اختياري. لو اتقفل، مفيش أي ذكر للسكر على العرض.'),
                ]),

            Forms\Components\Section::make('الأصناف')
                ->icon('heroicon-o-shopping-bag')
                ->schema([
                    Forms\Components\Repeater::make('items')->label('الأصناف')
                        ->live(debounce: 300)
                        ->addActionLabel('أضف صنف')
                        ->reorderableWithDragAndDrop()
                        ->defaultItems(0)
                        ->columns(4)
                        ->schema([
                            Forms\Components\Select::make('item')->label('المنتج')->required()->searchable()->columnSpan(2)
                                ->options(function () {
                                    $byWeight = Product::whereNotNull('price_per_gram')->orderBy('name')->get()
                                        ->mapWithKeys(fn (Product $p) => ['g:'.$p->id => $p->name.' ('.self::fmt($p->discount_price_per_gram ?: $p->price_per_gram).' ج للجرام)'])
                                        ->all();
                                    $packs = Variant::with('product')->get()
                                        ->mapWithKeys(fn (Variant $v) => ['v:'.$v->id => $v->product->name.' — '.$v->name.($v->price ? ' ('.$v->price.' ج)' : ' (بدون سعر)')])
                                        ->all();

                                    return array_filter(['بالجرام' => $byWeight, 'عبوات وعروض' => $packs]);
                                })
                                ->live()
                                ->afterStateUpdated(function (Set $set, ?string $state) {
                                    [$type, $id] = self::parseItem($state);
                                    $product = null;
                                    if ($type === 'g') {
                                        $product = Product::find($id);
                                        $set('unit_price', $product ? ($product->discount_price_per_gram ?: $product->price_per_gram) : null);
                                        $set('qty', 100);
                                    } else {
                                        $variant = Variant::with('product')->find($id);
                                        $product = $variant?->product;
                                        $set('unit_price', $variant?->price);
                                        $set('qty', 1);
                                    }
                                    if ($product) {
                                        $defaults = QuoteDoseDefaults::forProduct($product);
                                        $set('dose_grams', $defaults['dose_grams']);
                                        $set('take_days', $defaults['take_days']);
                                        $set('rest_days', $defaults['rest_days']);
                                        $set('dose_timing', $defaults['dose_timing']);
                                    }
                                }),
                            Forms\Components\TextInput::make('unit_price')->numeric()->minValue(0)->suffix('ج')->live(debounce: 300)
                                ->label(fn (Get $get) => self::isGram($get('item')) ? 'سعر الجرام' : 'سعر الوحدة')
                                ->helperText('يتملى تلقائي، تقدر تغيره لسعر مخصوص'),
                            Forms\Components\TextInput::make('qty')->numeric()->default(1)->minValue(1)->required()->live(debounce: 300)
                                ->label(fn (Get $get) => self::isGram($get('item')) ? 'الكمية بالجرام' : 'الكمية')
                                ->suffix(fn (Get $get) => self::isGram($get('item')) ? 'جرام' : null),
                            Forms\Components\TextInput::make('dose_grams')->label('الجرعة اليومية')->numeric()->minValue(0)->step(0.1)->suffix('جرام')->live(debounce: 300)
                                ->helperText('بتتملى من المنتج، وتقدر تعدّلها للعرض ده'),
                            Forms\Components\TextInput::make('take_days')->label('أيام الاستخدام')->numeric()->minValue(1)->maxValue(30)->live(debounce: 300),
                            Forms\Components\TextInput::make('rest_days')->label('أيام الراحة')->numeric()->minValue(0)->maxValue(30)->live(debounce: 300),
                            Forms\Components\Select::make('dose_timing')->label('ميعاد الجرعة')->live()
                                ->options([
                                    'مساءً' => 'مساءً',
                                    'صباحًا' => 'صباحًا',
                                    'صباحًا ومساءً' => 'صباحًا ومساءً',
                                    'قبل الأكل' => 'قبل الأكل',
                                    'بعد الأكل' => 'بعد الأكل',
                                ])
                                ->searchable(),
                        ]),
                ]),
        ]);
    }

    /**
     * Single source for the quote: used by the internal table, the customer card, and the WhatsApp text.
     * Cost and profit are computed here but only the internal table shows them.
     */
    public function quote(): array
    {
        $items = array_values($this->data['items'] ?? []);
        $parsed = collect($items)->map(fn ($i) => self::parseItem($i['item'] ?? null));
        $products = Product::whereIn('id', $parsed->where(0, 'g')->pluck(1)->all())->get()->keyBy('id');
        $variants = Variant::with('product')->whereIn('id', $parsed->where(0, 'v')->pluck(1)->all())->get()->keyBy('id');

        $includeDoses = (bool) ($this->data['include_doses'] ?? true);
        $diabetic = (bool) ($this->data['is_diabetic'] ?? false);

        $rows = [];
        $doseMap = [];

        foreach ($items as $item) {
            [$type, $id] = self::parseItem($item['item'] ?? null);
            $qty = max(1, (int) ($item['qty'] ?? 1));
            $hasUnit = ($item['unit_price'] ?? '') !== '' && $item['unit_price'] !== null;
            $product = null;
            $grams = null;

            if ($type === 'g' && ($p = $products->get($id))) {
                $unit = $hasUnit ? (float) $item['unit_price'] : (float) ($p->discount_price_per_gram ?: $p->price_per_gram);
                $old = $p->price_per_gram && $p->price_per_gram > $unit ? (float) $p->price_per_gram : null;
                $name = $p->name;
                $variant = 'بالجرام';
                $lineCost = $p->cost_per_gram !== null ? (int) round($p->cost_per_gram * $qty) : null;
                $qtyLabel = number_format($qty).' جرام'.($qty >= 1000 ? ' ('.self::fmt($qty / 1000).' كيلو)' : '');
                $unitLabel = self::fmt($unit).' ج للجرام';
                $product = $p;
                $grams = (float) $qty;
            } elseif ($type === 'v' && ($v = $variants->get($id))) {
                $unit = $hasUnit ? (float) $item['unit_price'] : (float) ($v->price ?? 0);
                $old = $v->old_price && $v->old_price > $unit ? (float) $v->old_price : null;
                $name = $v->product->name;
                $variant = $v->name;
                $lineCost = $v->cost !== null ? (int) $v->cost * $qty : null;
                $qtyLabel = (string) $qty;
                $unitLabel = self::fmt($unit, 2).' ج';
                $product = $v->product;
                $grams = QuoteDosePlanner::gramsFromVariant($v->name, $qty);
            } else {
                continue;
            }

            $rows[] = [
                'name' => $name,
                'variant' => $variant,
                'is_gram' => $type === 'g',
                'qty' => $qty,
                'qty_label' => $qtyLabel,
                'unit' => $unit,
                'unit_label' => $unitLabel,
                'unit_old_label' => $old !== null ? self::fmt($old, 2).($type === 'g' ? ' ج للجرام' : ' ج') : null,
                'saved' => $old !== null ? (int) round(($old - $unit) * $qty) : 0,
                'line' => (int) round($unit * $qty),
                'line_cost' => $lineCost,
                'has_cost' => $lineCost !== null,
                'no_price' => $unit <= 0,
                'product_id' => $product?->id,
                'grams' => $grams,
            ];

            if ($includeDoses && $product) {
                $key = (int) $product->id;
                if (! isset($doseMap[$key])) {
                    $doseMap[$key] = [
                        'product' => $product,
                        'grams' => 0.0,
                        'known' => false,
                        'override' => [
                            'dose_grams' => $item['dose_grams'] ?? null,
                            'take_days' => $item['take_days'] ?? null,
                            'rest_days' => $item['rest_days'] ?? null,
                            'dose_timing' => $item['dose_timing'] ?? null,
                        ],
                    ];
                }
                if ($grams !== null) {
                    $doseMap[$key]['grams'] += $grams;
                    $doseMap[$key]['known'] = true;
                }
            }
        }

        $doses = [];
        if ($includeDoses) {
            foreach ($doseMap as $entry) {
                $grams = $entry['known'] ? (float) $entry['grams'] : null;
                $doses[] = QuoteDosePlanner::row($entry['product'], $grams, $diabetic, $entry['override'] ?? []);
            }
        }

        $subtotal = array_sum(array_column($rows, 'line'));
        $dv = (float) ($this->data['discount_value'] ?? 0);
        $fixed = ($this->data['discount_type'] ?? 'percent') === 'fixed';
        $discount = $fixed
            ? (int) min(max($dv, 0), $subtotal)
            : (int) round($subtotal * min(max($dv, 0), 100) / 100);
        $afterDiscount = $subtotal - $discount;
        $shippingRaw = $this->data['shipping_fee'] ?? null;
        $shipping = ($shippingRaw === null || $shippingRaw === '') ? null : max(0, (int) $shippingRaw);
        $total = $afterDiscount + (int) ($shipping ?? 0);

        $allHaveCost = $rows !== [] && collect($rows)->every(fn ($r) => $r['has_cost']);
        $totalCost = $allHaveCost ? array_sum(array_column($rows, 'line_cost')) : null;
        $profit = $allHaveCost ? $afterDiscount - $totalCost : null;

        $validDays = max(1, min(30, (int) ($this->data['valid_days'] ?? 3)));
        $validUntil = now()->addDays($validDays);

        $quote = [
            'rows' => $rows,
            'doses' => $doses,
            'include_doses' => $includeDoses,
            'is_diabetic' => $diabetic,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'discount_label' => $fixed ? 'خصم إضافي' : 'خصم إضافي '.self::fmt($dv, 2).'%',
            'after_discount' => $afterDiscount,
            'shipping' => $shipping,
            'total' => $total,
            'total_words' => ArabicMoney::pounds($total),
            'saved' => array_sum(array_column($rows, 'saved')) + $discount,
            'total_cost' => $totalCost,
            'profit' => $profit,
            'margin' => ($profit !== null && $afterDiscount > 0) ? round($profit / $afterDiscount * 100, 1) : null,
            'missing_cost' => collect($rows)->where('has_cost', false)->count(),
            'missing_price' => collect($rows)->where('no_price', true)->count(),
            'customer' => trim((string) ($this->data['customer_name'] ?? '')),
            'customer_phone' => trim((string) ($this->data['customer_phone'] ?? '')),
            'customer_note' => trim((string) ($this->data['customer_note'] ?? '')),
            'store' => Setting::get('store_name', 'سند'),
            'phone' => Setting::get('phone', ''),
            'date' => now()->format('Y/m/d'),
            'code' => $this->quoteCode ?: ('QS-'.now()->format('ymd-Hi')),
            'valid_days' => $validDays,
            'valid_until' => $validUntil->format('Y/m/d'),
            'item_count' => count($rows),
        ];

        $quote['study'] = QuoteStudy::analyze($quote);

        return $quote;
    }

    /** Customer-facing text for WhatsApp. Never includes cost or profit. */
    public function whatsappText(): string
    {
        $q = $this->quote();
        if ($q['rows'] === []) {
            return '';
        }

        $lines = ["*عرض سعر - {$q['store']}*"];
        $lines[] = "رقم العرض: {$q['code']}";
        if ($q['customer'] !== '') {
            $lines[] = "للأستاذ/ة {$q['customer']}";
        }
        if ($q['customer_phone'] !== '') {
            $lines[] = "موبايل: {$q['customer_phone']}";
        }
        $lines[] = "التاريخ: {$q['date']} · صالح حتى {$q['valid_until']}";
        $lines[] = '';
        foreach ($q['rows'] as $r) {
            $label = $r['is_gram'] ? $r['name'] : $r['name'].' - '.$r['variant'];
            $price = $r['no_price'] ? 'بسعر يتفق عليه' : number_format($r['line']).' ج';
            $lines[] = "• {$label} × {$r['qty_label']} = {$price}";
        }

        if ($q['include_doses'] && $q['doses'] !== []) {
            $lines[] = '';
            $lines[] = '*جدول الجرعات*';
            foreach ($q['doses'] as $d) {
                $lines[] = "• {$d['name']}: {$d['dose_label']} · {$d['timing']} · {$d['coverage_label']}";
            }
        }

        if ($q['is_diabetic']) {
            $lines[] = '';
            $lines[] = 'تنبيه: العميل مسجّل مريض سكر. راجع الطبيب قبل الاستخدام وراقب السكر. الجرعات عامة ومش بديل عن العلاج.';
        }

        $lines[] = '';
        $lines[] = 'الإجمالي قبل الخصم: '.number_format($q['subtotal']).' ج';
        if ($q['discount'] > 0) {
            $lines[] = $q['discount_label'].': -'.number_format($q['discount']).' ج';
        }
        if ($q['shipping'] !== null) {
            $lines[] = 'الشحن: '.($q['shipping'] > 0 ? number_format($q['shipping']).' ج' : 'مجاني');
        }
        $lines[] = '*الإجمالي: '.number_format($q['total']).' ج*';
        $lines[] = $q['total_words'];
        if ($q['saved'] > 0) {
            $lines[] = 'وفّرت: '.number_format($q['saved']).' ج';
        }
        if ($q['customer_note'] !== '') {
            $lines[] = '';
            $lines[] = 'ملاحظة: '.$q['customer_note'];
        }
        if ($q['phone'] !== '') {
            $lines[] = '';
            $lines[] = "للطلب: {$q['phone']}";
        }

        return implode("\n", $lines);
    }
}
