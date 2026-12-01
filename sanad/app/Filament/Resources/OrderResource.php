<?php

namespace App\Filament\Resources;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource\Pages;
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

    public static function form(Form $form): Form
    {
        return $form->columns(3)->schema([
            Forms\Components\Group::make()->columnSpan(2)->schema([
                Forms\Components\Section::make('المنتجات')->schema([
                    Forms\Components\Repeater::make('items')->label('')->relationship()
                        ->addActionLabel('أضف منتج')->columns(6)->defaultItems(1)
                        ->schema([
                            Forms\Components\Select::make('variant_id')->label('المنتج / العرض')->columnSpan(3)->required()->searchable()->preload()
                                ->options(fn () => Variant::with('product')->whereNotNull('price')->get()->mapWithKeys(fn ($v) => [$v->id => $v->label.' · '.$v->price.' ج']))
                                ->live()
                                ->afterStateUpdated(function (Set $set, ?string $state) {
                                    if ($v = Variant::with('product')->find($state)) {
                                        $set('product_name', $v->product->name);
                                        $set('variant_name', $v->name);
                                        $set('price', $v->price);
                                    }
                                }),
                            Forms\Components\TextInput::make('price')->label('السعر')->numeric()->required()->suffix('ج'),
                            Forms\Components\TextInput::make('qty')->label('الكمية')->numeric()->default(1)->minValue(1)->required(),
                            Forms\Components\Placeholder::make('line')->label('الإجمالي')->content(fn (Get $get) => ((int) $get('price') * (int) $get('qty')).' ج'),
                            Forms\Components\Hidden::make('product_name'),
                            Forms\Components\Hidden::make('variant_name'),
                        ]),
                ]),
                Forms\Components\Section::make('بيانات العميل')->columns(2)->schema([
                    Forms\Components\TextInput::make('customer_name')->label('الاسم')->required(),
                    Forms\Components\TextInput::make('phone')->label('الموبايل')->tel()->required()->regex('/^01[0125][0-9]{8}$/'),
                    Forms\Components\Select::make('governorate_id')->label('المحافظة')->relationship('governorate', 'name')->searchable()->preload()->live()
                        ->afterStateUpdated(fn (Set $set, ?string $state) => $set('shipping_fee', Governorate::find($state)?->shipping_fee ?? 0)),
                    Forms\Components\TextInput::make('area')->label('المنطقة'),
                    Forms\Components\TextInput::make('address')->label('العنوان')->columnSpanFull(),
                    Forms\Components\Textarea::make('notes')->label('ملاحظات العميل')->rows(2)->columnSpanFull(),
                ]),
            ]),
            Forms\Components\Group::make()->schema([
                Forms\Components\Section::make('الحالة')->schema([
                    Forms\Components\ToggleButtons::make('status')->label('')->options(OrderStatus::class)->default(OrderStatus::New)->required()->inline()->columns(2),
                    Forms\Components\TextInput::make('shipping_fee')->label('الشحن')->numeric()->suffix('ج')->default(0),
                    Forms\Components\Placeholder::make('total')->label('الإجمالي')
                        ->content(fn (?Order $record) => $record ? number_format($record->total).' ج' : 'بيتحسب بعد الحفظ'),
                    Forms\Components\Textarea::make('admin_notes')->label('ملاحظات داخلية')->rows(3)->placeholder('اتكلم معاه الساعة 5، عايز يستلم بالليل…'),
                ]),
                Forms\Components\Section::make('معلومات')->collapsed()->schema([
                    Forms\Components\Placeholder::make('code')->label('رقم الطلب')->content(fn (?Order $r) => $r?->code ?? '—'),
                    Forms\Components\Placeholder::make('source')->label('المصدر')->content(fn (?Order $r) => $r ? ($r->source === 'quick' ? 'طلب سريع' : 'السلة').($r->utm_source ? ' · '.$r->utm_source : '') : '—'),
                    Forms\Components\Placeholder::make('created_at')->label('وقت الطلب')->content(fn (?Order $r) => $r?->created_at?->translatedFormat('Y/m/d · h:i A') ?? '—'),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll('30s')
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('رقم')->searchable()->copyable()->weight('bold')->fontFamily('mono'),
                Tables\Columns\TextColumn::make('created_at')->label('من')->since()->sortable()->tooltip(fn (Order $r) => $r->created_at->translatedFormat('Y/m/d · h:i A')),
                Tables\Columns\TextColumn::make('customer_name')->label('العميل')->searchable()
                    ->description(fn (Order $r) => $r->governorate?->name),
                Tables\Columns\TextColumn::make('phone')->label('الموبايل')->searchable()->copyable()->copyMessage('اتنسخ'),
                Tables\Columns\TextColumn::make('items_summary')->label('المنتجات')->state(fn (Order $r) => $r->items->map(fn ($i) => $i->product_name.' × '.$i->qty)->implode('، '))->limit(40)->wrap(),
                Tables\Columns\TextColumn::make('total')->label('الإجمالي')->formatStateUsing(fn ($state) => number_format((int) $state).' ج')->sortable()->weight('bold')
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->label('المجموع')->suffix(' ج')),
                Tables\Columns\TextColumn::make('status')->label('الحالة')->badge(),
                Tables\Columns\TextColumn::make('source')->label('المصدر')->badge()->color('gray')
                    ->formatStateUsing(fn (string $state) => $state === 'quick' ? 'سريع' : 'سلة')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label('الحالة')->options(OrderStatus::class)->multiple(),
                Tables\Filters\SelectFilter::make('governorate_id')->label('المحافظة')->options(fn () => Governorate::orderBy('name')->pluck('name', 'id'))->searchable()
                    ->query(fn (Builder $q, array $data) => $q->when($data['value'] ?? null, fn ($q, $v) => $q->where('governorate_id', $v))),
                Tables\Filters\SelectFilter::make('source')->label('المصدر')->options(['quick' => 'طلب سريع', 'checkout' => 'السلة']),
                Tables\Filters\Filter::make('created_at')->label('التاريخ')
                    ->form([Forms\Components\DatePicker::make('from')->label('من'), Forms\Components\DatePicker::make('to')->label('إلى')])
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
                Tables\Actions\Action::make('wa')->label('')->tooltip('رسالة واتساب (نص)')->icon('heroicon-o-chat-bubble-left-right')->color('gray')
                    ->url(fn (Order $r) => $r->whatsapp_url, shouldOpenInNewTab: true),
                Tables\Actions\Action::make('call')->label('')->tooltip('اتصال')->icon('heroicon-o-phone')->color('gray')
                    ->url(fn (Order $r) => 'tel:'.$r->phone),
                Tables\Actions\ActionGroup::make([
                    ...collect([OrderStatus::Confirmed, OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Cancelled, OrderStatus::Returned])
                        ->map(fn (OrderStatus $s) => Tables\Actions\Action::make('to_'.$s->value)->label($s->getLabel())->icon($s->getIcon())->color($s->getColor())
                            ->hidden(fn (Order $r) => $r->status === $s)
                            ->requiresConfirmation(in_array($s, [OrderStatus::Cancelled, OrderStatus::Returned]))
                            ->action(function (Order $r) use ($s) {
                                $r->update(['status' => $s]);
                                Notification::make()->title("الطلب {$r->code}: {$s->getLabel()}")->success()->send();
                            }))->all(),
                ])->label('الحالة')->icon('heroicon-m-arrow-path')->button()->size('sm'),
                Tables\Actions\EditAction::make()->label(''),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('status')->label('غيّر الحالة')->icon('heroicon-o-arrow-path')
                        ->form([Forms\Components\Select::make('status')->label('الحالة')->options(OrderStatus::class)->required()])
                        ->action(fn (Collection $records, array $data) => $records->each->update(['status' => $data['status']]))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('لسه مفيش طلبات')
            ->emptyStateDescription('أول ما عميل يطلب من المتجر، الطلب هيظهر هنا وهيوصلك إشعار.');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['items', 'governorate']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
