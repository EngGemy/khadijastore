<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BannerResource\Pages;
use App\Models\Banner;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BannerResource extends Resource
{
    protected static ?string $model = Banner::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationGroup = 'الكتالوج';

    protected static ?string $modelLabel = 'بانر';

    protected static ?string $pluralModelLabel = 'بانرات الموقع';

    protected static ?string $navigationLabel = 'البانرات';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')->label('العنوان')->required()->maxLength(120),
            Forms\Components\TextInput::make('subtitle')->label('نص فرعي')->maxLength(180),
            Forms\Components\TextInput::make('cta_label')->label('نص الزر'),
            Forms\Components\TextInput::make('cta_url')->label('رابط الزر')->url()->placeholder('/offers'),
            Forms\Components\FileUpload::make('image')->label('صورة')->image()->directory('banners'),
            Forms\Components\TextInput::make('bg_color')->label('لون الخلفية')->placeholder('#2F4A10')
                ->extraInputAttributes(['dir' => 'ltr']),
            Forms\Components\Select::make('placement')->label('المكان')
                ->options(['home' => 'الرئيسية', 'strip' => 'شريط أعلى الصفحة'])
                ->default('home')
                ->required(),
            Forms\Components\DateTimePicker::make('starts_at')->label('يبدأ')->native(false),
            Forms\Components\DateTimePicker::make('ends_at')->label('ينتهي')->native(false),
            Forms\Components\TextInput::make('sort')->label('الترتيب')->numeric()->default(0),
            Forms\Components\Toggle::make('is_active')->label('مفعّل')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                Tables\Columns\ImageColumn::make('image')->label('')->square()->size(48),
                Tables\Columns\TextColumn::make('title')->label('العنوان')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('placement')->label('المكان')
                    ->formatStateUsing(fn ($state) => $state === 'strip' ? 'شريط' : 'رئيسية')
                    ->badge(),
                Tables\Columns\IconColumn::make('is_active')->label('مفعّل')->boolean(),
                Tables\Columns\TextColumn::make('ends_at')->label('ينتهي')->since()->placeholder('—'),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label('مفعّل'),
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
            'index' => Pages\ManageBanners::route('/'),
        ];
    }
}
