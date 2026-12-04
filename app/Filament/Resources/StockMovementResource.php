<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockMovementResource\Pages;
use App\Models\StockMovement;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StockMovementResource extends Resource
{
    protected static ?string $model = StockMovement::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static ?string $navigationGroup = 'التشغيل';

    protected static ?string $modelLabel = 'حركة مخزون';

    protected static ?string $pluralModelLabel = 'سجل المخزون';

    protected static ?string $navigationLabel = 'سجل المخزون';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('الوقت')->dateTime('Y-m-d H:i')->sortable(),
                Tables\Columns\TextColumn::make('variant.product.name')
                    ->label('المنتج')
                    ->description(fn (StockMovement $r) => $r->variant?->name)
                    ->searchable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('النوع')
                    ->badge()
                    ->formatStateUsing(fn ($state, StockMovement $r) => $r->typeLabel())
                    ->color(fn (StockMovement $r) => match ($r->type) {
                        StockMovement::TYPE_DEDUCT => 'danger',
                        StockMovement::TYPE_RESTORE, StockMovement::TYPE_RESTOCK => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('qty_delta')
                    ->label('التغيير')
                    ->formatStateUsing(fn ($state) => ((int) $state > 0 ? '+' : '').$state)
                    ->color(fn ($state) => (int) $state >= 0 ? 'success' : 'danger'),
                Tables\Columns\TextColumn::make('qty_before')->label('قبل')->placeholder('—'),
                Tables\Columns\TextColumn::make('qty_after')->label('بعد')->placeholder('—'),
                Tables\Columns\TextColumn::make('order.code')->label('الطلب')->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('user.name')->label('بواسطة')->placeholder('نظام')->toggleable(),
                Tables\Columns\TextColumn::make('note')->label('ملاحظة')->limit(40)->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('النوع')
                    ->options([
                        StockMovement::TYPE_ADJUST => 'تعديل يدوي',
                        StockMovement::TYPE_DEDUCT => 'خصم طلب',
                        StockMovement::TYPE_RESTORE => 'إرجاع مخزون',
                        StockMovement::TYPE_RESTOCK => 'إضافة كمية',
                    ]),
                Tables\Filters\Filter::make('today')
                    ->label('النهارده')
                    ->query(fn (Builder $q) => $q->whereDate('created_at', today())),
            ])
            ->actions([])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageStockMovements::route('/'),
        ];
    }
}
