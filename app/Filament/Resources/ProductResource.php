<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationGroup = 'الكتالوج';

    protected static ?string $modelLabel = 'منتج';

    protected static ?string $pluralModelLabel = 'المنتجات';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    /** Standard storefront packs generated from per-gram pricing (same as catalog seeder). */
    public const WEIGHT_PACKS_GRAMS = [100, 250, 500];

    /** Convert a per-kilo or per-gram entry into a per-gram value (4 decimals), or null when empty. */
    public static function toPerGram(mixed $value, ?string $unit): ?float
    {
        if (! is_numeric($value)) {
            return null;
        }

        return round((float) $value / ($unit === 'gram' ? 1 : 1000), 4);
    }

    /** Fill the per-kilo helper inputs from the stored per-gram values when editing. */
    public static function fillWeightPricing(array $data): array
    {
        $data['cost_unit'] = 'kg';
        foreach (['cost_per_gram' => 'cost_entry', 'price_per_gram' => 'price_per_kilo', 'discount_price_per_gram' => 'discount_price_per_kilo'] as $gram => $kilo) {
            $data[$kilo] = isset($data[$gram]) ? round((float) $data[$gram] * 1000, 2) : null;
        }

        return $data;
    }

    /**
     * Build 100 / 250 / 500 جرام + 1 كيلو (جملة) rows from per-gram pricing.
     *
     * @return list<array<string, mixed>>
     */
    public static function buildWeightVariantRows(?float $pricePerGram, ?float $discountPerGram = null, ?float $costPerGram = null): array
    {
        if ($pricePerGram === null || $pricePerGram <= 0) {
            return [];
        }

        $sale = ($discountPerGram !== null && $discountPerGram > 0) ? $discountPerGram : $pricePerGram;
        $hasDiscount = $discountPerGram !== null && $discountPerGram > 0 && $discountPerGram < $pricePerGram;
        $rows = [];

        foreach (self::WEIGHT_PACKS_GRAMS as $i => $grams) {
            $rows[] = [
                'name' => $grams.' جرام',
                'price' => (int) round($sale * $grams),
                'old_price' => $hasDiscount ? (int) round($pricePerGram * $grams) : null,
                'cost' => $costPerGram !== null ? round($costPerGram * $grams, 2) : null,
                'is_offer' => false,
                'is_active' => true,
                'free_shipping' => false,
                'sort' => $i,
            ];
        }

        $rows[] = [
            'name' => '1 كيلو (جملة)',
            'price' => (int) round($sale * 1000),
            'old_price' => $hasDiscount ? (int) round($pricePerGram * 1000) : null,
            'cost' => $costPerGram !== null ? round($costPerGram * 1000, 2) : null,
            'is_offer' => false,
            'is_active' => true,
            'free_shipping' => false,
            'sort' => count(self::WEIGHT_PACKS_GRAMS),
        ];

        return $rows;
    }

    /** True when a variant name is one of the auto-generated weight packs. */
    public static function isStandardWeightName(?string $name): bool
    {
        $name = trim((string) $name);
        if ($name === '') {
            return true;
        }
        if (preg_match('/^(\d+)\s*جرام$/u', $name, $m) && in_array((int) $m[1], self::WEIGHT_PACKS_GRAMS, true)) {
            return true;
        }

        return (bool) preg_match('/^\d+\s*كيلو/u', $name);
    }

    /**
     * Merge auto weights into the form repeater, keeping offer rows.
     * Skips when the user already typed custom non-offer names (e.g. بالوحدة).
     */
    public static function maybeSyncWeightVariants(Set $set, Get $get, bool $force = false): void
    {
        $ppg = is_numeric($get('price_per_gram'))
            ? (float) $get('price_per_gram')
            : self::toPerGram($get('price_per_kilo'), 'kg');

        if ($ppg === null || $ppg <= 0) {
            return;
        }

        $discount = is_numeric($get('discount_price_per_gram'))
            ? (float) $get('discount_price_per_gram')
            : self::toPerGram($get('discount_price_per_kilo'), 'kg');

        $cost = is_numeric($get('cost_per_gram')) ? (float) $get('cost_per_gram') : null;

        $variants = collect($get('variants') ?? []);
        $offers = $variants->filter(fn ($v) => ! empty($v['is_offer']));
        $nonOffers = $variants->reject(fn ($v) => ! empty($v['is_offer']));

        if (! $force) {
            $hasCustom = $nonOffers->contains(
                fn ($v) => filled($v['name'] ?? null) && ! self::isStandardWeightName($v['name'] ?? null)
            );
            if ($hasCustom) {
                return;
            }
        }

        $weights = collect(self::buildWeightVariantRows($ppg, $discount, $cost))
            ->mapWithKeys(fn (array $row) => [(string) Str::uuid() => $row]);

        $set('variants', $weights->union($offers)->all());
    }

    /**
     * Resolve per-gram pricing from raw form state (includes dehydrated kilo helpers).
     *
     * @param  array<string, mixed>  $state
     * @return array{0: ?float, 1: ?float, 2: ?float}
     */
    public static function pricingFromFormState(array $state): array
    {
        $ppg = is_numeric($state['price_per_gram'] ?? null)
            ? (float) $state['price_per_gram']
            : self::toPerGram($state['price_per_kilo'] ?? null, 'kg');

        $discount = is_numeric($state['discount_price_per_gram'] ?? null)
            ? (float) $state['discount_price_per_gram']
            : self::toPerGram($state['discount_price_per_kilo'] ?? null, 'kg');

        $cost = is_numeric($state['cost_per_gram'] ?? null)
            ? (float) $state['cost_per_gram']
            : self::toPerGram($state['cost_entry'] ?? null, $state['cost_unit'] ?? 'kg');

        return [$ppg, $discount, $cost];
    }

    /** Persist weight packs after create/save. Upserts by name — never deletes (safe with order history). */
    public static function ensureWeightVariants(Product $product, bool $force = false): bool
    {
        if (! $product->price_per_gram || $product->price_per_gram <= 0) {
            return false;
        }

        $nonOffers = $product->variants()->where('is_offer', false)->get();

        if (! $force) {
            $hasCustom = $nonOffers->contains(
                fn ($v) => filled($v->name) && ! self::isStandardWeightName($v->name)
            );
            $hasPricedWeights = $nonOffers->contains(
                fn ($v) => self::isStandardWeightName($v->name) && $v->price !== null && $v->name !== ''
            );
            if ($hasCustom || $hasPricedWeights) {
                return false;
            }
        }

        $written = false;

        foreach (self::buildWeightVariantRows(
            (float) $product->price_per_gram,
            $product->discount_price_per_gram ? (float) $product->discount_price_per_gram : null,
            $product->cost_per_gram ? (float) $product->cost_per_gram : null,
        ) as $row) {
            $existing = $product->variants()
                ->where('is_offer', false)
                ->where('name', $row['name'])
                ->first();

            if ($existing) {
                $existing->update([
                    'price' => $row['price'],
                    'old_price' => $row['old_price'],
                    'cost' => $row['cost'],
                    'is_active' => true,
                    'sort' => $row['sort'],
                ]);
            } else {
                $product->variants()->create($row);
            }

            $written = true;
        }

        if ($force) {
            $product->variants()
                ->where('is_offer', false)
                ->where(function ($q) {
                    $q->whereNull('name')->orWhere('name', '');
                })
                ->delete();
        }

        return $written;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Tabs::make()->columnSpanFull()->persistTabInQueryString()->tabs([
                Forms\Components\Tabs\Tab::make('البيانات')->icon('heroicon-o-document-text')->schema([
                    Forms\Components\Grid::make(3)->schema([
                        Forms\Components\TextInput::make('name')->label('اسم المنتج')->required()->maxLength(120)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set, Get $get, ?string $state) => $get('slug') ? null : $set('slug', Str::slug($state) ?: Str::random(8))),
                        Forms\Components\TextInput::make('slug')->label('الرابط')->required()->unique(ignoreRecord: true)->prefix('/p/')
                            ->helperText('بالإنجليزي من غير مسافات، مثلًا red-ginseng'),
                        Forms\Components\Select::make('category_id')->label('القسم')->relationship('category', 'name')->searchable()->preload()
                            ->createOptionForm([Forms\Components\TextInput::make('name')->label('الاسم')->required(), Forms\Components\TextInput::make('slug')->required()]),
                    ]),
                    Forms\Components\Grid::make(3)->schema([
                        Forms\Components\TextInput::make('subtitle')->label('سطر تحت الاسم')->placeholder('جذور كاملة · 200 جرام')->columnSpan(2),
                        Forms\Components\TextInput::make('badge')->label('شارة')->placeholder('الأكثر مبيعًا / جديد')->datalist(['الأكثر مبيعًا', 'جديد', 'كمية محدودة']),
                    ]),
                    Forms\Components\Textarea::make('description')->label('وصف قصير')->rows(3),
                    Forms\Components\TagsInput::make('benefits')->label('الفوايد (اكتب فايدة واضغط Enter)')
                        ->suggestions(\App\Support\ProductBenefits::adminSuggestions())
                        ->helperText('يفضّل 20–30 فايدة للمنتجات القوية (خصوصًا القدرة والحيوية). اختَر من الاقتراحات أو اكتب جديد. بلاش وعود علاجية صريحة.')
                        ->reorderable()
                        ->splitKeys(['Tab']),
                    Forms\Components\Textarea::make('how_to_use')->label('ملخص الاستخدام (قديم / مختصر)')->rows(2)
                        ->helperText('اختياري. الأفضل تعتمد على «طرق الاستخدام» المتعددة تحت.'),
                    Forms\Components\Repeater::make('usage_methods')
                        ->label('طرق الاستخدام')
                        ->helperText('ضيف أكتر من طريقة (ماء دافئ، عسل، منقوع…). الذكاء الاصطناعي هيختار أو يصيغ منها حسب هدف العميل.')
                        ->defaultItems(0)
                        ->reorderable()
                        ->collapsible()
                        ->itemLabel(fn (array $state) => $state['title'] ?? 'طريقة جديدة')
                        ->addActionLabel('أضف طريقة استخدام')
                        ->schema([
                            Forms\Components\TextInput::make('title')->label('اسم الطريقة')->required()->maxLength(80)
                                ->placeholder('مع ماء دافئ مساءً'),
                            Forms\Components\Textarea::make('body')->label('الشرح')->required()->rows(2)
                                ->placeholder('حرّك معلقتين صغيرين في كوباية ماء دافئ…'),
                        ]),
                    Forms\Components\Section::make('جدول المتابعة (افتراضي)')
                        ->description('القيم دي بتتملى أوتوماتيك لما تعمل جدول متابعة من الطلب. تقدر تعدّلها لكل عميل.')
                        ->icon('heroicon-o-calendar-days')
                        ->collapsed()
                        ->schema([
                            Forms\Components\Grid::make(4)->schema([
                                Forms\Components\TextInput::make('dose_grams')->label('الجرعة اليومية')
                                    ->numeric()->minValue(0.1)->step(0.1)->suffix('جرام')
                                    ->helperText('مثال: 2 جرام في اليوم'),
                                Forms\Components\TextInput::make('take_days')->label('أيام الاستخدام')
                                    ->numeric()->minValue(1)->maxValue(30)->suffix('يوم')
                                    ->helperText('مثال: 5 أيام متتالية'),
                                Forms\Components\TextInput::make('rest_days')->label('أيام الراحة')
                                    ->numeric()->minValue(0)->maxValue(30)->suffix('يوم')->default(0)
                                    ->helperText('مثال: يومين راحة بعد الدورة'),
                                Forms\Components\Select::make('dose_timing')->label('ميعاد الجرعة')
                                    ->options([
                                        'مساءً' => 'مساءً',
                                        'صباحًا' => 'صباحًا',
                                        'صباحًا ومساءً' => 'صباحًا ومساءً',
                                        'قبل الأكل' => 'قبل الأكل',
                                        'بعد الأكل' => 'بعد الأكل',
                                    ])
                                    ->searchable()
                                    ->placeholder('مساءً'),
                            ]),
                        ]),
                    Forms\Components\Grid::make(3)->schema([
                        Forms\Components\Toggle::make('is_active')->label('ظاهر في المتجر')->default(true),
                        Forms\Components\Toggle::make('is_featured')->label('منتج الأسبوع في الرئيسية'),
                        Forms\Components\TextInput::make('sort')->label('الترتيب')->numeric()->default(0),
                    ]),
                ]),

                Forms\Components\Tabs\Tab::make('الصور والفيديو')->icon('heroicon-o-photo')->schema([
                    Forms\Components\Repeater::make('images')->label('الصور (اسحب لترتيبها، الأولى هي الغلاف)')
                        ->relationship()->orderColumn('sort')->reorderableWithDragAndDrop()->grid(3)->defaultItems(0)
                        ->addActionLabel('أضف صورة')
                        ->schema([
                            Forms\Components\FileUpload::make('path')->label('')->image()->imageEditor()->imageEditorAspectRatios(['1:1', '4:5'])
                                ->directory('products')->maxSize(4096)->required(),
                            Forms\Components\TextInput::make('alt')->label('وصف الصورة')->placeholder('جذور جينسنج في إيد'),
                        ]),
                    Forms\Components\Grid::make(2)->schema([
                        Forms\Components\FileUpload::make('video')->label('فيديو المنتج (MP4 طولي)')->directory('videos')
                            ->acceptedFileTypes(['video/mp4', 'video/quicktime'])->maxSize(51200)
                            ->helperText('يفضل 9:16 وأقل من 20 ميجا علشان يفتح بسرعة على الموبايل.'),
                        Forms\Components\FileUpload::make('video_poster')->label('صورة غلاف الفيديو')->image()->directory('videos'),
                    ]),
                ]),

                Forms\Components\Tabs\Tab::make('العروض والأسعار')->icon('heroicon-o-tag')->schema([
                    Forms\Components\Section::make('التسعير بالوزن (داخلي)')
                        ->description('اكتب سعر البيع بالكيلو → سعر الجرام بيتحسب لوحده، والأوزان (100 / 250 / 500 جرام + كيلو) بتتضاف أوتوماتيك في الاختيارات تحت. العروض اليدوية مش بتتلغي.')
                        ->icon('heroicon-o-scale')->collapsible()->compact()
                        ->schema([
                            Forms\Components\Grid::make(3)->schema([
                                Forms\Components\ToggleButtons::make('cost_unit')->label('التكلفة محسوبة بـ')->inline()->grouped()
                                    ->options(['kg' => 'الكيلو', 'gram' => 'الجرام'])->default('kg')->dehydrated(false)->live()
                                    ->afterStateUpdated(function (Set $set, Get $get) {
                                        $set('cost_per_gram', self::toPerGram($get('cost_entry'), $get('cost_unit')));
                                        self::maybeSyncWeightVariants($set, $get);
                                    }),
                                Forms\Components\TextInput::make('cost_entry')
                                    ->label(fn (Get $get) => $get('cost_unit') === 'gram' ? 'التكلفة للجرام' : 'التكلفة للكيلو')
                                    ->numeric()->minValue(0)->step('any')->suffix('ج')->dehydrated(false)->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, Get $get) {
                                        $set('cost_per_gram', self::toPerGram($get('cost_entry'), $get('cost_unit')));
                                        self::maybeSyncWeightVariants($set, $get);
                                    }),
                                Forms\Components\TextInput::make('cost_per_gram')->label('التكلفة للجرام (تلقائي)')
                                    ->numeric()->readOnly()->suffix('ج')->placeholder('—'),
                            ]),
                            Forms\Components\Grid::make(3)->schema([
                                Forms\Components\TextInput::make('price_per_kilo')->label('سعر بيع الكيلو')
                                    ->numeric()->minValue(0)->step('any')->suffix('ج')->dehydrated(false)->live(onBlur: true)
                                    ->helperText('بعد ما تكتبه، الأوزان بتتولد تحت لوحدها')
                                    ->afterStateUpdated(function (Set $set, Get $get) {
                                        $set('price_per_gram', self::toPerGram($get('price_per_kilo'), 'kg'));
                                        self::maybeSyncWeightVariants($set, $get);
                                    }),
                                Forms\Components\TextInput::make('discount_price_per_kilo')->label('سعر الكيلو بعد الخصم (اختياري)')
                                    ->numeric()->minValue(0)->step('any')->suffix('ج')->dehydrated(false)->live(onBlur: true)
                                    ->lt('price_per_kilo')
                                    ->afterStateUpdated(function (Set $set, Get $get) {
                                        $set('discount_price_per_gram', self::toPerGram($get('discount_price_per_kilo'), 'kg'));
                                        self::maybeSyncWeightVariants($set, $get);
                                    }),
                                Forms\Components\Placeholder::make('profit_hint')->label('هامش الربح للكيلو')
                                    ->content(function (Get $get) {
                                        $cost = self::toPerGram($get('cost_entry'), $get('cost_unit'));
                                        $price = $get('discount_price_per_kilo') ?: $get('price_per_kilo');
                                        if ($cost === null || ! is_numeric($price)) {
                                            return '—';
                                        }
                                        $profit = (float) $price - $cost * 1000;

                                        return number_format($profit, 2).' ج'.($price > 0 ? ' ('.round($profit / $price * 100).'%)' : '');
                                    }),
                            ]),
                            Forms\Components\Grid::make(3)->schema([
                                Forms\Components\TextInput::make('price_per_gram')->label('سعر بيع الجرام (تلقائي)')
                                    ->numeric()->readOnly()->suffix('ج')->placeholder('—'),
                                Forms\Components\TextInput::make('discount_price_per_gram')->label('سعر الجرام بعد الخصم (تلقائي)')
                                    ->numeric()->readOnly()->suffix('ج')->placeholder('—'),
                                Forms\Components\Actions::make([
                                    Forms\Components\Actions\Action::make('regen_weights')
                                        ->label('ولّد الأوزان من السعر')
                                        ->icon('heroicon-o-scale')
                                        ->color('primary')
                                        ->action(function ($livewire) {
                                            if (method_exists($livewire, 'regenerateWeightsFromPricing')) {
                                                $livewire->regenerateWeightsFromPricing();
                                            }
                                        }),
                                ])->verticallyAlignEnd(),
                            ]),
                        ]),

                    Forms\Components\Repeater::make('variants')->label('كل اختيار هنا العميل يقدر يشتريه: حجم، باقة، أو عرض')
                        ->relationship()->orderColumn('sort')->reorderableWithDragAndDrop()->collapsible()->cloneable()
                        ->itemLabel(fn (array $state) => ($state['name'] ?? 'اختيار').(isset($state['price']) && $state['price'] ? ' · '.$state['price'].' ج' : ' · بدون سعر'))
                        ->addActionLabel('أضف حجم أو عرض')->defaultItems(0)->minItems(0)
                        ->helperText('لو حطيت سعر الكيلو فوق، الأوزان بتتملّا لوحدها. العروض بتتضاف يدوي بزر «أضف حجم أو عرض».')
                        ->schema([
                            Forms\Components\Grid::make(6)->schema([
                                Forms\Components\TextInput::make('name')->label('الاسم')->required()->placeholder('200 جرام / عرض القوة')->columnSpan(2),
                                Forms\Components\TextInput::make('price')->label('السعر')->numeric()->suffix('ج')->minValue(1)
                                    ->helperText('فاضي = «اسأل عن السعر» على واتساب'),
                                Forms\Components\TextInput::make('old_price')->label('السعر قبل الخصم')->numeric()->suffix('ج')
                                    ->gt('price')->helperText('اكتبه بس لو ده سعر حقيقي اتباع بيه قبل كده'),
                                Forms\Components\TextInput::make('cost')->label('التكلفة (داخلي)')->numeric()->suffix('ج')->minValue(0)
                                    ->helperText('للتاجر بس، مش بيظهر للعميل'),
                                Forms\Components\TextInput::make('stock')->label('المخزون')
                                    ->numeric()->minValue(0)
                                    ->helperText('فاضي = مش متابع'),
                            ]),
                            Forms\Components\TextInput::make('note')->label('تفاصيل')->placeholder('200 جرام جنسنج + 50 جرام تونكات علي'),
                            Forms\Components\Grid::make(4)->schema([
                                Forms\Components\Toggle::make('is_offer')->label('يظهر في العروض')->live(),
                                Forms\Components\Toggle::make('free_shipping')->label('شحن مجاني'),
                                Forms\Components\Toggle::make('is_active')->label('متاح')->default(true),
                                Forms\Components\DateTimePicker::make('offer_ends_at')->label('العرض ينتهي')->native(false)->visible(fn (Get $get) => $get('is_offer')),
                            ]),
                            Forms\Components\FileUpload::make('offer_image')->label('صورة العرض (اختياري)')->image()->directory('offers')->visible(fn (Get $get) => $get('is_offer')),
                        ]),
                ]),

                Forms\Components\Tabs\Tab::make('مقارنة وبيع')->icon('heroicon-o-scale')->schema([
                    Forms\Components\Section::make('درجات التأثير (للمقارنة والاختبار)')
                        ->description('من 0 لـ 10 — بتظهر في صفحة المقارنة واختبار «إيه المناسب ليك؟». بلاش وعود علاجية.')
                        ->schema([
                            Forms\Components\Grid::make(3)->schema([
                                Forms\Components\TextInput::make('effect_energy')->label('طاقة')->numeric()->minValue(0)->maxValue(10),
                                Forms\Components\TextInput::make('effect_vitality')->label('حيوية')->numeric()->minValue(0)->maxValue(10),
                                Forms\Components\TextInput::make('effect_focus')->label('تركيز')->numeric()->minValue(0)->maxValue(10),
                                Forms\Components\TextInput::make('effect_immunity')->label('مناعة')->numeric()->minValue(0)->maxValue(10),
                                Forms\Components\TextInput::make('effect_libido')->label('قدرة')->numeric()->minValue(0)->maxValue(10),
                                Forms\Components\TextInput::make('effect_calm')->label('هدوء وتأمل')->numeric()->minValue(0)->maxValue(10),
                            ]),
                        ]),
                    Forms\Components\Grid::make(3)->schema([
                        Forms\Components\TextInput::make('origin_country')->label('المنشأ')->placeholder('كوريا / ماليزيا / بيرو'),
                        Forms\Components\TextInput::make('purity_note')->label('ملاحظة جودة')->placeholder('جذور كاملة · بدون إضافات'),
                        Forms\Components\Select::make('form_type')->label('الشكل')
                            ->options(collect(\App\Support\HerbEffects::formTypes())->mapWithKeys(fn ($v) => [$v => $v]))
                            ->searchable(),
                    ]),
                    Forms\Components\TagsInput::make('best_for')->label('أفضل لـ')
                        ->suggestions(\App\Support\HerbEffects::bestForSuggestions())
                        ->helperText('وسوم بيع سريعة تظهر في صفحة المنتج والمقارنة'),
                    Forms\Components\Select::make('pairs_with')->label('يكمل مع (تجميع ذكي)')
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->helperText('أول منتجين هنا بيتضافوا أوتوماتيك مع الطلب السريع والسلة بخصم العرض التكميلي.')
                        ->options(fn (?Product $record) => Product::query()
                            ->when($record, fn ($q) => $q->whereKeyNot($record->id))
                            ->orderBy('name')
                            ->pluck('name', 'id')),
                    Forms\Components\Textarea::make('compare_blurb')->label('جملة مقارنة قصيرة')->rows(2)
                        ->placeholder('أقوى في الطاقة اليومية من التونكات، وأهدى من الشاي المنبّه'),
                    Forms\Components\Grid::make(2)->schema([
                        Forms\Components\Toggle::make('show_dose_calculator')->label('حاسبة الجرعة في صفحة المنتج')->default(true),
                        Forms\Components\TextInput::make('urgency_label')->label('شارة إلحاح')->placeholder('كمية محدودة هالأسبوع'),
                    ]),
                ]),

                Forms\Components\Tabs\Tab::make('SEO')->icon('heroicon-o-magnifying-glass')->schema([
                    Forms\Components\TextInput::make('meta_title')->label('عنوان جوجل')->maxLength(70),
                    Forms\Components\Textarea::make('meta_description')->label('وصف جوجل')->maxLength(160)->rows(2),
                ]),

                Forms\Components\Tabs\Tab::make('داخلي')->icon('heroicon-o-lock-closed')->schema([
                    Forms\Components\Textarea::make('internal_notes')
                        ->label('ملاحظات داخلية (للأدمن بس)')
                        ->rows(5)
                        ->helperText('مش بتظهر في الموقع — للمورد، الجودة، تنبيهات الفريق…')
                        ->columnSpanFull(),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->striped()
            ->paginated([25, 50, 100])
            ->recordUrl(fn (Product $record): string => static::getUrl('edit', ['record' => $record]))
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('المنتج')
                    ->html()
                    ->formatStateUsing(function (string $state, Product $record): string {
                        $src = e($record->cover);
                        $name = e(Str::limit($state, 48));
                        $sub = filled($record->subtitle)
                            ? '<div class="fi-product-sub">'.e(Str::limit($record->subtitle, 42)).'</div>'
                            : '';

                        return <<<HTML
                            <div class="fi-product-cell">
                                <img src="{$src}" alt="" class="fi-product-thumb" loading="lazy" />
                                <div class="fi-product-meta">
                                    <div class="fi-product-title">{$name}</div>
                                    {$sub}
                                </div>
                            </div>
                        HTML;
                    })
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('category.name')
                    ->label('القسم')
                    ->badge()
                    ->color('gray')
                    ->sortable()
                    ->grow(false)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('variants_min_price')
                    ->label('يبدأ من')
                    ->min('variants', 'price')
                    ->suffix(' ج')
                    ->placeholder('—')
                    ->sortable()
                    ->alignEnd()
                    ->grow(false)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('variants_count')
                    ->label('اختيارات')
                    ->counts('variants')
                    ->alignCenter()
                    ->grow(false)
                    ->toggleable(),
                Tables\Columns\IconColumn::make('video')
                    ->label('فيديو')
                    ->boolean()
                    ->state(fn (Product $r) => (bool) $r->video)
                    ->alignCenter()
                    ->grow(false)
                    ->toggleable(),
                Tables\Columns\ToggleColumn::make('is_featured')
                    ->label('الأسبوع')
                    ->onColor('warning')
                    ->grow(false)
                    ->toggleable(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('ظاهر')
                    ->onColor('success')
                    ->grow(false)
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')->label('القسم')->relationship('category', 'name')->searchable()->preload(),
                Tables\Filters\TernaryFilter::make('is_active')->label('ظاهر في المتجر')->trueLabel('ظاهر فقط')->falseLabel('مخفي فقط')->placeholder('الكل'),
                Tables\Filters\TernaryFilter::make('is_featured')->label('منتج الأسبوع')->trueLabel('نعم')->falseLabel('لا')->placeholder('الكل'),
                Tables\Filters\TernaryFilter::make('has_video')->label('فيه فيديو')
                    ->queries(
                        true: fn (\Illuminate\Database\Eloquent\Builder $q) => $q->whereNotNull('video')->where('video', '!=', ''),
                        false: fn (\Illuminate\Database\Eloquent\Builder $q) => $q->where(fn ($q) => $q->whereNull('video')->orWhere('video', '')),
                    ),
                Tables\Filters\Filter::make('has_offer')->label('فيه عروض')
                    ->query(fn (\Illuminate\Database\Eloquent\Builder $query) => $query->whereHas('variants', fn ($v) => $v->where('is_offer', true))),
                Tables\Filters\Filter::make('no_price')->label('منتجات من غير سعر')
                    ->query(fn (\Illuminate\Database\Eloquent\Builder $query) => $query->whereDoesntHave('variants', fn ($v) => $v->whereNotNull('price'))),
            ], layout: Tables\Enums\FiltersLayout::Dropdown)
            ->filtersFormColumns(2)
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('تعديل')
                    ->iconButton()
                    ->tooltip('تعديل'),
                Tables\Actions\Action::make('view')
                    ->label('المتجر')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->iconButton()
                    ->tooltip('افتح في المتجر')
                    ->url(fn (Product $r) => route('product', $r), shouldOpenInNewTab: true),
                Tables\Actions\ReplicateAction::make()
                    ->label('نسخ')
                    ->iconButton()
                    ->tooltip('نسخ')
                    ->beforeReplicaSaved(fn (Product $replica) => $replica->fill([
                        'slug' => $replica->slug.'-'.Str::lower(Str::random(4)),
                        'is_active' => false,
                    ])),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('show')->label('إظهار')->icon('heroicon-o-eye')
                        ->action(fn ($records) => $records->each->update(['is_active' => true])),
                    Tables\Actions\BulkAction::make('hide')->label('إخفاء')->icon('heroicon-o-eye-slash')
                        ->action(fn ($records) => $records->each->update(['is_active' => false])),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()
            ->with(['images', 'category']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
