<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ReviewResource;
use App\Models\Review;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class ReviewsQueue extends BaseWidget
{
    protected static bool $isDiscovered = false;

    protected static ?int $sort = 9;

    protected static ?string $heading = 'تقييمات بانتظار الموافقة';

    protected int|string|array $columnSpan = [
        'md' => 1,
        'xl' => 6,
    ];

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Review::query()
                    ->with('product')
                    ->where('is_approved', false)
                    ->latest()
                    ->limit(6)
            )
            ->paginated(false)
            ->emptyStateHeading('ما فيش تقييمات معلّقة')
            ->emptyStateIcon('heroicon-o-star')
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('الاسم')->limit(16),
                Tables\Columns\TextColumn::make('product.name')->label('المنتج')->placeholder('—')->limit(18),
                Tables\Columns\TextColumn::make('rating')->label('★')->alignCenter(),
                Tables\Columns\TextColumn::make('created_at')->label('من')->since(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('all')
                    ->label('كل التقييمات')
                    ->url(ReviewResource::getUrl('index'))
                    ->link(),
            ]);
    }
}
