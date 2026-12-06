<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ComparisonResource\Pages;
use App\Models\Comparison;
use App\Models\Product;
use App\Models\Variant;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ComparisonResource extends Resource
{
    protected static ?string $model = Comparison::class;

    protected static ?string $navigationIcon = 'heroicon-o-scale';

    protected static ?string $navigationGroup = 'الكتالوج';

    protected static ?string $modelLabel = 'مقارنة';

    protected static ?string $pluralModelLabel = 'مقارنات الأعشاب';

    protected static ?string $navigationLabel = 'المقارنات';

    protected static ?int $navigationSort = 7;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')->label('العنوان')->required()->maxLength(140)
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($set, $get, ?string $state) => $get('slug') ? null : $set('slug', Str::slug($state ?: '') ?: Str::random(8))),
            Forms\Components\TextInput::make('slug')->label('الرابط')->required()->unique(ignoreRecord: true)->prefix('/compare/'),
            Forms\Components\TextInput::make('subtitle')->label('سطر فرعي')->maxLength(180),
            Forms\Components\Textarea::make('intro')->label('مقدمة')->rows(3)->columnSpanFull(),
            Forms\Components\Select::make('product_ids')->label('المنتجات (2–4)')
                ->multiple()->searchable()->preload()->required()
                ->options(fn () => Product::query()->orderBy('name')->pluck('name', 'id'))
                ->minItems(2)->maxItems(4)->columnSpanFull(),
            Forms\Components\Repeater::make('highlight_rows')->label('صفوف مقارنة مخصصة')
                ->schema([
                    Forms\Components\TextInput::make('label')->label('العنوان')->required()->placeholder('شكل المنتج'),
                    Forms\Components\TagsInput::make('values')->label('قيم بنفس ترتيب المنتجات')->required(),
                ])
                ->defaultItems(0)
                ->addActionLabel('أضف صف')
                ->columnSpanFull(),
            Forms\Components\Textarea::make('verdict')->label('الخلاصة / التوصية')->rows(3)->columnSpanFull(),
            Forms\Components\Select::make('cta_variant_id')->label('عرض CTA مرتبط')
                ->searchable()->preload()
                ->options(fn () => Variant::query()->where('is_offer', true)->where('is_active', true)
                    ->with('product')->get()->mapWithKeys(fn ($v) => [$v->id => ($v->product?->name.' · '.$v->name)])),
            Forms\Components\TextInput::make('meta_title')->label('عنوان SEO'),
            Forms\Components\Textarea::make('meta_description')->label('وصف SEO')->rows(2),
            Forms\Components\TextInput::make('sort')->label('الترتيب')->numeric()->default(0),
            Forms\Components\Toggle::make('is_active')->label('ظاهر')->default(true),
            Forms\Components\Toggle::make('is_featured')->label('في الرئيسية')->default(false),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                Tables\Columns\TextColumn::make('title')->label('العنوان')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('slug')->label('الرابط')->toggleable(),
                Tables\Columns\IconColumn::make('is_featured')->label('رئيسية')->boolean(),
                Tables\Columns\ToggleColumn::make('is_active')->label('ظاهر'),
                Tables\Columns\TextColumn::make('sort')->label('#')->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('الموقع')
                    ->url(fn (Comparison $r) => route('compare.show', $r), true)
                    ->icon('heroicon-o-arrow-top-right-on-square'),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageComparisons::route('/'),
        ];
    }
}
