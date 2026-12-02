<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerResource\Pages;
use App\Models\Customer;
use Filament\Forms;
use Filament\Forms\Form;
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
            Forms\Components\TextInput::make('phone')
                ->label('الموبايل')
                ->tel()
                ->required()
                ->prefix('002')
                ->helperText('يتخزن بالصيغة الدولية المصرية: 00201xxxxxxxxx')
                ->dehydrateStateUsing(fn (?string $state) => normalize_eg_phone($state) ?? $state)
                ->formatStateUsing(fn (?string $state) => eg_phone_local($state) ?? $state)
                ->unique(ignoreRecord: true),
            Forms\Components\Select::make('governorate_id')
                ->label('المحافظة')
                ->relationship('governorate', 'name')
                ->searchable()
                ->preload(),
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
                Tables\Columns\TextColumn::make('phone')
                    ->label('الموبايل')
                    ->searchable()
                    ->copyable()
                    ->description(fn (Customer $r) => eg_phone_local($r->phone)),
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
                    ->url(fn (Customer $r) => ($wa = eg_phone_wa($r->phone)) ? 'https://wa.me/'.$wa : null, shouldOpenInNewTab: true),
                Tables\Actions\Action::make('call')
                    ->label('')
                    ->tooltip('اتصال')
                    ->icon('heroicon-o-phone')
                    ->url(fn (Customer $r) => ($local = eg_phone_local($r->phone)) ? 'tel:'.$local : 'tel:'.$r->phone),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageCustomers::route('/'),
        ];
    }
}
