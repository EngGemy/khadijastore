<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\OfferResource;
use App\Models\Variant;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class ExpiringOffers extends BaseWidget
{
    protected static bool $isDiscovered = false;

    protected static ?int $sort = 8;

    protected static ?string $heading = 'عروض بتنتهي قريب';

    protected int|string|array $columnSpan = [
        'md' => 1,
        'xl' => 6,
    ];

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Variant::query()
                    ->with('product')
                    ->where('is_offer', true)
                    ->where('is_active', true)
                    ->whereNotNull('offer_ends_at')
                    ->where('offer_ends_at', '>=', now())
                    ->where('offer_ends_at', '<=', now()->addDays(14))
                    ->orderBy('offer_ends_at')
                    ->limit(6)
            )
            ->paginated(false)
            ->emptyStateHeading('مفيش عروض قريبة الانتهاء')
            ->emptyStateIcon('heroicon-o-tag')
            ->columns([
                Tables\Columns\TextColumn::make('product.name')->label('المنتج')->limit(22)->wrap(),
                Tables\Columns\TextColumn::make('name')->label('العرض')->limit(18),
                Tables\Columns\TextColumn::make('price')->label('السعر')->suffix(' ج'),
                Tables\Columns\TextColumn::make('offer_ends_at')->label('ينتهي')->since()
                    ->color(fn (Variant $r) => $r->offer_ends_at?->lte(now()->addDays(3)) ? 'danger' : 'warning'),
            ])
            ->headerActions([
                Tables\Actions\Action::make('all')
                    ->label('كل العروض')
                    ->url(OfferResource::getUrl('index'))
                    ->link(),
            ]);
    }
}
