<?php

namespace App\Filament\Resources;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource\Pages;
use App\Filament\Resources\OrderResource\Widgets\OrderStatsOverview;
use App\Models\Customer;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Product;
use App\Models\Variant;
use App\Models\WhatsappTemplate;
use App\Services\DeletionAuditor;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\HtmlString;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationGroup = 'المبيعات';

    protected static ?string $modelLabel = 'طلب';

    protected static ?string $pluralModelLabel = 'الطلبات';

    protected static ?int $navigationSort = 1; // الطلبات

    protected static ?string $recordTitleAttribute = 'code';

    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'phone', 'customer_name'];
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Order::where('status', OrderStatus::New)->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'طلبات جديدة مستنية تأكيد';
    }

    public static function getWidgets(): array
    {
        return [OrderStatsOverview::class];
    }

    public static function form(Form $form): Form
    {
        return $form->columns(['default' => 1, 'lg' => 3])->schema([
            Forms\Components\View::make('filament.orders.header')
                ->viewData(fn (?Order $record): array => ['order' => $record])
                ->columnSpanFull()
                ->visible(fn (?Order $record) => filled($record)),

            Forms\Components\Group::make()->columnSpan(['default' => 1, 'lg' => 2])->schema([
                Forms\Components\Section::make('أصناف الطلب')
                    ->description('اختَر من الكتالوج أو أضف صنف مخصص، والسعر بيتلخّص لوحده.')
                    ->extraAttributes(['class' => 'fi-sanad-order-section'])
                    ->schema([
                        Forms\Components\Repeater::make('items')
                            ->label('')
                            ->relationship()
                            ->addActionLabel('+ أضف صنف')
                            ->defaultItems(1)
                            ->collapsible(false)
                            ->cloneable()
                            ->extraAttributes(['class' => 'fi-sanad-order-items'])
                            ->itemLabel(fn (array $state): ?string => trim(($state['product_name'] ?? '').' — '.($state['variant_name'] ?? '')) ?: 'صنف جديد')
                            ->mutateRelationshipDataBeforeCreateUsing(fn (array $data): array => static::sanitizeItemData($data))
                            ->mutateRelationshipDataBeforeSaveUsing(fn (array $data): array => static::sanitizeItemData($data))
                            ->schema([
                                Forms\Components\ToggleButtons::make('kind')
                                    ->label('نوع الصنف')
                                    ->options([
                                        'product' => 'منتج',
                                        'offer' => 'عرض',
                                        'custom' => 'مخصص',
                                    ])
                                    ->icons([
                                        'product' => 'heroicon-o-cube',
                                        'offer' => 'heroicon-o-gift',
                                        'custom' => 'heroicon-o-pencil-square',
                                    ])
                                    ->default('product')
                                    ->inline()
                                    ->live()
                                    ->extraAttributes(['class' => 'fi-sanad-kind-toggle'])
                                    ->afterStateHydrated(fn (Set $set, Get $get) => static::hydrateItemUiState($set, $get))
                                    ->afterStateUpdated(function (Set $set) {
                                        $set('product_id', null);
                                        $set('offer_pick', null);
                                        $set('weight_pick', null);
                                        $set('custom_qty', null);
                                        $set('grams', null);
                                        $set('variant_id', null);
                                        $set('product_name', null);
                                        $set('variant_name', null);
                                        $set('price', null);
                                        $set('qty', 1);
                                        $set('line_total', 0);
                                    }),

                                Forms\Components\Grid::make(['default' => 1, 'md' => 12])
                                    ->visible(fn (Get $get) => $get('kind') === 'custom')
                                    ->schema([
                                        Forms\Components\TextInput::make('product_name')
                                            ->label('اسم الصنف')
                                            ->placeholder('هدية، شحن إضافي، منتج برّه الكتالوج…')
                                            ->required(fn (Get $get) => $get('kind') === 'custom')
                                            ->dehydratedWhenHidden()
                                            ->live(debounce: 200)
                                            ->columnSpan(['default' => 1, 'md' => 7])
                                            ->afterStateUpdated(fn (Set $set, Get $get) => static::applyCustomItem($set, $get)),

                                        Forms\Components\TextInput::make('variant_name')
                                            ->label('وصف مختصر')
                                            ->placeholder('اختياري — مثال: 250 جرام')
                                            ->dehydratedWhenHidden()
                                            ->columnSpan(['default' => 1, 'md' => 5])
                                            ->afterStateUpdated(fn (Set $set, Get $get) => static::applyCustomItem($set, $get)),
                                    ]),

                                Forms\Components\Select::make('product_id')
                                    ->label('المنتج')
                                    ->placeholder('دور باسم المنتج…')
                                    ->searchable()
                                    ->preload()
                                    ->options(fn () => Product::query()
                                        ->where('is_active', true)
                                        ->orderBy('name')
                                        ->pluck('name', 'id')
                                        ->all())
                                    ->required(fn (Get $get) => ($get('kind') ?? 'product') === 'product')
                                    ->visible(fn (Get $get) => ($get('kind') ?? 'product') === 'product')
                                    ->live()
                                    ->afterStateUpdated(function (Set $set, Get $get, ?string $state) {
                                        $set('weight_pick', null);
                                        $set('custom_qty', null);
                                        $set('grams', null);
                                        $set('variant_id', null);
                                        $set('variant_name', null);
                                        $set('price', null);
                                        $set('line_total', 0);
                                        if ($p = Product::with('activeVariants')->find($state)) {
                                            $set('product_name', $p->name);
                                            $default = $p->default_variant;
                                            if ($default?->buyable) {
                                                $set('weight_pick', (string) $default->id);
                                                static::applyPackVariant($set, $default, max(1, (int) $get('qty')));
                                            }
                                        }
                                    }),

                                Forms\Components\Select::make('weight_pick')
                                    ->label('الكمية / الوزن')
                                    ->placeholder('اختَر…')
                                    ->visible(fn (Get $get) => ($get('kind') ?? 'product') === 'product' && filled($get('product_id')))
                                    ->required(fn (Get $get) => ($get('kind') ?? 'product') === 'product' && filled($get('product_id')))
                                    ->options(function (Get $get, Forms\Components\Select $component) {
                                        $get('product_id');
                                        $productId = static::itemState($component)['product_id'] ?? null;

                                        return blank($productId) ? [] : static::weightPickOptions((int) $productId);
                                    })
                                    ->selectablePlaceholder(false)
                                    ->live()
                                    ->afterStateUpdated(function (Set $set, Get $get, ?string $state) {
                                        if (! $state) {
                                            return;
                                        }
                                        if (in_array($state, ['g', 'kg', 'custom'], true)) {
                                            $mode = $state === 'kg' ? 'kg' : 'g';
                                            $set('weight_pick', $mode);
                                            $set('custom_qty', $mode === 'kg'
                                                ? (float) ($get('custom_qty') ?: 1)
                                                : (float) ($get('custom_qty') ?: 100));
                                            static::applyCustomAmount($set, $get);

                                            return;
                                        }
                                        if ($v = Variant::with('product')->find($state)) {
                                            static::applyPackVariant($set, $v, max(1, (int) $get('qty')));
                                        }
                                    }),

                                Forms\Components\Select::make('offer_pick')
                                    ->label('العرض')
                                    ->placeholder('دور باسم العرض…')
                                    ->searchable()
                                    ->preload()
                                    ->options(fn () => Variant::query()
                                        ->offers()
                                        ->whereNotNull('price')
                                        ->with('product')
                                        ->get()
                                        ->mapWithKeys(fn (Variant $v) => [
                                            $v->id => $v->label.' — '.money($v->price),
                                        ])
                                        ->all())
                                    ->required(fn (Get $get) => $get('kind') === 'offer')
                                    ->visible(fn (Get $get) => $get('kind') === 'offer')
                                    ->live()
                                    ->afterStateUpdated(function (Set $set, Get $get, ?string $state) {
                                        if ($v = Variant::with('product')->find($state)) {
                                            static::applyPackVariant($set, $v, max(1, (int) $get('qty')));
                                        }
                                    }),

                                Forms\Components\Hidden::make('variant_id')
                                    ->required(fn (Get $get) => $get('kind') !== 'custom')
                                    ->dehydratedWhenHidden(),

                                Forms\Components\Grid::make(['default' => 1, 'sm' => 12])
                                    ->extraAttributes(['class' => 'fi-sanad-item-pricing'])
                                    ->schema([
                                        Forms\Components\TextInput::make('custom_qty')
                                            ->label(fn (Get $get) => ($get('weight_pick') === 'kg') ? 'الكمية بالكيلو' : 'الكمية بالجرام')
                                            ->numeric()
                                            ->minValue(0.001)
                                            ->step(0.001)
                                            ->suffix(fn (Get $get) => ($get('weight_pick') === 'kg') ? 'كيلو' : 'جرام')
                                            ->visible(fn (Get $get) => ($get('kind') ?? 'product') === 'product' && in_array($get('weight_pick'), ['g', 'kg', 'custom'], true))
                                            ->live(debounce: 250)
                                            ->helperText(function (Get $get, Forms\Components\TextInput $component) {
                                                $get('product_id');
                                                $get('weight_pick');
                                                $state = static::itemState($component);
                                                $ppg = static::gramUnitPrice(Product::find($state['product_id'] ?? null));
                                                if (! $ppg) {
                                                    return null;
                                                }
                                                $line = 'سعر الجرام: '.number_format($ppg, 2).' ج';
                                                if (($state['weight_pick'] ?? null) === 'kg') {
                                                    $line .= ' · سعر الكيلو: '.money((int) round($ppg * 1000));
                                                }

                                                return $line;
                                            })
                                            ->extraFieldWrapperAttributes(['class' => 'fi-sanad-price fi-sanad-gram-hint'])
                                            ->extraInputAttributes(['class' => 'tabular-nums text-base', 'inputmode' => 'decimal'])
                                            ->columnSpan(['default' => 1, 'sm' => 4])
                                            ->dehydrated(false)
                                            ->afterStateUpdated(fn (Set $set, Get $get) => static::applyCustomAmount($set, $get)),

                                        Forms\Components\TextInput::make('qty')
                                            ->label(fn (Get $get) => $get('kind') === 'custom' ? 'الكمية' : 'عدد العبوات')
                                            ->numeric()
                                            ->default(1)
                                            ->minValue(1)
                                            ->required()
                                            ->live(debounce: 200)
                                            ->extraFieldWrapperAttributes(['class' => 'fi-sanad-qty'])
                                            ->extraInputAttributes(['class' => 'tabular-nums text-base', 'inputmode' => 'numeric'])
                                            ->columnSpan(['default' => 1, 'sm' => 3])
                                            ->visible(fn (Get $get) => $get('kind') === 'custom' || ! in_array($get('weight_pick'), ['g', 'kg', 'custom'], true))
                                            ->dehydratedWhenHidden()
                                            ->afterStateUpdated(fn (Set $set, Get $get) => static::recalcLine($set, $get)),

                                        Forms\Components\TextInput::make('price')
                                            ->label(fn (Get $get) => in_array($get('weight_pick'), ['g', 'kg', 'custom'], true) && ($get('kind') ?? 'product') !== 'custom'
                                                ? 'إجمالي السطر'
                                                : 'سعر الوحدة')
                                            ->numeric()
                                            ->required()
                                            ->suffix('ج')
                                            ->minValue(0)
                                            ->live(debounce: 250)
                                            ->extraFieldWrapperAttributes(['class' => 'fi-sanad-price'])
                                            ->extraInputAttributes(['class' => 'tabular-nums text-base', 'inputmode' => 'decimal'])
                                            ->columnSpan(['default' => 1, 'sm' => 4])
                                            ->afterStateUpdated(fn (Set $set, Get $get) => static::recalcLine($set, $get)),

                                        Forms\Components\Placeholder::make('line_preview')
                                            ->label('الإجمالي')
                                            ->content(function (Get $get, Forms\Components\Placeholder $component) {
                                                $get('price');
                                                $get('qty');
                                                $get('weight_pick');
                                                $state = static::itemState($component);
                                                $byWeight = in_array($state['weight_pick'] ?? null, ['g', 'kg', 'custom'], true)
                                                    && ($state['kind'] ?? 'product') !== 'custom';
                                                $qty = $byWeight ? 1 : max(1, (int) ($state['qty'] ?? 1));
                                                $total = money((int) ($state['price'] ?? 0) * $qty);

                                                return new HtmlString(
                                                    '<div class="fi-sanad-line-total"><strong>'.e($total).'</strong></div>'
                                                );
                                            })
                                            ->visible(fn (Get $get) => $get('kind') === 'custom' || ! in_array($get('weight_pick'), ['g', 'kg', 'custom'], true))
                                            ->extraAttributes(['class' => 'fi-sanad-line-preview'])
                                            ->columnSpan(['default' => 1, 'sm' => 5]),
                                    ]),

                                Forms\Components\Hidden::make('grams'),
                                Forms\Components\Hidden::make('line_total'),
                            ]),
                    ]),

                Forms\Components\Section::make('التسوية والإجمالي')
                    ->description('خصم على المنتجات، والشحن بيتلخّص مع الإجمالي.')
                    ->extraAttributes(['class' => 'fi-sanad-settle-section'])
                    ->schema([
                        Forms\Components\Grid::make(['default' => 1, 'lg' => 12])->schema([
                            Forms\Components\Group::make()
                                ->columnSpan(['default' => 1, 'lg' => 7])
                                ->extraAttributes(['class' => 'fi-sanad-settle-controls'])
                                ->schema([
                                    Forms\Components\ToggleButtons::make('discount_type')
                                        ->label('نوع الخصم')
                                        ->options([
                                            'percent' => 'نسبة %',
                                            'fixed' => 'مبلغ ثابت',
                                        ])
                                        ->icons([
                                            'percent' => 'heroicon-o-receipt-percent',
                                            'fixed' => 'heroicon-o-banknotes',
                                        ])
                                        ->default('percent')
                                        ->inline()
                                        ->live()
                                        ->extraAttributes(['class' => 'fi-sanad-discount-toggle']),

                                    Forms\Components\Grid::make(['default' => 1, 'sm' => 2])->schema([
                                        Forms\Components\TextInput::make('discount_value')
                                            ->label('قيمة الخصم')
                                            ->numeric()
                                            ->minValue(0)
                                            ->default(0)
                                            ->live(debounce: 250)
                                            ->suffix(fn (Get $get) => ($get('discount_type') ?? 'percent') === 'fixed' ? 'ج' : '%')
                                            ->maxValue(fn (Get $get) => ($get('discount_type') ?? 'percent') === 'fixed' ? null : 100)
                                            ->extraFieldWrapperAttributes(['class' => 'fi-sanad-price fi-sanad-discount-value'])
                                            ->extraInputAttributes(['class' => 'tabular-nums text-base', 'inputmode' => 'decimal'])
                                            ->placeholder('0'),

                                        Forms\Components\TextInput::make('shipping_fee')
                                            ->label('الشحن')
                                            ->numeric()
                                            ->suffix('ج')
                                            ->default(0)
                                            ->live(debounce: 250)
                                            ->extraFieldWrapperAttributes(['class' => 'fi-sanad-price'])
                                            ->helperText('بيتملّا من المحافظة'),
                                    ]),
                                ]),

                            Forms\Components\ViewField::make('totals_box')
                                ->label('')
                                ->columnSpan(['default' => 1, 'lg' => 5])
                                ->view('filament.orders.totals')
                                ->viewData(fn (Get $get): array => [
                                    'items' => $get('items') ?? [],
                                    'shipping_fee' => (int) ($get('shipping_fee') ?? 0),
                                    'discount_type' => $get('discount_type') ?? 'percent',
                                    'discount_value' => (float) ($get('discount_value') ?? 0),
                                ])
                                ->dehydrated(false)
                                ->extraAttributes(['class' => 'fi-sanad-totals-wrap']),
                        ]),
                    ]),

                Forms\Components\Section::make('بيانات العميل')
                    ->columns(['default' => 1, 'md' => 12])
                    ->schema([
                        Forms\Components\TextInput::make('customer_name')
                            ->label('الاسم')
                            ->required()
                            ->columnSpan(['default' => 1, 'md' => 7]),
                        Forms\Components\Select::make('country_code')
                            ->label('الدولة')
                            ->options(fn () => country_options())
                            ->default('EG')
                            ->required()
                            ->searchable()
                            ->live()
                            ->columnSpan(['default' => 1, 'md' => 5])
                            ->extraFieldWrapperAttributes(['class' => 'fi-sanad-country']),
                        Forms\Components\TextInput::make('phone')
                            ->label('الموبايل')
                            ->key('order-phone')
                            ->tel()
                            ->required()
                            ->columnSpan(['default' => 1, 'md' => 12])
                            ->prefix(fn (Get $get) => '+'.(country_dial($get('country_code') ?: 'EG') ?: ''))
                            ->placeholder(fn (Get $get) => ($get('country_code') ?: 'EG') === 'EG' ? '010xxxxxxxx' : '5xxxxxxxx')
                            ->extraFieldWrapperAttributes(['class' => 'fi-sanad-phone-main'])
                            ->live(onBlur: true)
                            ->rule(fn (Get $get) => function (string $attribute, $value, $fail) use ($get) {
                                $country = detect_phone_country((string) $value) ?: ($get('country_code') ?: 'EG');
                                if (! normalize_phone((string) $value, $country)) {
                                    $fail($country === 'EG'
                                        ? 'رقم الموبايل لازم يكون مصري صحيح (010/011/012/015)'
                                        : 'رقم الموبايل غير صالح');
                                }
                            })
                            ->dehydrateStateUsing(function (?string $state, Get $get) {
                                $country = detect_phone_country($state) ?: ($get('country_code') ?: 'EG');

                                return normalize_phone($state, $country) ?? $state;
                            })
                            ->formatStateUsing(fn (?string $state, Get $get) => phone_display_local($state, $get('country_code') ?: 'EG') ?? $state)
                            ->afterStateUpdated(function (Set $set, Get $get, ?string $state) {
                                $detected = detect_phone_country($state);
                                $country = $detected ?: ($get('country_code') ?: 'EG');
                                if ($detected && $detected !== ($get('country_code') ?: 'EG')) {
                                    $set('country_code', $detected);
                                    $country = $detected;
                                }

                                $phone = normalize_phone($state, $country);
                                if (! $phone) {
                                    return;
                                }
                                $set('phone', phone_display_local($phone, $country));

                                $customer = Customer::findByPhone($phone, $country);
                                if (! $customer) {
                                    return;
                                }

                                $custCountry = $customer->country_code ?: $country;
                                $set('customer_name', $customer->name);
                                $set('country_code', $custCountry);
                                $set('phone', phone_display_local($customer->phone, $custCountry) ?? phone_display_local($phone, $custCountry));
                                $set('phone_alt', filled($customer->phone_alt)
                                    ? phone_display_local($customer->phone_alt, $custCountry)
                                    : null);
                                $set('whatsapp', filled($customer->whatsapp)
                                    ? phone_display_local($customer->whatsapp, $custCountry)
                                    : null);
                                if ($customer->governorate_id) {
                                    $set('governorate_id', $customer->governorate_id);
                                }
                                if (filled($customer->area)) {
                                    $set('area', $customer->area);
                                }
                                if (filled($customer->address)) {
                                    $set('address', $customer->address);
                                }

                                $extras = collect([
                                    $customer->isInternational() ? (country_options()[$custCountry] ?? $custCountry) : null,
                                    filled($customer->phone_alt) ? 'رقم آخر' : null,
                                    filled($customer->whatsapp) ? 'واتساب' : null,
                                ])->filter()->implode(' · ');

                                Notification::make()
                                    ->title('عميل رجّع: '.$customer->name)
                                    ->body(trim('طلبات: '.$customer->orders_count.($extras ? ' — '.$extras : '')))
                                    ->success()
                                    ->send();
                            })
                            ->suffixActions([
                                Forms\Components\Actions\Action::make('copy_phone')
                                    ->label('نسخ')
                                    ->icon('heroicon-m-clipboard')
                                    ->tooltip('نسخ')
                                    ->action(function (Get $get) {
                                        $phone = normalize_phone($get('phone'), $get('country_code') ?: 'EG') ?? $get('phone');
                                        Notification::make()->title('اتنسخ: '.$phone)->success()->send();
                                    })
                                    ->extraAttributes(fn (Get $get) => [
                                        'x-on:click' => 'window.navigator.clipboard.writeText('.json_encode((string) (normalize_phone($get('phone'), $get('country_code') ?: 'EG') ?? $get('phone'))).')',
                                    ]),
                                Forms\Components\Actions\Action::make('call_phone')
                                    ->label('اتصال')
                                    ->icon('heroicon-m-phone')
                                    ->tooltip('اتصال')
                                    ->url(fn (Get $get) => ($local = phone_display_local($get('phone'), $get('country_code') ?: 'EG'))
                                        ? 'tel:'.$local
                                        : null),
                                Forms\Components\Actions\Action::make('wa_phone')
                                    ->label('واتساب')
                                    ->icon('heroicon-m-chat-bubble-left-right')
                                    ->tooltip('واتساب')
                                    ->url(function (Get $get) {
                                        $country = $get('country_code') ?: 'EG';
                                        $source = filled($get('whatsapp')) ? $get('whatsapp') : $get('phone');
                                        $wa = phone_wa($source, $country);

                                        return $wa ? 'https://wa.me/'.$wa : null;
                                    }, shouldOpenInNewTab: true),
                            ]),
                        Forms\Components\Fieldset::make('أرقام إضافية')
                            ->columns(['default' => 1, 'md' => 2])
                            ->columnSpanFull()
                            ->extraAttributes(['class' => 'fi-sanad-extra-phones'])
                            ->schema([
                                Forms\Components\TextInput::make('phone_alt')
                                    ->label('رقم آخر / من بره')
                                    ->tel()
                                    ->prefix(fn (Get $get) => '+'.(country_dial($get('country_code') ?: 'EG') ?: ''))
                                    ->placeholder('اختياري')
                                    ->dehydrateStateUsing(fn (?string $state, Get $get) => filled($state)
                                        ? (normalize_phone($state, $get('country_code') ?: 'EG') ?? $state)
                                        : null)
                                    ->formatStateUsing(fn (?string $state, Get $get) => filled($state)
                                        ? (phone_display_local($state, $get('country_code') ?: 'EG') ?? $state)
                                        : null),
                                Forms\Components\TextInput::make('whatsapp')
                                    ->label('واتساب')
                                    ->tel()
                                    ->prefix(fn (Get $get) => '+'.(country_dial($get('country_code') ?: 'EG') ?: ''))
                                    ->placeholder('لو مختلف عن الموبايل')
                                    ->dehydrateStateUsing(fn (?string $state, Get $get) => filled($state)
                                        ? (normalize_phone($state, $get('country_code') ?: 'EG') ?? $state)
                                        : null)
                                    ->formatStateUsing(fn (?string $state, Get $get) => filled($state)
                                        ? (phone_display_local($state, $get('country_code') ?: 'EG') ?? $state)
                                        : null),
                            ]),
                        Forms\Components\Select::make('governorate_id')
                            ->label('المحافظة')
                            ->relationship('governorate', 'name')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->columnSpan(['default' => 1, 'md' => 6])
                            ->visible(fn (Get $get) => ($get('country_code') ?: 'EG') === 'EG')
                            ->afterStateUpdated(fn (Set $set, ?string $state) => $set(
                                'shipping_fee',
                                Governorate::find($state)?->shipping_fee ?? 0
                            )),
                        Forms\Components\TextInput::make('area')
                            ->label('المنطقة')
                            ->columnSpan(['default' => 1, 'md' => 6]),
                        Forms\Components\TextInput::make('address')
                            ->label('العنوان')
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('notes')
                            ->label('ملاحظات العميل')
                            ->rows(2)
                            ->columnSpanFull()
                            ->extraAttributes(fn (Get $get) => filled($get('notes')) ? ['class' => 'fi-sanad-notes-warn'] : []),
                    ]),
            ]),

            Forms\Components\Group::make()->schema([
                Forms\Components\Section::make('الحالة')->schema([
                    Forms\Components\ToggleButtons::make('status')
                        ->label('')
                        ->options(OrderStatus::class)
                        ->default(OrderStatus::New)
                        ->required()
                        ->live()
                        ->columns(2)
                        ->extraAttributes(['class' => 'fi-sanad-status-toggle']),
                ]),

                Forms\Components\Section::make('نص شركة الشحن')
                    ->description('انسخ النص والصقه لشركة الشحن. الملاحظات بتدخل لو موجودة.')
                    ->visible(fn (?Order $record) => filled($record))
                    ->schema([
                        Forms\Components\ViewField::make('shipping_company_slip')
                            ->label('')
                            ->view('filament.orders.shipping-slip')
                            ->viewData(fn (?Order $record): array => [
                                'order' => $record,
                                'compact' => true,
                            ])
                            ->dehydrated(false),
                    ]),

                Forms\Components\Section::make('الشحن والتتبع')
                    ->visible(fn (Get $get) => in_array($get('status'), [
                        OrderStatus::Shipped->value,
                        OrderStatus::Delivered->value,
                        OrderStatus::Shipped,
                        OrderStatus::Delivered,
                    ], true))
                    ->schema([
                        Forms\Components\Placeholder::make('shipped_state')
                            ->label('حالة الشحن')
                            ->content(fn (?Order $record) => $record
                                ? ($record->isShipped()
                                    ? 'اتشحن'.($record->shipped_at ? ' · '.$record->shipped_at->translatedFormat('Y/m/d · h:i A') : '')
                                    : 'لسه ما اتشحنش')
                                : '—'),
                        Forms\Components\TextInput::make('carrier')
                            ->label('شركة الشحن')
                            ->placeholder('بوسطة / أرامكس / …')
                            ->maxLength(80),
                        Forms\Components\TextInput::make('tracking_number')
                            ->label('رقم التتبع')
                            ->placeholder('اختياري')
                            ->maxLength(80)
                            ->extraInputAttributes(['dir' => 'ltr']),
                        Forms\Components\TextInput::make('shipped_note')
                            ->label('ملاحظة للشحن')
                            ->placeholder('هيوصل بكرة بالليل…')
                            ->maxLength(160)
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('التحصيل')
                    ->description('مبلغ التحصيل وصورة التحويل اللي جت من شركة الشحن، ووقت التحويل.')
                    ->visible(fn (?Order $record) => filled($record))
                    ->schema([
                        Forms\Components\Placeholder::make('collection_shipping_state')
                            ->label('هل اتشحن؟')
                            ->content(fn (?Order $record) => $record
                                ? $record->shippingStateLabel().($record->shipped_at ? ' · '.$record->shipped_at->translatedFormat('Y/m/d · h:i A') : '')
                                : '—'),
                        Forms\Components\TextInput::make('collected_amount')
                            ->label('مبلغ التحصيل')
                            ->numeric()
                            ->minValue(0)
                            ->suffix('ج')
                            ->placeholder(fn (?Order $record) => $record ? (string) $record->total : '0')
                            ->helperText('لو فاضي وقت التسجيل، بيتسجل إجمالي الطلب.')
                            ->extraFieldWrapperAttributes(['class' => 'fi-sanad-price'])
                            ->extraInputAttributes(['class' => 'tabular-nums text-base', 'inputmode' => 'decimal'])
                            ->suffixAction(
                                Forms\Components\Actions\Action::make('fill_order_total')
                                    ->label('الإجمالي')
                                    ->icon('heroicon-m-banknotes')
                                    ->action(fn (Set $set, ?Order $record) => $set('collected_amount', $record?->total ?? 0))
                            ),
                        Forms\Components\DateTimePicker::make('collected_at')
                            ->label('وقت التحصيل / التحويل')
                            ->native(false)
                            ->seconds(false)
                            ->helperText('لو سيبتها فاضية، الوقت بيتسجل ساعة الحفظ.'),
                        Forms\Components\FileUpload::make('collection_proof')
                            ->label('صورة التحويل من الشحن')
                            ->image()
                            ->disk('public')
                            ->directory('collections')
                            ->visibility('public')
                            ->maxSize(6144)
                            ->downloadable()
                            ->openable()
                            ->helperText('ارفع سكرين التحويل اللي بعته شركة الشحن.'),
                        Forms\Components\TextInput::make('collection_note')
                            ->label('ملاحظة التحصيل')
                            ->placeholder('تحويل إنستاباي / فودافون كاش…')
                            ->maxLength(160),
                    ]),

                Forms\Components\Section::make('تاريخ العميل')->schema([
                    Forms\Components\ViewField::make('customer_history')
                        ->label('')
                        ->view('filament.orders.customer-history')
                        ->viewData(fn (?Order $record): array => ['order' => $record])
                        ->dehydrated(false),
                ]),

                Forms\Components\Section::make('ملاحظات داخلية')->schema([
                    Forms\Components\Textarea::make('admin_notes')
                        ->label('')
                        ->rows(4)
                        ->placeholder('اتكلم معاه الساعة 5، عايز يستلم بالليل…'),
                    Forms\Components\TextInput::make('cancel_reason')
                        ->label('سبب الإلغاء / المرتجع')
                        ->disabled()
                        ->dehydrated(false)
                        ->visible(fn (?Order $r) => filled($r?->cancel_reason)),
                ]),

                Forms\Components\Section::make('سجل الحالات')
                    ->collapsed()
                    ->visible(fn (?Order $r) => filled($r))
                    ->schema([
                        Forms\Components\View::make('filament.orders.status-timeline')
                            ->viewData(fn (?Order $record): array => [
                                'logs' => $record?->statusLogs()->with('user')->limit(20)->get() ?? collect(),
                            ]),
                    ]),

                Forms\Components\Section::make('معلومات')->collapsed()->schema([
                    Forms\Components\Placeholder::make('code_meta')
                        ->label('رقم الطلب')
                        ->key('order-code-meta')
                        ->content(fn (?Order $r) => $r?->code ?? '—')
                        ->hintAction(
                            Forms\Components\Actions\Action::make('copy_code')
                                ->icon('heroicon-m-clipboard')
                                ->label('نسخ')
                                ->action(function (?Order $record) {
                                    if (! $record) {
                                        return;
                                    }
                                    Notification::make()->title('اتنسخ '.$record->code)->success()->send();
                                })
                                ->extraAttributes(fn (?Order $record) => $record ? [
                                    'x-on:click' => 'window.navigator.clipboard.writeText('.json_encode($record->code).')',
                                ] : [])
                        ),
                    Forms\Components\Placeholder::make('source_meta')
                        ->label('المصدر')
                        ->content(fn (?Order $r) => $r
                            ? $r->sourceLabel().($r->utm_source ? ' · '.$r->utm_source : '')
                            : '—'),
                    Forms\Components\Placeholder::make('ip_meta')
                        ->label('IP')
                        ->content(fn (?Order $r) => $r?->ip ?: '—'),
                    Forms\Components\Placeholder::make('created_meta')
                        ->label('وقت الطلب')
                        ->content(fn (?Order $r) => $r?->created_at?->translatedFormat('Y/m/d · h:i A') ?? '—'),
                    Forms\Components\Placeholder::make('shipped_meta')
                        ->label('وقت الشحن')
                        ->content(fn (?Order $r) => $r?->shipped_at?->translatedFormat('Y/m/d · h:i A') ?? ($r?->isShipped() ? 'اتشحن' : 'لسه ما اتشحنش')),
                    Forms\Components\Placeholder::make('collected_meta')
                        ->label('وقت التحصيل')
                        ->content(fn (?Order $r) => $r?->collected_at?->translatedFormat('Y/m/d · h:i A') ?? 'لسه ما اتحصّلش'),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll('30s')
            ->recordClasses(fn (Order $r) => (
                $r->status === OrderStatus::New && $r->created_at?->lt(now()->subHours(2))
            ) ? 'fi-ta-record-stale-new' : null)
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('رقم')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('اتنسخ')
                    ->weight('bold')
                    ->fontFamily('mono')
                    ->extraCellAttributes(['data-label' => 'رقم']),
                Tables\Columns\TextColumn::make('customer_name')
                    ->label('العميل')
                    ->searchable(['customer_name', 'phone'])
                    ->description(fn (Order $r) => $r->phone.(($local = phone_display_local($r->phone, $r->country_code ?: 'EG')) ? ' · '.$local : ''))
                    ->extraCellAttributes(['data-label' => 'العميل']),
                Tables\Columns\TextColumn::make('governorate.name')
                    ->label('المحافظة')
                    ->toggleable()
                    ->extraCellAttributes(['data-label' => 'المحافظة']),
                Tables\Columns\ViewColumn::make('items_summary')
                    ->label('المنتجات')
                    ->view('filament.orders.list-items')
                    ->extraCellAttributes(['data-label' => 'المنتجات']),
                Tables\Columns\TextColumn::make('total')
                    ->label('الإجمالي')
                    ->formatStateUsing(fn ($state, Order $record) => money((int) $state, $record->currency))
                    ->sortable()
                    ->weight('bold')
                    ->alignEnd()
                    ->extraAttributes(['class' => 'tabular-nums'])
                    ->extraCellAttributes(['data-label' => 'الإجمالي'])
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->label('المجموع')->formatStateUsing(fn ($state) => money((int) $state))),
                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->extraCellAttributes(['data-label' => 'الحالة']),
                Tables\Columns\TextColumn::make('shipping_state')
                    ->label('الشحن')
                    ->badge()
                    ->state(fn (Order $r) => $r->shippingStateLabel())
                    ->color(fn (Order $r) => $r->isShipped() ? 'indigo' : 'gray')
                    ->description(fn (Order $r) => $r->shipped_at?->translatedFormat('Y/m/d · h:i A'))
                    ->extraCellAttributes(['data-label' => 'الشحن']),
                Tables\Columns\TextColumn::make('collection_state')
                    ->label('التحصيل')
                    ->badge()
                    ->state(fn (Order $r) => $r->isCollected() ? 'اتحصّل' : ($r->isShipped() ? 'مستني تحصيل' : '—'))
                    ->color(fn (Order $r) => $r->isCollected() ? 'success' : ($r->isShipped() ? 'warning' : 'gray'))
                    ->description(fn (Order $r) => $r->isCollected()
                        ? money((int) ($r->collected_amount ?: $r->total), $r->currency).($r->collected_at ? ' · '.$r->collected_at->translatedFormat('Y/m/d · h:i A') : '')
                        : null)
                    ->extraCellAttributes(['data-label' => 'التحصيل']),
                Tables\Columns\ImageColumn::make('collection_proof')
                    ->label('صورة التحويل')
                    ->disk('public')
                    ->height(40)
                    ->square()
                    ->toggleable()
                    ->extraCellAttributes(['data-label' => 'صورة التحويل']),
                Tables\Columns\TextColumn::make('usage_plans_count')
                    ->label('خطة')
                    ->counts('usagePlans')
                    ->badge()
                    ->color(fn ($state) => ((int) $state) > 0 ? 'success' : 'gray')
                    ->formatStateUsing(fn ($state) => ((int) $state) > 0 ? (string) $state : '—')
                    ->alignCenter()
                    ->toggleable()
                    ->extraCellAttributes(['data-label' => 'خطة']),
                Tables\Columns\TextColumn::make('tracking_number')
                    ->label('التتبع')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->description(fn (Order $r) => $r->carrier)
                    ->extraCellAttributes(['data-label' => 'التتبع']),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('من')
                    ->since()
                    ->sortable()
                    ->tooltip(fn (Order $r) => $r->created_at?->translatedFormat('Y/m/d · h:i A'))
                    ->extraCellAttributes(['data-label' => 'من']),
                Tables\Columns\TextColumn::make('source')
                    ->label('المصدر')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        'quick' => 'طلب سريع',
                        'manual' => 'المندوب',
                        default => 'السلة',
                    })
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->extraCellAttributes(['data-label' => 'المصدر']),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label('الحالة')->options(OrderStatus::class)->multiple(),
                Tables\Filters\SelectFilter::make('shipping_state')
                    ->label('الشحن')
                    ->options([
                        'shipped' => 'اتشحن',
                        'not_shipped' => 'لسه ما اتشحنش',
                    ])
                    ->query(function (Builder $query, array $data) {
                        $shippedStatuses = [
                            OrderStatus::Shipped->value,
                            OrderStatus::Delivered->value,
                            OrderStatus::Returned->value,
                        ];

                        return match ($data['value'] ?? null) {
                            'shipped' => $query->where(function ($inner) use ($shippedStatuses) {
                                $inner->whereNotNull('shipped_at')->orWhereIn('status', $shippedStatuses);
                            }),
                            'not_shipped' => $query->whereNull('shipped_at')->whereNotIn('status', $shippedStatuses),
                            default => $query,
                        };
                    }),
                Tables\Filters\SelectFilter::make('collection_state')
                    ->label('التحصيل')
                    ->options([
                        'collected' => 'اتحصّل',
                        'awaiting' => 'مستني تحصيل',
                        'not_collected' => 'لسه ما اتحصّلش',
                    ])
                    ->query(function (Builder $query, array $data) {
                        $shippedStatuses = [
                            OrderStatus::Shipped->value,
                            OrderStatus::Delivered->value,
                            OrderStatus::Returned->value,
                        ];
                        $notCollected = function ($inner) {
                            $inner->whereNull('collected_at')
                                ->where(fn ($amount) => $amount->whereNull('collected_amount')->orWhere('collected_amount', 0))
                                ->whereNull('collection_proof');
                        };

                        return match ($data['value'] ?? null) {
                            'collected' => $query->where(function ($inner) {
                                $inner->whereNotNull('collected_at')
                                    ->orWhere('collected_amount', '>', 0)
                                    ->orWhereNotNull('collection_proof');
                            }),
                            'awaiting' => $query->where(function ($inner) use ($shippedStatuses) {
                                $inner->whereNotNull('shipped_at')->orWhereIn('status', $shippedStatuses);
                            })->where($notCollected),
                            'not_collected' => $query->where($notCollected),
                            default => $query,
                        };
                    }),
                Tables\Filters\Filter::make('stale_new')
                    ->label('جديد متأخر (+٢ ساعة)')
                    ->toggle()
                    ->query(fn (Builder $q) => $q
                        ->where('status', OrderStatus::New)
                        ->where('created_at', '<', now()->subHours(2))),
                Tables\Filters\Filter::make('no_usage_plan')
                    ->label('من غير خطة أعشاب')
                    ->toggle()
                    ->query(fn (Builder $q) => $q->whereDoesntHave('usagePlans')),
                Tables\Filters\SelectFilter::make('governorate_id')
                    ->label('المحافظة')
                    ->options(fn () => Governorate::orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->query(fn (Builder $q, array $data) => $q->when($data['value'] ?? null, fn ($q, $v) => $q->where('governorate_id', $v))),
                Tables\Filters\SelectFilter::make('source')
                    ->label('المصدر')
                    ->options(['quick' => 'طلب سريع', 'checkout' => 'السلة', 'manual' => 'المندوب'])
                    ->query(function (Builder $q, array $data) {
                        $value = $data['value'] ?? null;
                        if (blank($value)) {
                            return $q;
                        }
                        if ($value === 'checkout') {
                            return $q->where(fn (Builder $inner) => $inner
                                ->where('source', 'checkout')
                                ->orWhereNull('source')
                                ->orWhere('source', ''));
                        }

                        return $q->where('source', $value);
                    }),
                Tables\Filters\Filter::make('created_at')
                    ->label('التاريخ')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('من')->native(false),
                        Forms\Components\DatePicker::make('to')->label('إلى')->native(false),
                    ])
                    ->columns(2)
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['from'] ?? null) {
                            $indicators[] = 'من '.$data['from'];
                        }
                        if ($data['to'] ?? null) {
                            $indicators[] = 'إلى '.$data['to'];
                        }

                        return $indicators;
                    })
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
                        ->when($data['to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))),
                Tables\Filters\TrashedFilter::make()->label('المحذوف'),
            ], layout: Tables\Enums\FiltersLayout::Dropdown)
            ->filtersFormColumns(2)
            ->actions([
                Tables\Actions\Action::make('next_status')
                    ->label('')
                    ->tooltip(fn (Order $r) => ($n = $r->status->next()) ? 'التالي: '.$n->label() : 'مفيش خطوة تالية')
                    ->icon(fn (Order $r) => $r->status->next()?->icon() ?? 'heroicon-o-check')
                    ->color(fn (Order $r) => $r->status->next()?->color() ?? 'gray')
                    ->visible(fn (Order $r) => (bool) $r->status->next())
                    ->modalHeading(fn (Order $r) => 'تأكيد: '.$r->status->next()?->label())
                    ->form(fn (Order $r) => $r->status->next() === OrderStatus::Shipped ? [
                        Forms\Components\TextInput::make('carrier')->label('شركة الشحن')->placeholder('بوسطة / أرامكس / …'),
                        Forms\Components\TextInput::make('tracking_number')->label('رقم التتبع')->extraInputAttributes(['dir' => 'ltr']),
                        Forms\Components\TextInput::make('shipped_note')->label('ملاحظة للشحن')->placeholder('اختياري'),
                    ] : [])
                    ->action(function (Order $r, array $data) {
                        $next = $r->status->next();
                        if (! $next) {
                            return;
                        }
                        $payload = ['status' => $next];
                        if ($next === OrderStatus::Shipped) {
                            foreach (['carrier', 'tracking_number', 'shipped_note'] as $field) {
                                if (filled($data[$field] ?? null)) {
                                    $payload[$field] = $data[$field];
                                }
                            }
                        }
                        $r->update($payload);
                        Notification::make()->title("الطلب {$r->code}: {$next->label()}")->success()->send();
                    }),
                Tables\Actions\Action::make('collect')
                    ->label('')
                    ->tooltip('تسجيل التحصيل')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (Order $r) => $r->isShipped())
                    ->modalHeading(fn (Order $r) => 'تحصيل الطلب '.$r->code)
                    ->modalSubmitActionLabel('احفظ التحصيل')
                    ->fillForm(fn (Order $r): array => [
                        'collected_amount' => $r->collected_amount ?: $r->total,
                        'collected_at' => $r->collected_at ?? now(),
                        'collection_proof' => $r->collection_proof,
                        'collection_note' => $r->collection_note,
                    ])
                    ->form([
                        Forms\Components\Placeholder::make('ship_info')
                            ->label('الشحن')
                            ->content(fn (Order $record) => $record->shippingStateLabel().($record->shipped_at ? ' · '.$record->shipped_at->translatedFormat('Y/m/d · h:i A') : '')),
                        Forms\Components\TextInput::make('collected_amount')
                            ->label('مبلغ التحصيل')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->suffix('ج'),
                        Forms\Components\DateTimePicker::make('collected_at')
                            ->label('وقت التحصيل / التحويل')
                            ->native(false)
                            ->seconds(false)
                            ->required(),
                        Forms\Components\FileUpload::make('collection_proof')
                            ->label('صورة التحويل من الشحن')
                            ->image()
                            ->disk('public')
                            ->directory('collections')
                            ->visibility('public')
                            ->maxSize(6144)
                            ->downloadable()
                            ->openable(),
                        Forms\Components\TextInput::make('collection_note')
                            ->label('ملاحظة التحصيل')
                            ->maxLength(160),
                    ])
                    ->action(function (Order $r, array $data) {
                        $proof = $data['collection_proof'] ?? $r->collection_proof;
                        if (is_array($proof)) {
                            $proof = collect($proof)->filter()->first();
                        }
                        $r->update([
                            'collected_amount' => (int) ($data['collected_amount'] ?? $r->total),
                            'collected_at' => $data['collected_at'] ?? now(),
                            'collection_proof' => $proof,
                            'collection_note' => $data['collection_note'] ?? null,
                        ]);
                        Notification::make()->title("اتسجّل تحصيل {$r->code}")->success()->send();
                    }),
                Tables\Actions\Action::make('wa_card')->label('')->tooltip('واتساب + صورة الطلب')->icon('heroicon-o-photo')->color('success')
                    ->modalHeading(fn (Order $r) => 'رسالة واتساب - طلب '.$r->code)
                    ->modalDescription('الرسالة بتتغيّر حسب حالة الطلب الحالية')
                    ->modalContent(fn (Order $r) => view('filament.orders.wa-card', ['order' => $r]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('إغلاق'),
                Tables\Actions\EditAction::make()->label('')->tooltip('تعديل'),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('wa')->label('واتساب نص')->icon('heroicon-o-chat-bubble-left-right')->color('gray')
                        ->url(fn (Order $r) => $r->whatsapp_url, shouldOpenInNewTab: true),
                    Tables\Actions\Action::make('call')->label('اتصال')->icon('heroicon-o-phone')->color('gray')
                        ->url(fn (Order $r) => 'tel:'.$r->phone),
                    Tables\Actions\Action::make('invoice')
                        ->label('الفاتورة')
                        ->icon('heroicon-o-printer')
                        ->color('gray')
                        ->url(fn (Order $r) => route('filament.admin.orders.invoice', $r), shouldOpenInNewTab: true),
                    Tables\Actions\Action::make('shipping_slip')
                        ->label('نص الشحن')
                        ->icon('heroicon-o-clipboard-document')
                        ->color('gray')
                        ->modalHeading(fn (Order $r) => 'نص شركة الشحن · '.$r->code)
                        ->modalContent(fn (Order $r) => view('filament.orders.shipping-slip', [
                            'order' => $r->loadMissing('governorate'),
                            'compact' => true,
                        ]))
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('إغلاق'),
                    Tables\Actions\Action::make('packing')
                        ->label('بوليصة تعبئة')
                        ->icon('heroicon-o-archive-box')
                        ->color('gray')
                        ->url(fn (Order $r) => route('filament.admin.orders.packing-slip', $r), shouldOpenInNewTab: true),
                    Tables\Actions\Action::make('wa_template')
                        ->label('قالب واتساب')
                        ->icon('heroicon-o-chat-bubble-bottom-center-text')
                        ->color('success')
                        ->form([
                            Forms\Components\Select::make('template_id')
                                ->label('القالب')
                                ->required()
                                ->options(fn () => WhatsappTemplate::active()->pluck('name', 'id')),
                        ])
                        ->action(function (Order $r, array $data) {
                            $tpl = WhatsappTemplate::find($data['template_id'] ?? null);
                            if (! $tpl) {
                                Notification::make()->title('القالب مش موجود')->danger()->send();

                                return;
                            }

                            return redirect()->away($tpl->waUrl($r));
                        }),
                    Tables\Actions\Action::make('cancel')
                        ->label('إلغاء')
                        ->icon('heroicon-o-x-circle')
                        ->color('gray')
                        ->visible(fn (Order $r) => ! $r->status->isTerminal())
                        ->modalHeading(fn (Order $r) => 'إلغاء الطلب '.$r->code)
                        ->form([
                            Forms\Components\Select::make('cancel_reason')
                                ->label('سبب الإلغاء')
                                ->required()
                                ->options(self::cancelReasons()),
                            Forms\Components\TextInput::make('cancel_reason_other')
                                ->label('سبب آخر')
                                ->visible(fn (Get $get) => $get('cancel_reason') === 'أخرى')
                                ->required(fn (Get $get) => $get('cancel_reason') === 'أخرى'),
                        ])
                        ->action(function (Order $r, array $data) {
                            $reason = ($data['cancel_reason'] ?? '') === 'أخرى'
                                ? ($data['cancel_reason_other'] ?? 'أخرى')
                                : ($data['cancel_reason'] ?? null);
                            $r->update([
                                'status' => OrderStatus::Cancelled,
                                'cancel_reason' => $reason,
                            ]);
                            Notification::make()->title("الطلب {$r->code}: ملغي")->success()->send();
                        }),
                    Tables\Actions\Action::make('return')
                        ->label('مرتجع')
                        ->icon('heroicon-o-arrow-uturn-left')
                        ->color('danger')
                        ->visible(fn (Order $r) => in_array($r->status, [OrderStatus::Shipped, OrderStatus::Delivered], true))
                        ->modalHeading(fn (Order $r) => 'تسجيل مرتجع '.$r->code)
                        ->form([
                            Forms\Components\Select::make('cancel_reason')
                                ->label('سبب المرتجع')
                                ->required()
                                ->options(self::returnReasons()),
                            Forms\Components\TextInput::make('cancel_reason_other')
                                ->label('سبب آخر')
                                ->visible(fn (Get $get) => $get('cancel_reason') === 'أخرى')
                                ->required(fn (Get $get) => $get('cancel_reason') === 'أخرى'),
                        ])
                        ->action(function (Order $r, array $data) {
                            $reason = ($data['cancel_reason'] ?? '') === 'أخرى'
                                ? ($data['cancel_reason_other'] ?? 'أخرى')
                                : ($data['cancel_reason'] ?? null);
                            $r->update([
                                'status' => OrderStatus::Returned,
                                'cancel_reason' => $reason,
                            ]);
                            Notification::make()->title("الطلب {$r->code}: مرتجع")->success()->send();
                        }),
                    Tables\Actions\RestoreAction::make()->label('استرجاع'),
                    Tables\Actions\DeleteAction::make()
                        ->label('حذف')
                        ->visible(fn () => auth()->user()?->isAdmin() ?? false)
                        ->modalHeading('حذف الطلب')
                        ->modalDescription('الحذف بيتسجل في تقرير الحذف.')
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
                ])
                    ->label('المزيد')
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->color('gray')
                    ->button()
                    ->size('sm'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('status')->label('غيّر الحالة')->icon('heroicon-o-arrow-path')
                        ->form([Forms\Components\Select::make('status')->label('الحالة')->options(OrderStatus::class)->required()])
                        ->action(fn (Collection $records, array $data) => $records->each->update(['status' => $data['status']]))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('print_packing')
                        ->label('بوالص تعبئة')
                        ->icon('heroicon-o-archive-box')
                        ->action(function (Collection $records) {
                            $ids = $records->pluck('id')->implode(',');

                            return redirect()->to(route('filament.admin.orders.packing-slips', ['ids' => $ids]));
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('print_invoices')
                        ->label('طباعة الفواتير')
                        ->icon('heroicon-o-printer')
                        ->action(function (Collection $records) {
                            $ids = $records->pluck('id')->implode(',');

                            return redirect()->to(route('filament.admin.orders.invoices', ['ids' => $ids]));
                        }),
                    Tables\Actions\BulkAction::make('delete_logged')
                        ->label('حذف المحدد')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->visible(fn () => auth()->user()?->isAdmin() ?? false)
                        ->requiresConfirmation()
                        ->modalHeading('حذف الطلبات المحددة')
                        ->modalDescription('كل حذف بيتسجل في تقرير الحذف باسمك.')
                        ->form([
                            Forms\Components\Textarea::make('deletion_reason')
                                ->label('سبب الحذف')
                                ->required()
                                ->minLength(5)
                                ->rows(3),
                        ])
                        ->action(function (Collection $records, array $data) {
                            $reason = $data['deletion_reason'] ?? null;
                            $records->each(function (Order $record) use ($reason) {
                                DeletionAuditor::setReason($reason);
                                $record->delete();
                            });
                            Notification::make()
                                ->title('تم حذف '.$records->count().' طلب وتسجيلهم في تقرير الحذف')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\RestoreBulkAction::make()->label('استرجاع المحدد'),
                ]),
            ])
            ->emptyStateHeading('لسه مفيش طلبات')
            ->emptyStateDescription('أول ما عميل يطلب من المتجر، الطلب هيظهر هنا وهيوصلك إشعار.');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class])
            ->with(['items.variant.product.images', 'governorate']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }

    /** Raw state for the current repeater item (avoids broken sibling $get in some Filament contexts). */
    protected static function itemState(Forms\Components\Component $component): array
    {
        $container = $component->getContainer();
        $raw = $container->getRawState();
        $statePath = $container->getStatePath();
        $fromLivewire = filled($statePath) ? data_get($component->getLivewire(), $statePath) : null;

        $resolved = null;
        if (is_array($raw) && (array_key_exists('product_id', $raw) || array_key_exists('variant_id', $raw) || array_key_exists('price', $raw))) {
            $resolved = $raw;
        } elseif (is_array($fromLivewire)) {
            $resolved = $fromLivewire;
        } else {
            $parent = $container->getParentComponent();
            if ($parent) {
                $parentRaw = $parent->getContainer()->getRawState();
                if (is_array($parentRaw) && (array_key_exists('product_id', $parentRaw) || array_key_exists('price', $parentRaw))) {
                    $resolved = $parentRaw;
                } else {
                    $parentPath = $parent->getContainer()->getStatePath();
                    $fromParent = filled($parentPath) ? data_get($component->getLivewire(), $parentPath) : null;
                    if (is_array($fromParent)) {
                        $resolved = $fromParent;
                    }
                }
            }
        }

        return $resolved ?? (is_array($raw) ? $raw : []);
    }

    /** Strip UI-only repeater keys before persisting order items. */
    protected static function sanitizeItemData(array $data): array
    {
        $isCustom = ($data['kind'] ?? null) === 'custom';

        unset(
            $data['kind'],
            $data['product_id'],
            $data['weight_pick'],
            $data['grams'],
            $data['custom_qty'],
            $data['offer_pick'],
            $data['thumb'],
            $data['product_price_hint'],
            $data['price_hint'],
            $data['line_preview'],
            $data['variant_note'],
        );

        $data['qty'] = max(1, (int) ($data['qty'] ?? 1));
        $data['price'] = (int) ($data['price'] ?? 0);
        $data['line_total'] = (int) ($data['line_total'] ?? ($data['price'] * $data['qty']));
        $data['product_name'] = trim((string) ($data['product_name'] ?? '')) ?: 'صنف مخصص';
        $data['variant_name'] = trim((string) ($data['variant_name'] ?? '')) ?: ($isCustom ? 'صنف مخصص' : '');

        if ($isCustom || blank($data['variant_id'] ?? null)) {
            $data['variant_id'] = null;
        }

        return $data;
    }

    /** Restore UI-only fields when editing an existing line. */
    protected static function hydrateItemUiState(Set $set, Get $get): void
    {
        $variantId = $get('variant_id');
        if (! $variantId) {
            if (filled($get('product_name'))) {
                $set('kind', 'custom');
            }

            return;
        }

        $variant = Variant::with('product')->find($variantId);
        if (! $variant) {
            if (filled($get('product_name'))) {
                $set('kind', 'custom');
            }

            return;
        }

        if ($variant->is_offer) {
            $set('kind', 'offer');
            $set('offer_pick', (string) $variant->id);

            return;
        }

        $set('kind', 'product');
        $set('product_id', (string) $variant->product_id);

        $savedName = trim((string) ($get('variant_name') ?? ''));
        if ($savedName !== '' && $savedName !== $variant->name && preg_match('/(\d+)\s*جرام/u', $savedName, $m)) {
            $grams = (int) $m[1];
            if ($grams >= 1000 && $grams % 1000 === 0) {
                $set('weight_pick', 'kg');
                $set('custom_qty', $grams / 1000);
            } else {
                $set('weight_pick', 'g');
                $set('custom_qty', $grams);
            }
            $set('grams', $grams);

            return;
        }

        $set('weight_pick', (string) $variant->id);
    }

    /** Keep custom line totals in sync when typing name/price/qty. */
    protected static function applyCustomItem(Set $set, Get $get): void
    {
        if (($get('kind') ?? '') !== 'custom') {
            return;
        }

        $set('variant_id', null);
        if (blank($get('variant_name'))) {
            $set('variant_name', 'صنف مخصص');
        }

        $qty = max(1, (int) ($get('qty') ?? 1));
        $price = (int) ($get('price') ?? 0);
        $set('qty', $qty);
        $set('line_total', $price * $qty);
    }

    /** @return array<string, string> */
    protected static function weightPickOptions(int $productId): array
    {
        $product = Product::with('activeVariants')->find($productId);
        if (! $product) {
            return [];
        }

        $options = [];
        foreach ($product->activeVariants as $variant) {
            if ($variant->is_offer || ! $variant->buyable) {
                continue;
            }
            $options[(string) $variant->id] = $variant->name.' · '.money($variant->price);
        }

        if (static::gramUnitPrice($product)) {
            $options['g'] = '✏️ كمية بالجرام…';
            $options['kg'] = '✏️ كمية بالكيلو…';
        }

        return $options;
    }

    protected static function gramUnitPrice(?Product $product): ?float
    {
        if (! $product) {
            return null;
        }

        $sale = $product->discount_price_per_gram ?: $product->price_per_gram;

        return $sale ? (float) $sale : null;
    }

    protected static function applyPackVariant(Set $set, Variant $variant, int $qty = 1): void
    {
        $qty = max(1, $qty);
        $price = (int) ($variant->price ?? 0);

        $set('variant_id', $variant->id);
        $set('product_name', $variant->product?->name);
        $set('variant_name', $variant->name);
        $set('price', $price);
        $set('qty', $qty);
        $set('line_total', $price * $qty);
        $set('grams', null);
        $set('custom_qty', null);
    }

    protected static function applyCustomAmount(Set $set, Get $get): void
    {
        $product = Product::with('activeVariants')->find($get('product_id'));
        if (! $product) {
            return;
        }

        $mode = $get('weight_pick') === 'kg' ? 'kg' : 'g';
        $raw = (float) ($get('custom_qty') ?: ($mode === 'kg' ? 1 : 100));
        $grams = $mode === 'kg'
            ? max(1, (int) round($raw * 1000))
            : max(1, (int) round($raw));

        $ppg = static::gramUnitPrice($product) ?? 0;
        $linePrice = (int) round($ppg * $grams);
        $anchor = $product->default_variant;

        $set('weight_pick', $mode);
        $set('custom_qty', $mode === 'kg' ? round($grams / 1000, 3) : $grams);
        $set('grams', $grams);
        $set('variant_id', $anchor?->id);
        $set('product_name', $product->name);
        $set('variant_name', $grams >= 1000 && $grams % 1000 === 0
            ? ($grams / 1000).' كيلو'
            : $grams.' جرام');
        $set('price', $linePrice);
        $set('qty', 1);
        $set('line_total', $linePrice);
    }

    protected static function recalcLine(Set $set, Get $get): void
    {
        $byWeight = ($get('kind') ?? 'product') !== 'custom'
            && in_array($get('weight_pick'), ['g', 'kg', 'custom'], true);
        $qty = $byWeight ? 1 : max(1, (int) $get('qty'));
        if ($byWeight) {
            $set('qty', 1);
        }
        if (($get('kind') ?? '') === 'custom') {
            $set('variant_id', null);
            if (blank($get('variant_name'))) {
                $set('variant_name', 'صنف مخصص');
            }
        }
        $set('line_total', (int) $get('price') * $qty);
    }

    /** @return array<string, string> */
    public static function cancelReasons(): array
    {
        $reasons = [
            'العميل مش بيرد',
            'رقم غلط',
            'غير رأيه',
            'السعر',
            'التوصيل بعيد / غالي',
            'طلب مكرر',
            'أخرى',
        ];

        return array_combine($reasons, $reasons);
    }

    /** @return array<string, string> */
    public static function returnReasons(): array
    {
        $reasons = [
            'رفض الاستلام',
            'منتج تالف',
            'طلب غلط',
            'العميل رجّع',
            'أخرى',
        ];

        return array_combine($reasons, $reasons);
    }
}
