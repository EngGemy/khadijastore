<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ReviewResource;
use App\Models\Review;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class ReviewsQueue extends BaseWidget
{
    protected static ?int $sort = 10;

    protected static ?string $heading = 'تقييمات بانتظار الموافقة';

    protected int|string|array $columnSpan = [
        'md' => 2,
        'xl' => 1,
    ];

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Review::query()
                    ->with('product')
                    ->where('is_approved', false)
                    ->latest()
                    ->limit(8)
            )
            ->paginated(false)
            ->emptyStateHeading('ما فيش تقييمات معلّقة')
            ->emptyStateIcon('heroicon-o-star')
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('الاسم'),
                Tables\Columns\TextColumn::make('product.name')->label('المنتج')->placeholder('—')->limit(20),
                Tables\Columns\TextColumn::make('rating')->label('التقييم')->suffix('/5'),
                Tables\Columns\TextColumn::make('created_at')->label('من')->since(),
            ])
            ->actions([
                Tables\Actions\Action::make('open')
                    ->label('راجع')
                    ->url(ReviewResource::getUrl('index')),
            ]);
    }
}
