<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GovernorateResource\Pages;
use App\Models\Governorate;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class GovernorateResource extends Resource
{
    protected static ?string $model = Governorate::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationGroup = 'الإعدادات';

    protected static ?string $navigationLabel = 'المحافظات والشحن';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'محافظة';

    protected static ?string $pluralModelLabel = 'الشحن والمحافظات';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('المحافظة')->required(),
            Forms\Components\TextInput::make('shipping_fee')->label('سعر الشحن')->numeric()->suffix('ج')->required()->default(0),
            Forms\Components\TextInput::make('delivery_time')->label('مدة التوصيل')->placeholder('2-3 أيام'),
            Forms\Components\Toggle::make('is_active')->label('بنوصل لها')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->reorderable('sort')->defaultSort('sort')->paginated(false)
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('المحافظة')->searchable()->weight('bold'),
                Tables\Columns\TextInputColumn::make('shipping_fee')->label('الشحن (ج)')->type('number')->rules(['required', 'integer', 'min:0']),
                Tables\Columns\TextInputColumn::make('delivery_time')->label('مدة التوصيل'),
                Tables\Columns\ToggleColumn::make('is_active')->label('بنوصل لها'),
            ])
            ->actions([Tables\Actions\EditAction::make()->label('')])
            ->bulkActions([
                Tables\Actions\BulkAction::make('fee')->label('حدد سعر شحن واحد')->icon('heroicon-o-banknotes')
                    ->form([Forms\Components\TextInput::make('fee')->label('سعر الشحن')->numeric()->required()])
                    ->action(fn ($records, array $data) => $records->each->update(['shipping_fee' => $data['fee']])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageGovernorates::route('/')];
    }
}
