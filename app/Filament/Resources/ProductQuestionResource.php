<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductQuestionResource\Pages;
use App\Models\ProductQuestion;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ProductQuestionResource extends Resource
{
    protected static ?string $model = ProductQuestion::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationGroup = 'المبيعات';

    protected static ?string $modelLabel = 'سؤال منتج';

    protected static ?string $pluralModelLabel = 'أسئلة المنتجات';

    protected static ?string $navigationLabel = 'أسئلة العملاء';

    protected static ?int $navigationSort = 5;

    public static function getNavigationBadge(): ?string
    {
        $n = ProductQuestion::query()->where(fn ($q) => $q->whereNull('answer')->orWhere('is_published', false))->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('product_id')->label('المنتج')
                ->relationship('product', 'name')->searchable()->preload()->required(),
            Forms\Components\TextInput::make('name')->label('اسم العميل')->required(),
            Forms\Components\TextInput::make('phone')->label('موبايل')->tel(),
            Forms\Components\Textarea::make('question')->label('السؤال')->required()->rows(3)->columnSpanFull(),
            Forms\Components\Textarea::make('answer')->label('الرد')->rows(4)->columnSpanFull(),
            Forms\Components\Toggle::make('is_published')->label('منشور في صفحة المنتج')->default(false),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('product.name')->label('المنتج')->searchable(),
                Tables\Columns\TextColumn::make('name')->label('العميل'),
                Tables\Columns\TextColumn::make('question')->label('السؤال')->limit(40)->wrap(),
                Tables\Columns\IconColumn::make('answer')->label('اترد')
                    ->boolean()
                    ->getStateUsing(fn (ProductQuestion $r) => filled($r->answer)),
                Tables\Columns\ToggleColumn::make('is_published')->label('منشور'),
                Tables\Columns\TextColumn::make('created_at')->label('متى')->since(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_published')->label('منشور'),
                Tables\Filters\Filter::make('pending')->label('مستني رد')
                    ->query(fn ($q) => $q->whereNull('answer')),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->mutateFormDataUsing(function (array $data) {
                        if (filled($data['answer'] ?? null)) {
                            $data['answered_at'] = now();
                        }

                        return $data;
                    })
                    ->after(function (ProductQuestion $record) {
                        if ($record->answer && $record->is_published) {
                            Notification::make()->title('اتنشر الرد على الموقع')->success()->send();
                        }
                    }),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageProductQuestions::route('/'),
        ];
    }
}
