<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Models\Setting;
use App\Models\Variant;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Pages\Page;

class QuoteBuilder extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-document-currency-dollar';

    protected static ?string $navigationGroup = 'المبيعات';

    protected static ?string $navigationLabel = 'عرض السعر';

    protected static ?string $title = 'عرض السعر';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.quote-builder';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'customer_name' => null,
            'discount_type' => 'percent',
            'discount_value' => null,
            'items' => [],
        ]);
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
            Forms\Components\Grid::make(3)->schema([
                Forms\Components\TextInput::make('customer_name')->label('اسم العميل (اختياري)')->live(debounce: 400),
                Forms\Components\Select::make('discount_type')->label('نوع الخصم الإضافي')->live()
                    ->options(['percent' => 'نسبة %', 'fixed' => 'مبلغ ثابت (ج)'])->default('percent')->selectablePlaceholder(false),
                Forms\Components\TextInput::make('discount_value')->label('خصم إضافي على الإجمالي')->numeric()->minValue(0)->live(debounce: 400)
                    ->suffix(fn (Get $get) => $get('discount_type') === 'fixed' ? 'ج' : '%')
                    ->maxValue(fn (Get $get) => $get('discount_type') === 'fixed' ? null : 100),
            ]),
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
                            if ($type === 'g') {
                                $p = Product::find($id);
                                $set('unit_price', $p ? ($p->discount_price_per_gram ?: $p->price_per_gram) : null);
                                $set('qty', 100);
                            } else {
                                $set('unit_price', Variant::find($id)?->price);
                                $set('qty', 1);
                            }
                        }),
                    Forms\Components\TextInput::make('unit_price')->numeric()->minValue(0)->suffix('ج')->live(debounce: 300)
                        ->label(fn (Get $get) => self::isGram($get('item')) ? 'سعر الجرام' : 'سعر الوحدة')
                        ->helperText('يتملى تلقائي، تقدر تغيره لسعر مخصوص'),
                    Forms\Components\TextInput::make('qty')->numeric()->default(1)->minValue(1)->required()->live(debounce: 300)
                        ->label(fn (Get $get) => self::isGram($get('item')) ? 'الكمية بالجرام' : 'الكمية')
                        ->suffix(fn (Get $get) => self::isGram($get('item')) ? 'جرام' : null),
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

        $rows = [];
        foreach ($items as $item) {
            [$type, $id] = self::parseItem($item['item'] ?? null);
            $qty = max(1, (int) ($item['qty'] ?? 1));
            $hasUnit = ($item['unit_price'] ?? '') !== '' && $item['unit_price'] !== null;

            if ($type === 'g' && ($p = $products->get($id))) {
                $unit = $hasUnit ? (float) $item['unit_price'] : (float) ($p->discount_price_per_gram ?: $p->price_per_gram);
                $old = $p->price_per_gram && $p->price_per_gram > $unit ? (float) $p->price_per_gram : null;
                $name = $p->name;
                $variant = 'بالجرام';
                $lineCost = $p->cost_per_gram !== null ? (int) round($p->cost_per_gram * $qty) : null;
                $qtyLabel = number_format($qty).' جرام'.($qty >= 1000 ? ' ('.self::fmt($qty / 1000).' كيلو)' : '');
                $unitLabel = self::fmt($unit).' ج للجرام';
            } elseif ($type === 'v' && ($v = $variants->get($id))) {
                $unit = $hasUnit ? (float) $item['unit_price'] : (float) ($v->price ?? 0);
                $old = $v->old_price && $v->old_price > $unit ? (float) $v->old_price : null;
                $name = $v->product->name;
                $variant = $v->name;
                $lineCost = $v->cost !== null ? (int) $v->cost * $qty : null;
                $qtyLabel = (string) $qty;
                $unitLabel = self::fmt($unit, 2).' ج';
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
            ];
        }

        $subtotal = array_sum(array_column($rows, 'line'));
        $dv = (float) ($this->data['discount_value'] ?? 0);
        $fixed = ($this->data['discount_type'] ?? 'percent') === 'fixed';
        $discount = $fixed
            ? (int) min(max($dv, 0), $subtotal)
            : (int) round($subtotal * min(max($dv, 0), 100) / 100);
        $total = $subtotal - $discount;

        $allHaveCost = $rows !== [] && collect($rows)->every(fn ($r) => $r['has_cost']);
        $totalCost = $allHaveCost ? array_sum(array_column($rows, 'line_cost')) : null;
        $profit = $allHaveCost ? $total - $totalCost : null;

        return [
            'rows' => $rows,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'discount_label' => $fixed ? 'خصم إضافي' : 'خصم إضافي '.self::fmt($dv, 2).'%',
            'total' => $total,
            'saved' => array_sum(array_column($rows, 'saved')) + $discount,
            'total_cost' => $totalCost,
            'profit' => $profit,
            'margin' => ($profit !== null && $total > 0) ? round($profit / $total * 100, 1) : null,
            'missing_cost' => collect($rows)->where('has_cost', false)->count(),
            'missing_price' => collect($rows)->where('no_price', true)->count(),
            'customer' => trim((string) ($this->data['customer_name'] ?? '')),
            'store' => Setting::get('store_name', 'سند'),
            'phone' => Setting::get('phone', ''),
            'date' => now()->format('Y/m/d'),
        ];
    }

    /** Customer-facing text for WhatsApp. Never includes cost or profit. */
    public function whatsappText(): string
    {
        $q = $this->quote();
        if ($q['rows'] === []) {
            return '';
        }

        $lines = ["*عرض سعر - {$q['store']}*"];
        if ($q['customer'] !== '') {
            $lines[] = "للأستاذ/ة {$q['customer']}";
        }
        $lines[] = '';
        foreach ($q['rows'] as $r) {
            $label = $r['is_gram'] ? $r['name'] : $r['name'].' - '.$r['variant'];
            $price = $r['no_price'] ? 'بسعر يتفق عليه' : number_format($r['line']).' ج';
            $lines[] = "• {$label} × {$r['qty_label']} = {$price}";
        }
        $lines[] = '';
        $lines[] = 'الإجمالي قبل الخصم: '.number_format($q['subtotal']).' ج';
        if ($q['discount'] > 0) {
            $lines[] = $q['discount_label'].': -'.number_format($q['discount']).' ج';
        }
        $lines[] = '*الإجمالي: '.number_format($q['total']).' ج*';
        if ($q['saved'] > 0) {
            $lines[] = 'وفّرت: '.number_format($q['saved']).' ج';
        }
        if ($q['phone'] !== '') {
            $lines[] = '';
            $lines[] = "للطلب: {$q['phone']}";
        }

        return implode("\n", $lines);
    }
}
