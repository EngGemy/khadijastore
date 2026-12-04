<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FaqResource\Pages;
use App\Models\Faq;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class FaqResource extends Resource
{
    protected static ?string $model = Faq::class;

    protected static ?string $navigationIcon = 'heroicon-o-question-mark-circle';

    protected static ?string $navigationGroup = 'الكتالوج';

    protected static ?string $modelLabel = 'سؤال';

    protected static ?string $pluralModelLabel = 'الأسئلة الشائعة';

    protected static ?string $navigationLabel = 'الأسئلة الشائعة';

    protected static ?int $navigationSort = 6;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('question')->label('السؤال')->required()->maxLength(200)->columnSpanFull(),
            Forms\Components\Textarea::make('answer')->label('الإجابة')->required()->rows(4)->columnSpanFull(),
            Forms\Components\TextInput::make('sort')->label('الترتيب')->numeric()->default(0),
            Forms\Components\Toggle::make('is_active')->label('ظاهر في الموقع')->default(true),
            Forms\Components\Toggle::make('show_on_home')->label('يظهر في الرئيسية')->default(true),
        ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                Tables\Columns\TextColumn::make('question')->label('السؤال')->searchable()->wrap()->limit(60),
                Tables\Columns\TextColumn::make('answer')->label('الإجابة')->limit(40)->toggleable(),
                Tables\Columns\ToggleColumn::make('is_active')->label('ظاهر'),
                Tables\Columns\ToggleColumn::make('show_on_home')->label('الرئيسية'),
                Tables\Columns\TextColumn::make('sort')->label('#')->sortable(),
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
            'index' => Pages\ManageFaqs::route('/'),
        ];
    }
}
