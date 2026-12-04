<?php

namespace App\Filament\Pages;

use App\Filament\Resources\StockMovementResource;
use App\Models\StockMovement;
use App\Models\Variant;
use App\Services\Inventory;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class InventoryHub extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-cube-transparent';

    protected static ?string $navigationGroup = 'التشغيل';

    protected static ?string $navigationLabel = 'مركز المخزون';

    protected static ?string $title = 'مركز المخزون';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.inventory-hub';

    public string $filter = 'low';

    public static function getNavigationBadge(): ?string
    {
        try {
            $n = static::baseQuery()
                ->where(function (Builder $q) {
                    $q->where('stock', '<=', 0)
                        ->orWhereColumn('stock', '<=', 'low_stock_threshold')
                        ->orWhere(function (Builder $inner) {
                            $inner->whereNull('low_stock_threshold')->where('stock', '<=', 5);
                        });
                })
                ->count();
        } catch (\Throwable) {
            return null;
        }

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    protected static function baseQuery(): Builder
    {
        if (! Schema::hasColumn('variants', 'stock')) {
            return Variant::query()->whereRaw('0 = 1');
        }

        return Variant::query()
            ->with('product')
            ->whereNotNull('stock')
            ->where('is_active', true)
            ->whereHas('product', fn (Builder $q) => $q->where('is_active', true))
            ->orderBy('stock');
    }

    public function getVariantsProperty(): Collection
    {
        try {
            $q = static::baseQuery();

            if ($this->filter === 'low') {
                $q->where(function (Builder $inner) {
                    $inner->where('stock', '<=', 0)
                        ->orWhereColumn('stock', '<=', 'low_stock_threshold')
                        ->orWhere(function (Builder $x) {
                            $x->whereNull('low_stock_threshold')->where('stock', '<=', 5);
                        });
                });
            } elseif ($this->filter === 'out') {
                $q->where('stock', '<=', 0);
            }

            return $q->limit(200)->get();
        } catch (\Throwable) {
            return collect();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('addTracked')
                ->label('تتبّع صنف')
                ->icon('heroicon-o-plus')
                ->form([
                    Forms\Components\Select::make('variant_id')
                        ->label('الصنف')
                        ->searchable()
                        ->required()
                        ->options(function () {
                            try {
                                return Variant::query()
                                    ->with('product')
                                    ->where('is_active', true)
                                    ->whereNull('stock')
                                    ->whereHas('product', fn (Builder $q) => $q->where('is_active', true))
                                    ->orderBy('product_id')
                                    ->get()
                                    ->mapWithKeys(fn (Variant $v) => [
                                        $v->id => ($v->product?->name ?? '—').' — '.$v->name,
                                    ])
                                    ->all();
                            } catch (\Throwable) {
                                return [];
                            }
                        }),
                    Forms\Components\TextInput::make('stock')->label('الكمية الحالية')->numeric()->required()->minValue(0)->default(0),
                    Forms\Components\TextInput::make('low_stock_threshold')->label('حد التنبيه')->numeric()->minValue(0)->default(5),
                    Forms\Components\TextInput::make('note')->label('ملاحظة')->maxLength(120),
                ])
                ->action(function (array $data) {
                    $variant = Variant::findOrFail($data['variant_id']);
                    $variant->forceFill([
                        'low_stock_threshold' => filled($data['low_stock_threshold'] ?? null)
                            ? (int) $data['low_stock_threshold']
                            : 5,
                    ])->save();
                    app(Inventory::class)->setStock(
                        $variant->fresh(),
                        (int) $data['stock'],
                        $data['note'] ?? 'بدء تتبع المخزون',
                        StockMovement::TYPE_ADJUST,
                    );
                    Notification::make()->title('بدأ تتبع المخزون')->success()->send();
                }),
            Action::make('restock')
                ->label('إضافة كمية')
                ->icon('heroicon-o-plus-circle')
                ->color('success')
                ->form([
                    Forms\Components\Select::make('variant_id')
                        ->label('الصنف')
                        ->searchable()
                        ->required()
                        ->options(fn () => static::baseQuery()->get()->mapWithKeys(
                            fn (Variant $v) => [$v->id => ($v->product?->name ?? '—').' — '.$v->name.' ('.$v->stock.')']
                        )->all()),
                    Forms\Components\TextInput::make('qty')->label('كمية تضاف')->numeric()->required()->minValue(1)->default(10),
                    Forms\Components\TextInput::make('note')->label('ملاحظة')->maxLength(120),
                ])
                ->action(function (array $data) {
                    $variant = Variant::findOrFail($data['variant_id']);
                    app(Inventory::class)->adjustBy(
                        $variant,
                        (int) $data['qty'],
                        $data['note'] ?? 'إضافة من مركز المخزون',
                        StockMovement::TYPE_RESTOCK,
                    );
                    Notification::make()->title('اتضافت الكمية')->success()->send();
                }),
            Action::make('setStock')
                ->label('تعيين كمية')
                ->icon('heroicon-o-pencil-square')
                ->form([
                    Forms\Components\Select::make('variant_id')
                        ->label('الصنف')
                        ->searchable()
                        ->required()
                        ->live()
                        ->options(fn () => static::baseQuery()->get()->mapWithKeys(
                            fn (Variant $v) => [$v->id => ($v->product?->name ?? '—').' — '.$v->name]
                        )->all())
                        ->afterStateUpdated(function ($state, Forms\Set $set) {
                            $v = Variant::find($state);
                            if ($v) {
                                $set('stock', $v->stock);
                                $set('low_stock_threshold', $v->low_stock_threshold ?? 5);
                            }
                        }),
                    Forms\Components\TextInput::make('stock')->label('الكمية الجديدة')->numeric()->required()->minValue(0),
                    Forms\Components\TextInput::make('low_stock_threshold')->label('حد التنبيه')->numeric()->minValue(0)->default(5),
                    Forms\Components\TextInput::make('note')->label('ملاحظة')->maxLength(120),
                ])
                ->action(function (array $data) {
                    $variant = Variant::findOrFail($data['variant_id']);
                    $variant->forceFill([
                        'low_stock_threshold' => filled($data['low_stock_threshold'] ?? null)
                            ? (int) $data['low_stock_threshold']
                            : null,
                    ])->save();
                    app(Inventory::class)->setStock(
                        $variant->fresh(),
                        (int) $data['stock'],
                        $data['note'] ?? 'تعديل من مركز المخزون',
                    );
                    Notification::make()->title('اتحدّث المخزون')->success()->send();
                }),
            Action::make('log')
                ->label('سجل الحركات')
                ->icon('heroicon-o-clock')
                ->color('gray')
                ->url(fn () => StockMovementResource::getUrl()),
        ];
    }
}
