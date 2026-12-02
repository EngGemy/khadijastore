<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerResource\Pages;
use App\Models\Customer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'المبيعات';

    protected static ?string $modelLabel = 'عميل';

    protected static ?string $pluralModelLabel = 'العملاء';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('الاسم')->required(),
            Forms\Components\Select::make('country_code')
                ->label('الدولة')
                ->options(fn () => country_options())
                ->default('EG')
                ->required()
                ->searchable()
                ->live(),
            Forms\Components\TextInput::make('phone')
                ->label('الموبايل')
                ->tel()
                ->required()
                ->prefix(fn (Get $get) => '00'.(country_dial($get('country_code') ?: 'EG') ?: ''))
                ->placeholder(fn (Get $get) => ($get('country_code') ?: 'EG') === 'EG' ? '010xxxxxxxx' : 'رقم الموبايل')
                ->helperText(fn (Get $get) => ($get('country_code') ?: 'EG') === 'EG'
                    ? 'الأساس مصر — يتخزن 00201xxxxxxxxx'
                    : 'رقم دولي حسب الدولة المختارة')
                ->dehydrateStateUsing(fn (?string $state, Get $get) => normalize_phone($state, $get('country_code') ?: 'EG') ?? $state)
                ->formatStateUsing(fn (?string $state, Get $get) => phone_display_local($state, $get('country_code') ?: 'EG') ?? $state)
                ->rule(fn (Get $get) => function (string $attribute, $value, $fail) use ($get) {
                    if (! normalize_phone((string) $value, $get('country_code') ?: 'EG')) {
                        $fail(($get('country_code') ?: 'EG') === 'EG'
                            ? 'رقم الموبايل لازم يكون مصري صحيح (010/011/012/015)'
                            : 'رقم الموبايل غير صالح');
                    }
                })
                ->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('phone_alt')
                ->label('رقم آخر')
                ->tel()
                ->prefix(fn (Get $get) => '00'.(country_dial($get('country_code') ?: 'EG') ?: ''))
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
                ->prefix(fn (Get $get) => '00'.(country_dial($get('country_code') ?: 'EG') ?: ''))
                ->placeholder('اختياري — لو مختلف عن الموبايل')
                ->helperText('لو فاضي بنستخدم رقم الموبايل الأساسي')
                ->dehydrateStateUsing(fn (?string $state, Get $get) => filled($state)
                    ? (normalize_phone($state, $get('country_code') ?: 'EG') ?? $state)
                    : null)
                ->formatStateUsing(fn (?string $state, Get $get) => filled($state)
                    ? (phone_display_local($state, $get('country_code') ?: 'EG') ?? $state)
                    : null),
            Forms\Components\Select::make('governorate_id')
                ->label('المحافظة')
                ->relationship('governorate', 'name')
                ->searchable()
                ->preload()
                ->visible(fn (Get $get) => ($get('country_code') ?: 'EG') === 'EG'),
            Forms\Components\TextInput::make('area')->label('المنطقة'),
            Forms\Components\TextInput::make('address')->label('العنوان')->columnSpanFull(),
            Forms\Components\Textarea::make('notes')->label('ملاحظات')->rows(3)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('last_ordered_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('العميل')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('country_code')
                    ->label('الدولة')
                    ->formatStateUsing(fn (?string $state) => country_options()[$state ?? 'EG'] ?? ($state ?: 'EG'))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('phone')
                    ->label('الموبايل')
                    ->searchable()
                    ->copyable()
                    ->description(fn (Customer $r) => phone_display_local($r->phone, $r->country_code ?: 'EG')),
                Tables\Columns\TextColumn::make('phone_alt')
                    ->label('رقم آخر')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('whatsapp')
                    ->label('واتساب')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('governorate.name')->label('المحافظة')->toggleable(),
                Tables\Columns\TextColumn::make('orders_count')->label('الطلبات')->sortable()->alignCenter(),
                Tables\Columns\TextColumn::make('last_ordered_at')->label('آخر طلب')->since()->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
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
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageCustomers::route('/'),
        ];
    }
}
