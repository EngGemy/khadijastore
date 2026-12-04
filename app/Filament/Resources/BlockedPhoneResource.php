<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BlockedPhoneResource\Pages;
use App\Models\BlockedPhone;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BlockedPhoneResource extends Resource
{
    protected static ?string $model = BlockedPhone::class;

    protected static ?string $navigationIcon = 'heroicon-o-no-symbol';

    protected static ?string $navigationGroup = 'التشغيل';

    protected static ?string $modelLabel = 'رقم محظور';

    protected static ?string $pluralModelLabel = 'أرقام محظورة';

    protected static ?string $navigationLabel = 'أرقام محظورة';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('phone')
                ->label('الموبايل')
                ->tel()
                ->required()
                ->unique(ignoreRecord: true)
                ->dehydrateStateUsing(fn (?string $state) => BlockedPhone::normalize($state) ?? $state)
                ->helperText('هيتم تطبيع الرقم تلقائيًا'),
            Forms\Components\TextInput::make('reason')->label('السبب')->maxLength(160)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('phone')->label('الرقم')->searchable()->copyable()->weight('bold'),
                Tables\Columns\TextColumn::make('reason')->label('السبب')->limit(50)->placeholder('—'),
                Tables\Columns\TextColumn::make('user.name')->label('أضافه')->placeholder('—'),
                Tables\Columns\TextColumn::make('created_at')->label('من')->since(),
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
            'index' => Pages\ManageBlockedPhones::route('/'),
        ];
    }
}
