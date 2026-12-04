<?php

namespace App\Filament\Pages;

use App\Filament\Resources\StockMovementResource;
use App\Models\StockMovement;
use App\Models\Variant;
use App\Services\Inventory;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InventoryHub extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-cube-transparent';

    protected static ?string $navigationGroup = 'التشغيل';

    protected static ?string $navigationLabel = 'مركز المخزون';

    protected static ?string $title = 'مركز المخزون';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.inventory-hub';

    public static function getNavigationBadge(): ?string
    {
        $n = Variant::query()
            ->whereNotNull('stock')
            ->where('is_active', true)
            ->where(function (Builder $q) {
                $q->whereColumn('stock', '<=', 'low_stock_threshold')
                    ->orWhere(function (Builder $inner) {
                        $inner->whereNull('low_stock_threshold')->where('stock', '<=', 5);
                    })
                    ->orWhere('stock', '<=', 0);
            })
            ->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Variant::query()
                    ->with('product')
                    ->whereNotNull('stock')
                    ->where('is_active', true)
                    ->whereHas('product', fn (Builder $q) => $q->where('is_active', true))
                    ->orderBy('stock')
            )
            ->columns([
                Tables\Columns\TextColumn::make('product.name')
                    ->label('المنتج')
                    ->description(fn (Variant $r) => $r->name)
                    ->searchable(),
                Tables\Columns\TextColumn::make('stock')
                    ->label('المتبقي')
                    ->badge()
                    ->color(fn (Variant $r) => $r->isOutOfStock() ? 'danger' : ($r->isLowStock() ? 'warning' : 'success')),
                Tables\Columns\TextColumn::make('low_stock_threshold')
                    ->label('حد التنبيه')
                    ->formatStateUsing(fn ($state, Variant $r) => $state ?? 5),
                Tables\Columns\TextColumn::make('price')->label('السعر')->formatStateUsing(fn ($state) => money($state)),
            ])
            ->filters([
                Tables\Filters\Filter::make('low')
                    ->label('منخفض / نفد')
                    ->default()
                    ->query(fn (Builder $q) => $q->where(function (Builder $inner) {
                        $inner->where('stock', '<=', 0)
                            ->orWhereColumn('stock', '<=', 'low_stock_threshold')
                            ->orWhere(function (Builder $x) {
                                $x->whereNull('low_stock_threshold')->where('stock', '<=', 5);
                            });
                    })),
                Tables\Filters\Filter::make('out')
                    ->label('نفد فقط')
                    ->query(fn (Builder $q) => $q->where('stock', '<=', 0)),
            ])
            ->actions([
                Tables\Actions\Action::make('restock')
                    ->label('إضافة كمية')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->form([
                        Forms\Components\TextInput::make('qty')->label('كمية تضاف')->numeric()->required()->minValue(1)->default(10),
                        Forms\Components\TextInput::make('note')->label('ملاحظة')->maxLength(120),
                    ])
                    ->action(function (Variant $record, array $data) {
                        app(Inventory::class)->adjustBy(
                            $record,
                            (int) $data['qty'],
                            $data['note'] ?? 'إضافة من مركز المخزون',
                            StockMovement::TYPE_RESTOCK,
                        );
                        Notification::make()->title('اتضافت الكمية')->success()->send();
                    }),
                Tables\Actions\Action::make('set')
                    ->label('تعيين')
                    ->icon('heroicon-o-pencil-square')
                    ->form([
                        Forms\Components\TextInput::make('stock')
                            ->label('الكمية الجديدة')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->default(fn (Variant $r) => $r->stock),
                        Forms\Components\TextInput::make('low_stock_threshold')
                            ->label('حد التنبيه')
                            ->numeric()
                            ->minValue(0)
                            ->default(fn (Variant $r) => $r->low_stock_threshold ?? 5),
                        Forms\Components\TextInput::make('note')->label('ملاحظة')->maxLength(120),
                    ])
                    ->action(function (Variant $record, array $data) {
                        $record->forceFill([
                            'low_stock_threshold' => $data['low_stock_threshold'] !== null && $data['low_stock_threshold'] !== ''
                                ? (int) $data['low_stock_threshold']
                                : null,
                        ])->save();
                        app(Inventory::class)->setStock(
                            $record->fresh(),
                            (int) $data['stock'],
                            $data['note'] ?? 'تعديل من مركز المخزون',
                        );
                        Notification::make()->title('اتحدّث المخزون')->success()->send();
                    }),
            ])
            ->headerActions([
                Tables\Actions\Action::make('log')
                    ->label('سجل الحركات')
                    ->icon('heroicon-o-clock')
                    ->url(StockMovementResource::getUrl()),
            ]);
    }
}
