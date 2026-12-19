<?php

namespace App\Filament\Resources\CustomerResource\RelationManagers;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    protected static ?string $title = 'سجل الطلبات';

    protected static ?string $modelLabel = 'طلب';

    protected static ?string $pluralModelLabel = 'الطلبات';

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (Order $r) => OrderResource::getUrl('edit', ['record' => $r]))
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('رقم')
                    ->searchable()
                    ->weight('bold')
                    ->fontFamily('mono'),
                Tables\Columns\TextColumn::make('status')->label('الحالة')->badge(),
                Tables\Columns\TextColumn::make('total')
                    ->label('الإجمالي')
                    ->formatStateUsing(fn ($state, $record) => money((int) $state, $record->currency ?? null))
                    ->alignEnd()
                    ->summarize(Tables\Columns\Summarizers\Sum::make()
                        ->label('المجموع')
                        ->formatStateUsing(fn ($state) => money((int) $state))),
                Tables\Columns\TextColumn::make('tracking_number')
                    ->label('التتبع')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('من')
                    ->since()
                    ->sortable()
                    ->tooltip(fn (Order $r) => $r->created_at?->translatedFormat('Y/m/d · h:i A')),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label('الحالة')->options(OrderStatus::class)->multiple(),
            ])
            ->headerActions([])
            ->actions([
                Tables\Actions\Action::make('open')
                    ->label('فتح')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Order $r) => OrderResource::getUrl('edit', ['record' => $r])),
                Tables\Actions\Action::make('wa')
                    ->label('')
                    ->tooltip('واتساب')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->url(fn (Order $r) => $r->whatsapp_url, shouldOpenInNewTab: true),
            ])
            ->bulkActions([]);
    }
}
