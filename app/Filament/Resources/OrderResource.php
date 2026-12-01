<?php

namespace App\Filament\Resources;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource\Pages;
use App\Filament\Resources\OrderResource\Widgets\OrderStatsOverview;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Variant;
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
use Illuminate\Support\HtmlString;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationGroup = 'المبيعات';

    protected static ?string $modelLabel = 'طلب';

    protected static ?string $pluralModelLabel = 'الطلبات';

    protected static ?int $navigationSort = 1;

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
        return $form->columns(3)->schema([
            Forms\Components\View::make('filament.orders.header')
                ->viewData(fn (?Order $record): array => ['order' => $record])
                ->columnSpanFull()
                ->visible(fn (?Order $record) => filled($record)),

            Forms\Components\Group::make()->columnSpan(2)->schema([
                Forms\Components\Section::make('المنتجات')
                    ->description('جدول فاتورة — اختَر المنتج والسعر والكمية تتظبط لوحدها')
                    ->schema([
                        Forms\Components\Repeater::make('items')
                            ->label('')
                            ->relationship()
                            ->addActionLabel('أضف منتج')
                            ->defaultItems(1)
                            ->collapsible(false)
                            ->itemLabel(fn (array $state): ?string => trim(($state['product_name'] ?? '').' '.($state['variant_name'] ?? '')) ?: null)
                            ->schema([
                                Forms\Components\Group::make()->columns(12)->schema([
                                    Forms\Components\ViewField::make('thumb')
                                        ->label('')
                                        ->view('filament.orders.item-thumb')
                                        ->viewData(fn (Get $get): array => [
                                            'variant_id' => $get('variant_id'),
                                            'product_name' => $get('product_name'),
                                        ])
                                        ->dehydrated(false)
                                        ->columnSpan(1),

                                    Forms\Components\Select::make('variant_id')
                                        ->label('المنتج / العرض')
                                        ->columnSpan(5)
                                        ->required()
                                        ->searchable()
                                        ->preload()
                                        ->allowHtml()
                                        ->options(fn () => static::variantOptions())
                                        ->getOptionLabelUsing(fn ($value) => static::variantOptionLabel($value))
                                        ->live()
                                        ->afterStateUpdated(function (Set $set, Get $get, ?string $state) {
                                            if ($v = Variant::with('product')->find($state)) {
                                                $set('product_name', $v->product->name);
                                                $set('variant_name', $v->name);
                                                $set('price', $v->price);
                                                $set('line_total', (int) $v->price * max(1, (int) $get('qty')));
                                            }
                                        }),

                                    Forms\Components\TextInput::make('price')
                                        ->label('سعر الوحدة')
                                        ->numeric()
                                        ->required()
                                        ->suffix('ج')
                                        ->minValue(0)
                                        ->live(debounce: 300)
                                        ->extraFieldWrapperAttributes(['class' => 'fi-sanad-price'])
                                        ->extraInputAttributes(['class' => 'tabular-nums', 'inputmode' => 'numeric'])
                                        ->columnSpan(2)
                                        ->afterStateUpdated(fn (Set $set, Get $get) => $set(
                                            'line_total',
                                            (int) $get('price') * max(1, (int) $get('qty'))
                                        )),

                                    Forms\Components\TextInput::make('qty')
                                        ->label('الكمية')
                                        ->key(fn (Forms\Components\TextInput $component) => $component->getStatePath())
                                        ->numeric()
                                        ->default(1)
                                        ->minValue(1)
                                        ->required()
                                        ->live(debounce: 200)
                                        ->extraFieldWrapperAttributes(['class' => 'fi-sanad-qty'])
                                        ->extraInputAttributes(['class' => 'tabular-nums', 'inputmode' => 'numeric'])
                                        ->columnSpan(2)
                                        ->prefixAction(
                                            Forms\Components\Actions\Action::make('qty_dec')
                                                ->icon('heroicon-m-minus')
                                                ->action(function (Set $set, Get $get) {
                                                    $qty = max(1, ((int) $get('qty')) - 1);
                                                    $set('qty', $qty);
                                                    $set('line_total', (int) $get('price') * $qty);
                                                })
                                        )
                                        ->suffixAction(
                                            Forms\Components\Actions\Action::make('qty_inc')
                                                ->icon('heroicon-m-plus')
                                                ->action(function (Set $set, Get $get) {
                                                    $qty = ((int) $get('qty')) + 1;
                                                    $set('qty', $qty);
                                                    $set('line_total', (int) $get('price') * $qty);
                                                })
                                        )
                                        ->afterStateUpdated(fn (Set $set, Get $get) => $set(
                                            'line_total',
                                            (int) $get('price') * max(1, (int) $get('qty'))
                                        )),

                                    Forms\Components\Placeholder::make('line_preview')
                                        ->label('الإجمالي')
                                        ->content(fn (Get $get) => money((int) $get('price') * max(1, (int) $get('qty'))))
                                        ->extraAttributes(['class' => 'font-bold text-base tabular-nums'])
                                        ->columnSpan(2),

                                    Forms\Components\Placeholder::make('variant_note')
                                        ->label('')
                                        ->content(function (Get $get) {
                                            $note = Variant::find($get('variant_id'))?->note;
                                            $chip = $get('variant_name');

                                            return new HtmlString(
                                                ($chip ? '<span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700 dark:bg-white/10 dark:text-gray-200">'.e($chip).'</span> ' : '')
                                                .($note ? '<span class="text-xs text-gray-500">'.e($note).'</span>' : '')
                                            );
                                        })
                                        ->columnSpanFull(),

                                    Forms\Components\Hidden::make('product_name'),
                                    Forms\Components\Hidden::make('variant_name'),
                                    Forms\Components\Hidden::make('line_total'),
                                ]),
                            ]),

                        Forms\Components\TextInput::make('shipping_fee')
                            ->label('الشحن')
                            ->numeric()
                            ->suffix('ج')
                            ->default(0)
                            ->live(debounce: 300)
                            ->extraFieldWrapperAttributes(['class' => 'fi-sanad-price'])
                            ->helperText('بيتملّا من المحافظة، وتقدر تعدّله'),

                        Forms\Components\ViewField::make('totals_box')
                            ->label('')
                            ->view('filament.orders.totals')
                            ->viewData(fn (Get $get): array => [
                                'items' => $get('items') ?? [],
                                'shipping_fee' => (int) ($get('shipping_fee') ?? 0),
                            ])
                            ->dehydrated(false),
                    ]),

                Forms\Components\Section::make('بيانات العميل')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('customer_name')->label('الاسم')->required(),
                        Forms\Components\TextInput::make('phone')
                            ->label('الموبايل')
                            ->key('order-phone')
                            ->tel()
                            ->required()
                            ->regex('/^01[0125][0-9]{8}$/')
                            ->suffixActions([
                                Forms\Components\Actions\Action::make('copy_phone')
                                    ->icon('heroicon-m-clipboard')
                                    ->tooltip('نسخ')
                                    ->action(function (Get $get) {
                                        Notification::make()->title('اتنسخ: '.$get('phone'))->success()->send();
                                    })
                                    ->extraAttributes(fn (Get $get) => [
                                        'x-on:click' => 'window.navigator.clipboard.writeText('.json_encode((string) $get('phone')).')',
                                    ]),
                                Forms\Components\Actions\Action::make('call_phone')
                                    ->icon('heroicon-m-phone')
                                    ->tooltip('اتصال')
                                    ->url(fn (Get $get) => $get('phone') ? 'tel:'.$get('phone') : null),
                                Forms\Components\Actions\Action::make('wa_phone')
                                    ->icon('heroicon-m-chat-bubble-left-right')
                                    ->tooltip('واتساب')
                                    ->url(fn (Get $get) => $get('phone')
                                        ? 'https://wa.me/2'.ltrim(preg_replace('/\D/', '', (string) $get('phone')), '+')
                                        : null, shouldOpenInNewTab: true),
                            ]),
                        Forms\Components\Select::make('governorate_id')
                            ->label('المحافظة')
                            ->relationship('governorate', 'name')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(fn (Set $set, ?string $state) => $set(
                                'shipping_fee',
                                Governorate::find($state)?->shipping_fee ?? 0
                            )),
                        Forms\Components\TextInput::make('area')->label('المنطقة'),
                        Forms\Components\TextInput::make('address')->label('العنوان')->columnSpanFull(),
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
                        ->inline()
                        ->grouped()
                        ->columns(2),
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
                    ->fontFamily('mono'),
                Tables\Columns\TextColumn::make('customer_name')
                    ->label('العميل')
                    ->searchable()
                    ->description(fn (Order $r) => $r->phone),
                Tables\Columns\TextColumn::make('governorate.name')
                    ->label('المحافظة')
                    ->toggleable(),
                Tables\Columns\ViewColumn::make('items_summary')
                    ->label('المنتجات')
                    ->view('filament.orders.list-items'),
                Tables\Columns\TextColumn::make('total')
                    ->label('الإجمالي')
                    ->formatStateUsing(fn ($state) => money((int) $state))
                    ->sortable()
                    ->weight('bold')
                    ->alignEnd()
                    ->extraAttributes(['class' => 'tabular-nums'])
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->label('المجموع')->formatStateUsing(fn ($state) => money((int) $state))),
                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('من')
                    ->since()
                    ->sortable()
                    ->tooltip(fn (Order $r) => $r->created_at?->translatedFormat('Y/m/d · h:i A')),
                Tables\Columns\TextColumn::make('source')
                    ->label('المصدر')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state) => $state === 'quick' ? 'طلب سريع' : 'السلة')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label('الحالة')->options(OrderStatus::class)->multiple(),
                Tables\Filters\SelectFilter::make('governorate_id')
                    ->label('المحافظة')
                    ->options(fn () => Governorate::orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->query(fn (Builder $q, array $data) => $q->when($data['value'] ?? null, fn ($q, $v) => $q->where('governorate_id', $v))),
                Tables\Filters\SelectFilter::make('source')
                    ->label('المصدر')
                    ->options(['quick' => 'طلب سريع', 'checkout' => 'السلة']),
                Tables\Filters\Filter::make('created_at')
                    ->label('التاريخ')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('من'),
                        Forms\Components\DatePicker::make('to')->label('إلى'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
                        ->when($data['to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))),
            ])
            ->actions([
                Tables\Actions\Action::make('wa_card')->label('')->tooltip('واتساب + صورة الطلب')->icon('heroicon-o-photo')->color('success')
                    ->modalHeading(fn (Order $r) => 'رسالة واتساب - طلب '.$r->code)
                    ->modalDescription('الرسالة بتتغيّر حسب حالة الطلب الحالية')
                    ->modalContent(fn (Order $r) => view('filament.orders.wa-card', ['order' => $r]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('إغلاق'),
                Tables\Actions\Action::make('wa')->label('')->tooltip('واتساب نص')->icon('heroicon-o-chat-bubble-left-right')->color('gray')
                    ->url(fn (Order $r) => $r->whatsapp_url, shouldOpenInNewTab: true),
                Tables\Actions\Action::make('call')->label('')->tooltip('اتصال')->icon('heroicon-o-phone')->color('gray')
                    ->url(fn (Order $r) => 'tel:'.$r->phone),
                Tables\Actions\Action::make('next_status')
                    ->label('')
                    ->tooltip(fn (Order $r) => ($n = $r->status->next()) ? 'التالي: '.$n->label() : 'مفيش خطوة تالية')
                    ->icon(fn (Order $r) => $r->status->next()?->icon() ?? 'heroicon-o-check')
                    ->color(fn (Order $r) => $r->status->next()?->color() ?? 'gray')
                    ->visible(fn (Order $r) => (bool) $r->status->next())
                    ->requiresConfirmation()
                    ->modalHeading(fn (Order $r) => 'تأكيد: '.$r->status->next()?->label())
                    ->action(function (Order $r) {
                        $next = $r->status->next();
                        if (! $next) {
                            return;
                        }
                        $r->update(['status' => $next]);
                        Notification::make()->title("الطلب {$r->code}: {$next->label()}")->success()->send();
                    }),
                Tables\Actions\Action::make('invoice')
                    ->label('')
                    ->tooltip('الفاتورة')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (Order $r) => route('filament.admin.orders.invoice', $r), shouldOpenInNewTab: true),
                Tables\Actions\EditAction::make()->label(''),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('status')->label('غيّر الحالة')->icon('heroicon-o-arrow-path')
                        ->form([Forms\Components\Select::make('status')->label('الحالة')->options(OrderStatus::class)->required()])
                        ->action(fn (Collection $records, array $data) => $records->each->update(['status' => $data['status']]))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('print_invoices')
                        ->label('طباعة الفواتير')
                        ->icon('heroicon-o-printer')
                        ->action(function (Collection $records) {
                            $ids = $records->pluck('id')->implode(',');

                            return redirect()->to(route('filament.admin.orders.invoices', ['ids' => $ids]));
                        }),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('لسه مفيش طلبات')
            ->emptyStateDescription('أول ما عميل يطلب من المتجر، الطلب هيظهر هنا وهيوصلك إشعار.');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['items.variant.product.images', 'governorate']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }

    /** @return array<int|string, string> */
    protected static function variantOptions(): array
    {
        return Variant::query()
            ->with(['product.images'])
            ->whereNotNull('price')
            ->where('is_active', true)
            ->orderBy('product_id')
            ->orderBy('sort')
            ->get()
            ->mapWithKeys(fn (Variant $v) => [$v->id => static::variantOptionHtml($v)])
            ->all();
    }

    protected static function variantOptionLabel(mixed $value): ?string
    {
        $v = Variant::with(['product.images'])->find($value);

        return $v ? strip_tags(static::variantOptionHtml($v)) : null;
    }

    protected static function variantOptionHtml(Variant $v): string
    {
        $img = $v->image_url;
        $imgHtml = $img
            ? '<img src="'.e($img).'" alt="" class="h-8 w-8 rounded-md object-cover" loading="lazy">'
            : '<span class="grid h-8 w-8 place-items-center rounded-md bg-gray-100 text-[10px] text-gray-400">—</span>';

        return '<span class="flex items-center gap-2">'
            .$imgHtml
            .'<span class="flex flex-col leading-tight">'
            .'<span class="font-semibold">'.e($v->label).'</span>'
            .'<span class="text-xs text-gray-500 tabular-nums">'.e(money($v->price)).($v->note ? ' · '.e($v->note) : '').'</span>'
            .'</span></span>';
    }
}
