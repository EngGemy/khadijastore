<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestOrders extends BaseWidget
{
    protected static bool $isDiscovered = false;

    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'آخر الطلبات';

    public function table(Table $table): Table
    {
        return $table
            ->query(Order::query()->with('items', 'governorate')->latest()->limit(8))
            ->paginated(false)
            ->poll('30s')
            ->emptyStateHeading('ما فيش طلبات لسه')
            ->emptyStateDescription('أول طلب هيظهر هنا.')
            ->emptyStateIcon('heroicon-o-shopping-bag')
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('رقم')->weight('bold'),
                Tables\Columns\TextColumn::make('created_at')->label('من')->since()->tooltip(fn (Order $r) => $r->created_at->translatedFormat('Y/m/d · h:i A')),
                Tables\Columns\TextColumn::make('customer_name')->label('العميل')->description(fn (Order $r) => $r->governorate?->name),
                Tables\Columns\TextColumn::make('items_summary')->label('المنتجات')->state(fn (Order $r) => $r->items->map(fn ($i) => $i->product_name.' × '.$i->qty)->implode('، '))->limit(40)->toggleable(),
                Tables\Columns\TextColumn::make('total')->label('الإجمالي')->suffix(' ج')->alignEnd(),
                Tables\Columns\TextColumn::make('status')->label('الحالة')->badge(),
            ])
            ->actions([
                Tables\Actions\Action::make('wa')->label('')->icon('heroicon-o-chat-bubble-left-right')->color('success')->url(fn (Order $r) => $r->whatsapp_url, true),
                Tables\Actions\Action::make('open')->label('افتح')->url(fn (Order $r) => OrderResource::getUrl('edit', ['record' => $r])),
            ]);
    }
}
