<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages;
use App\Models\Category;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationGroup = 'الكتالوج';

    protected static ?string $modelLabel = 'قسم';

    protected static ?string $pluralModelLabel = 'الأقسام';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('الاسم')->required()->live(onBlur: true)
                ->afterStateUpdated(fn (Set $set, ?string $state, ?Category $record) => $record ? null : $set('slug', Str::slug($state) ?: Str::random(6))),
            Forms\Components\TextInput::make('slug')->label('الرابط')->required()->unique(ignoreRecord: true),
            Forms\Components\FileUpload::make('image')->label('صورة الدايرة')->image()->avatar()->imageEditor()->directory('categories'),
            Forms\Components\Toggle::make('is_active')->label('ظاهر')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->reorderable('sort')->defaultSort('sort')
            ->columns([
                Tables\Columns\ImageColumn::make('image')->label('')->circular(),
                Tables\Columns\TextColumn::make('name')->label('القسم')->weight('bold'),
                Tables\Columns\TextColumn::make('products_count')->label('المنتجات')->counts('products'),
                Tables\Columns\ToggleColumn::make('is_active')->label('ظاهر'),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageCategories::route('/')];
    }
}
