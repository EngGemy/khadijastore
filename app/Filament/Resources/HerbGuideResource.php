<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HerbGuideResource\Pages;
use App\Models\HerbGuide;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class HerbGuideResource extends Resource
{
    protected static ?string $model = HerbGuide::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'الكتالوج';

    protected static ?string $modelLabel = 'دليل';

    protected static ?string $pluralModelLabel = 'أدلة الأعشاب';

    protected static ?string $navigationLabel = 'أدلة الاستخدام';

    protected static ?int $navigationSort = 8;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')->label('العنوان')->required()->maxLength(160)
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($set, $get, ?string $state) => $get('slug') ? null : $set('slug', Str::slug($state ?: '') ?: Str::random(8))),
            Forms\Components\TextInput::make('slug')->label('الرابط')->required()->unique(ignoreRecord: true)->prefix('/guides/'),
            Forms\Components\Select::make('topic')->label('الموضوع')->options(HerbGuide::topics())->required()->default('usage'),
            Forms\Components\TextInput::make('excerpt')->label('مقتطف')->maxLength(280)->columnSpanFull(),
            Forms\Components\Textarea::make('body')->label('المحتوى')->required()->rows(10)->columnSpanFull()
                ->helperText('نص عربي بسيط. افصل الفقرات بسطر فاضي.'),
            Forms\Components\FileUpload::make('cover')->label('غلاف')->image()->directory('guides'),
            Forms\Components\Select::make('product_ids')->label('منتجات مرتبطة')
                ->multiple()->searchable()->preload()
                ->options(fn () => Product::query()->orderBy('name')->pluck('name', 'id')),
            Forms\Components\TextInput::make('cta_label')->label('نص الزر')->placeholder('اطلب الجينسنج'),
            Forms\Components\TextInput::make('cta_url')->label('رابط الزر')->placeholder('/p/ginseng'),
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
                Tables\Columns\ImageColumn::make('cover')->label('')->square()->size(44),
                Tables\Columns\TextColumn::make('title')->label('العنوان')->searchable()->limit(40)->weight('bold'),
                Tables\Columns\TextColumn::make('topic')->label('الموضوع')
                    ->formatStateUsing(fn ($state) => HerbGuide::topics()[$state] ?? $state)
                    ->badge(),
                Tables\Columns\IconColumn::make('is_featured')->label('رئيسية')->boolean(),
                Tables\Columns\ToggleColumn::make('is_active')->label('ظاهر'),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('الموقع')
                    ->url(fn (HerbGuide $r) => route('guides.show', $r), true)
                    ->icon('heroicon-o-arrow-top-right-on-square'),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageHerbGuides::route('/'),
        ];
    }
}
