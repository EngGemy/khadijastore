<?php

namespace App\Filament\Resources;

use App\Filament\Resources\QuizQuestionResource\Pages;
use App\Models\Product;
use App\Models\QuizQuestion;
use App\Support\HerbEffects;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class QuizQuestionResource extends Resource
{
    protected static ?string $model = QuizQuestion::class;

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $navigationGroup = 'الكتالوج';

    protected static ?string $modelLabel = 'سؤال اختبار';

    protected static ?string $pluralModelLabel = 'اختبار الأعشاب';

    protected static ?string $navigationLabel = 'اختبار الهدف';

    protected static ?int $navigationSort = 9;

    public static function form(Form $form): Form
    {
        $scoreFields = [];
        foreach (HerbEffects::dimensions() as $key => $meta) {
            $scoreFields[] = Forms\Components\TextInput::make("scores.{$key}")
                ->label($meta['label'])
                ->numeric()->minValue(0)->maxValue(10)->default(0);
        }

        return $form->schema([
            Forms\Components\TextInput::make('question')->label('السؤال')->required()->maxLength(200)->columnSpanFull(),
            Forms\Components\TextInput::make('key')->label('مفتاح السؤال')
                ->helperText('مثل: gender / goal / erection / medication — مهم للذكاء الاصطناعي والتفريعات')
                ->maxLength(40)
                ->datalist(['gender', 'age', 'goal', 'erection', 'activity', 'women_focus', 'medication', 'form', 'timing']),
            Forms\Components\KeyValue::make('show_if')
                ->label('يظهر لو (اختياري)')
                ->helperText('مفتاح=قيم مفصولة بفاصلة. مثال: gender → male | goal → erection,libido,stamina')
                ->keyLabel('مفتاح')
                ->valueLabel('قيم مسموحة')
                ->afterStateHydrated(function (Forms\Components\KeyValue $component, ?array $state) {
                    if (! is_array($state)) {
                        return;
                    }
                    $flat = [];
                    foreach ($state as $k => $v) {
                        $flat[$k] = is_array($v) ? implode(',', $v) : (string) $v;
                    }
                    $component->state($flat);
                })
                ->dehydrateStateUsing(function (?array $state) {
                    if (! $state) {
                        return null;
                    }
                    $out = [];
                    foreach ($state as $k => $v) {
                        $vals = array_values(array_filter(array_map('trim', explode(',', (string) $v))));
                        if ($k !== '' && $vals) {
                            $out[$k] = $vals;
                        }
                    }

                    return $out ?: null;
                }),
            Forms\Components\Repeater::make('options')->label('الإجابات')
                ->required()->minItems(2)->maxItems(8)
                ->schema([
                    Forms\Components\TextInput::make('label')->label('نص الإجابة')->required(),
                    Forms\Components\TextInput::make('value')->label('قيمة داخلية')
                        ->helperText('مثل male / erection / pressure')
                        ->datalist(['male', 'female', 'erection', 'libido', 'stamina', 'energy', 'calm', 'focus', 'none', 'sometimes', 'often']),
                    Forms\Components\Select::make('for_gender')->label('ظاهر لـ')
                        ->options(['male' => 'رجالة فقط', 'female' => 'ستات فقط'])
                        ->placeholder('الكل'),
                    Forms\Components\Grid::make(3)->schema($scoreFields),
                    Forms\Components\Select::make('product_slugs')->label('تعزيز منتجات')
                        ->multiple()->searchable()
                        ->options(fn () => Product::query()->orderBy('name')->pluck('name', 'slug')),
                ])
                ->columnSpanFull()
                ->addActionLabel('أضف إجابة'),
            Forms\Components\TextInput::make('sort')->label('الترتيب')->numeric()->default(0),
            Forms\Components\Toggle::make('is_active')->label('ظاهر')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                Tables\Columns\TextColumn::make('key')->label('مفتاح')->badge()->placeholder('—'),
                Tables\Columns\TextColumn::make('question')->label('السؤال')->searchable()->limit(50),
                Tables\Columns\TextColumn::make('options')->label('إجابات')
                    ->formatStateUsing(fn ($state) => is_array($state) ? count($state) : 0),
                Tables\Columns\IconColumn::make('show_if')->label('تفريع')
                    ->boolean()
                    ->getStateUsing(fn (QuizQuestion $r) => filled($r->show_if)),
                Tables\Columns\ToggleColumn::make('is_active')->label('ظاهر'),
                Tables\Columns\TextColumn::make('sort')->label('#')->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageQuizQuestions::route('/'),
        ];
    }
}
