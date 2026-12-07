<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SmartInsightResource\Pages;
use App\Models\SmartInsight;
use App\Support\SmartFeatureCatalog;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SmartInsightResource extends Resource
{
    protected static ?string $model = SmartInsight::class;

    protected static ?string $navigationIcon = 'heroicon-o-light-bulb';

    protected static ?string $navigationGroup = 'ذكاء سند';

    protected static ?string $navigationLabel = 'سجل الرؤى';

    protected static ?string $modelLabel = 'رؤية';

    protected static ?string $pluralModelLabel = 'رؤى الذكاء';

    protected static ?int $navigationSort = 20;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('feature_key')->label('الميزة')
                    ->formatStateUsing(fn (string $state) => SmartFeatureCatalog::byKey($state)['title_ar'] ?? $state)
                    ->searchable(),
                Tables\Columns\TextColumn::make('subject_type')->label('النوع')->toggleable(),
                Tables\Columns\TextColumn::make('subject_id')->label('المعرف')->toggleable(),
                Tables\Columns\TextColumn::make('source')->label('المصدر')->badge(),
                Tables\Columns\TextColumn::make('expires_at')->label('الانتهاء')->dateTime('Y-m-d H:i')->placeholder('—'),
                Tables\Columns\TextColumn::make('created_at')->label('أُنشئ')->since(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('feature_key')->label('الميزة')
                    ->options(collect(SmartFeatureCatalog::all())->mapWithKeys(fn ($f) => [$f['key'] => $f['title_ar']])->all()),
            ])
            ->actions([
                Tables\Actions\Action::make('preview')->label('عرض')->icon('heroicon-o-eye')
                    ->modalHeading('محتوى الرؤية')
                    ->modalContent(fn (SmartInsight $record) => view('filament.partials.smart-json', ['data' => $record->payload])),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageSmartInsights::route('/'),
        ];
    }
}