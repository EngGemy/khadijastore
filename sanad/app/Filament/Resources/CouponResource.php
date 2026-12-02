<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CouponResource\Pages;
use App\Models\Coupon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CouponResource extends Resource
{
    protected static ?string $model = Coupon::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $navigationGroup = 'المبيعات';

    protected static ?string $modelLabel = 'كوبون';

    protected static ?string $pluralModelLabel = 'كوبونات الخصم';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('code')
                ->label('الكود')
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(40)
                ->dehydrateStateUsing(fn (?string $state) => Coupon::normalizeCode($state))
                ->extraInputAttributes(['style' => 'text-transform:uppercase', 'dir' => 'ltr']),
            Forms\Components\Select::make('type')
                ->label('النوع')
                ->options(['percent' => 'نسبة %', 'fixed' => 'مبلغ ثابت'])
                ->default('percent')
                ->required()
                ->live(),
            Forms\Components\TextInput::make('value')
                ->label(fn (Get $get) => $get('type') === 'fixed' ? 'قيمة الخصم' : 'نسبة الخصم')
                ->numeric()
                ->required()
                ->minValue(1)
                ->maxValue(fn (Get $get) => $get('type') === 'percent' ? 100 : null)
                ->suffix(fn (Get $get) => $get('type') === 'fixed' ? 'ج' : '%'),
            Forms\Components\TextInput::make('min_subtotal')
                ->label('حد أدنى للطلب')
                ->numeric()
                ->suffix('ج')
                ->helperText('اختياري'),
            Forms\Components\TextInput::make('max_discount')
                ->label('سقف الخصم')
                ->numeric()
                ->suffix('ج')
                ->visible(fn (Get $get) => $get('type') === 'percent')
                ->helperText('للنسب المئوية فقط'),
            Forms\Components\TextInput::make('usage_limit')
                ->label('حد الاستخدام')
                ->numeric()
                ->minValue(1)
                ->helperText('فاضي = بدون حد'),
            Forms\Components\DateTimePicker::make('starts_at')->label('يبدأ')->native(false),
            Forms\Components\DateTimePicker::make('ends_at')->label('ينتهي')->native(false),
            Forms\Components\Toggle::make('is_active')->label('مفعّل')->default(true),
            Forms\Components\TextInput::make('note')->label('ملاحظة داخلية')->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('الكود')->searchable()->copyable()->weight('bold')->fontFamily('mono'),
                Tables\Columns\TextColumn::make('type')->label('النوع')->formatStateUsing(fn (Coupon $r) => $r->typeLabel())->badge(),
                Tables\Columns\TextColumn::make('value')
                    ->label('القيمة')
                    ->formatStateUsing(fn ($state, Coupon $r) => $r->type === 'fixed' ? money((int) $state) : $state.'%'),
                Tables\Columns\TextColumn::make('used_count')
                    ->label('استخدام')
                    ->formatStateUsing(fn ($state, Coupon $r) => $r->usage_limit
                        ? $state.' / '.$r->usage_limit
                        : (string) $state),
                Tables\Columns\IconColumn::make('is_active')->label('مفعّل')->boolean(),
                Tables\Columns\TextColumn::make('ends_at')->label('ينتهي')->since()->placeholder('—')->toggleable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label('مفعّل'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageCoupons::route('/'),
        ];
    }
}
