<?php

namespace App\Filament\Resources;

use App\Enums\OrderStatus;
use App\Filament\Resources\CustomerResource\Pages;
use App\Filament\Resources\CustomerResource\RelationManagers;
use App\Models\Customer;
use App\Models\Order;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'المبيعات';

    protected static ?string $modelLabel = 'عميل';

    protected static ?string $pluralModelLabel = 'العملاء';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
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
                ->tel()
                ->required()
                ->columnSpanFull()
                ->prefix(fn (Get $get) => '+'.(country_dial($get('country_code') ?: 'EG') ?: ''))
                ->placeholder(fn (Get $get) => ($get('country_code') ?: 'EG') === 'EG' ? '010xxxxxxxx' : '5xxxxxxxx')
                ->extraFieldWrapperAttributes(['class' => 'fi-sanad-phone-main'])
                ->dehydrateStateUsing(function (?string $state, Get $get) {
                    $country = detect_phone_country($state) ?: ($get('country_code') ?: 'EG');

                    return normalize_phone($state, $country) ?? $state;
                })
                ->formatStateUsing(fn (?string $state, Get $get) => phone_display_local($state, $get('country_code') ?: 'EG') ?? $state)
                ->rule(fn (Get $get) => function (string $attribute, $value, $fail) use ($get) {
                    $country = detect_phone_country((string) $value) ?: ($get('country_code') ?: 'EG');
                    if (! normalize_phone((string) $value, $country)) {
                        $fail($country === 'EG'
                            ? 'رقم الموبايل لازم يكون مصري صحيح (010/011/012/015)'
                            : 'رقم الموبايل غير صالح');
                    }
                })
                ->unique(ignoreRecord: true),
            Forms\Components\Fieldset::make('أرقام إضافية')
                ->columns(2)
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
                ->visible(fn (Get $get) => ($get('country_code') ?: 'EG') === 'EG'),
            Forms\Components\TextInput::make('area')->label('المنطقة'),
            Forms\Components\TextInput::make('address')->label('العنوان')->columnSpanFull(),
            Forms\Components\Select::make('tier')
                ->label('الدرجة')
                ->options(Customer::TIERS)
                ->default('regular')
                ->required(),
            Forms\Components\Textarea::make('notes')->label('ملاحظات')->rows(3)->columnSpanFull(),
        ])->columns(['default' => 1, 'md' => 12]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('last_ordered_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('العميل')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('tier')
                    ->label('الدرجة')
                    ->badge()
                    ->formatStateUsing(fn (?string $state, Customer $r) => $r->tierLabel())
                    ->color(fn (?string $state) => match ($state) {
                        'vip' => 'warning',
                        'repeat' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('country_code')
                    ->label('الدولة')
                    ->badge()
                    ->color(fn (?string $state) => ($state ?: 'EG') === 'EG' ? 'gray' : 'warning')
                    ->formatStateUsing(fn (?string $state) => country_options()[$state ?? 'EG'] ?? ($state ?: 'EG')),
                Tables\Columns\TextColumn::make('phone')
                    ->label('الموبايل')
                    ->searchable()
                    ->copyable()
                    ->description(function (Customer $r) {
                        $bits = [phone_display_local($r->phone, $r->country_code ?: 'EG')];
                        if (filled($r->phone_alt)) {
                            $bits[] = 'آخر: '.phone_display_local($r->phone_alt, $r->country_code ?: 'EG');
                        }
                        if (filled($r->whatsapp)) {
                            $bits[] = 'WA: '.phone_display_local($r->whatsapp, $r->country_code ?: 'EG');
                        }

                        return implode(' · ', array_filter($bits));
                    }),
                Tables\Columns\TextColumn::make('governorate.name')->label('المحافظة')->toggleable(),
                Tables\Columns\TextColumn::make('orders_count')->label('الطلبات')->sortable()->alignCenter(),
                Tables\Columns\TextColumn::make('lifetime_value')
                    ->label('قيمة العميل')
                    ->state(fn (Customer $r) => static::lifetimeValue($r))
                    ->formatStateUsing(fn ($state) => money((int) $state))
                    ->alignEnd()
                    ->sortable(query: function (Builder $query, string $direction) {
                        $statuses = "'".implode("','", OrderStatus::counted())."'";

                        return $query->orderByRaw(
                            "(select coalesce(sum(total), 0) from orders
                              where orders.deleted_at is null
                                and orders.status in ({$statuses})
                                and (orders.customer_id = customers.id or orders.phone = customers.phone)
                             ) {$direction}"
                        );
                    }),
                Tables\Columns\TextColumn::make('last_ordered_at')->label('آخر طلب')->since()->sortable(),
            ])
            ->filters([
                Tables\Filters\Filter::make('repeat')
                    ->label('عملاء متكررين (٢+ طلبات)')
                    ->query(fn (Builder $q) => $q->where('orders_count', '>=', 2)),
                Tables\Filters\Filter::make('inactive')
                    ->label('ما طلبوش من شهر')
                    ->query(fn (Builder $q) => $q->where(function (Builder $inner) {
                        $inner->whereNull('last_ordered_at')
                            ->orWhere('last_ordered_at', '<', now()->subMonth());
                    })),
                Tables\Filters\SelectFilter::make('country_code')
                    ->label('الدولة')
                    ->options(fn () => country_options()),
                Tables\Filters\SelectFilter::make('governorate_id')
                    ->label('المحافظة')
                    ->relationship('governorate', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\TrashedFilter::make()->label('المحذوف'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label(''),
                Tables\Actions\Action::make('wa')
                    ->label('')
                    ->tooltip('واتساب')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->url(fn (Customer $r) => ($wa = $r->whatsappDigits()) ? 'https://wa.me/'.$wa : null, shouldOpenInNewTab: true),
                Tables\Actions\Action::make('call')
                    ->label('')
                    ->tooltip('اتصال')
                    ->icon('heroicon-o-phone')
                    ->url(fn (Customer $r) => ($local = phone_display_local($r->phone, $r->country_code ?: 'EG'))
                        ? 'tel:'.$local
                        : 'tel:'.$r->phone),
                Tables\Actions\RestoreAction::make()->label('')->tooltip('استرجاع'),
                Tables\Actions\DeleteAction::make()
                    ->label('')
                    ->tooltip('حذف العميل')
                    ->visible(fn () => auth()->user()?->isAdmin() ?? false)
                    ->modalHeading('حذف العميل')
                    ->modalDescription('الحذف بيتسجل في تقرير الحذف. العميل بيختفي من القائمة.')
                    ->form([
                        Forms\Components\Textarea::make('deletion_reason')
                            ->label('سبب الحذف')
                            ->required()
                            ->minLength(5)
                            ->rows(3),
                    ])
                    ->before(function (array $data) {
                        \App\Services\DeletionAuditor::setReason($data['deletion_reason'] ?? null);
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('delete_logged')
                        ->label('حذف المحدد')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->visible(fn () => auth()->user()?->isAdmin() ?? false)
                        ->requiresConfirmation()
                        ->form([
                            Forms\Components\Textarea::make('deletion_reason')
                                ->label('سبب الحذف')
                                ->required()
                                ->minLength(5)
                                ->rows(3),
                        ])
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records, array $data) {
                            $reason = $data['deletion_reason'] ?? null;
                            $records->each(function (Customer $record) use ($reason) {
                                \App\Services\DeletionAuditor::setReason($reason);
                                $record->delete();
                            });
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\RestoreBulkAction::make()->label('استرجاع المحدد'),
                ]),
            ])
            ->emptyStateHeading('مفيش عملاء لسه')
            ->emptyStateDescription('أول ما يتسجل طلب، العميل هيظهر هنا مع سجل طلباته.')
            ->emptyStateIcon('heroicon-o-user-group');
    }

    public static function lifetimeValue(Customer $customer): int
    {
        return (int) Order::query()
            ->where(fn ($q) => $q->where('customer_id', $customer->id)->orWhere('phone', $customer->phone))
            ->whereIn('status', OrderStatus::counted())
            ->sum('total');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\OrdersRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'phone', 'phone_alt', 'whatsapp'];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomers::route('/'),
            'create' => Pages\CreateCustomer::route('/create'),
            'edit' => Pages\EditCustomer::route('/{record}/edit'),
        ];
    }
}
