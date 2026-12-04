<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WhatsappTemplateResource\Pages;
use App\Models\WhatsappTemplate;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class WhatsappTemplateResource extends Resource
{
    protected static ?string $model = WhatsappTemplate::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationGroup = 'التشغيل';

    protected static ?string $modelLabel = 'قالب واتساب';

    protected static ?string $pluralModelLabel = 'قوالب واتساب';

    protected static ?string $navigationLabel = 'قوالب واتساب';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('اسم القالب')->required()->maxLength(80)
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, Forms\Set $set, ?WhatsappTemplate $record) => $record || $set('slug', Str::slug((string) $state))),
            Forms\Components\TextInput::make('slug')->label('المعرّف')->required()->unique(ignoreRecord: true)->maxLength(60)
                ->extraInputAttributes(['dir' => 'ltr']),
            Forms\Components\Select::make('trigger')->label('مرتبط بحالة')
                ->options([
                    'new' => 'جديد',
                    'confirmed' => 'متأكد',
                    'shipped' => 'اتشحن',
                    'delivered' => 'اتسلّم',
                    'cancelled' => 'ملغي',
                    'returned' => 'مرتجع',
                    'custom' => 'مخصص',
                ])
                ->placeholder('بدون'),
            Forms\Components\TextInput::make('sort')->label('الترتيب')->numeric()->default(0),
            Forms\Components\Toggle::make('is_active')->label('مفعّل')->default(true),
            Forms\Components\Textarea::make('body')->label('نص الرسالة')->required()->rows(8)->columnSpanFull()
                ->helperText('{name} {code} {items} {total} {phone} {address} {tracking} {status}'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('القالب')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('trigger')->label('الحالة')->badge()->placeholder('—'),
                Tables\Columns\TextColumn::make('body')->label('النص')->limit(50),
                Tables\Columns\ToggleColumn::make('is_active')->label('مفعّل'),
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
            'index' => Pages\ManageWhatsappTemplates::route('/'),
        ];
    }
}
