<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BlogPostResource\Pages;
use App\Models\BlogPost;
use App\Models\Product;
use App\Services\GeminiBlogWriter;
use App\Support\BlogTaxonomy;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Throwable;

class BlogPostResource extends Resource
{
    protected static ?string $model = BlogPost::class;

    protected static ?string $navigationIcon = 'heroicon-o-newspaper';

    protected static ?string $navigationGroup = 'الكتالوج';

    protected static ?string $modelLabel = 'مقال';

    protected static ?string $pluralModelLabel = 'المدونة';

    protected static ?string $navigationLabel = 'المدونة';

    protected static ?int $navigationSort = 9;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')->label('العنوان')->required()->maxLength(180)
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($set, $get, ?string $state) => $get('slug') ? null : $set('slug', Str::slug($state ?: '') ?: Str::random(8))),
            Forms\Components\TextInput::make('slug')->label('الرابط')->required()->unique(ignoreRecord: true)->prefix('/blog/'),
            Forms\Components\TextInput::make('excerpt')->label('المقتطف')->maxLength(320)->columnSpanFull(),
            Forms\Components\Textarea::make('geo_answer')->label('الإجابة المباشرة')->rows(2)->columnSpanFull()
                ->helperText('جملتين مقتبستين لمحركات الإجابة والذكاء الاصطناعي.'),
            Forms\Components\Repeater::make('key_facts')->label('حقائق قابلة للاقتباس')
                ->simple(Forms\Components\TextInput::make('fact')->required())
                ->columnSpanFull(),
            Forms\Components\Select::make('category')->label('التصنيف')->options(BlogTaxonomy::categories())->searchable(),
            Forms\Components\Select::make('tags')->label('الوسوم')->multiple()->options(BlogTaxonomy::tags()),
            Forms\Components\TextInput::make('focus_keyword')->label('الكلمة المفتاحية'),
            Forms\Components\FileUpload::make('cover')->label('صورة الغلاف')->image()->directory('blog'),
            Forms\Components\Textarea::make('body')->label('المحتوى (نصي)')->rows(8)->columnSpanFull()
                ->helperText('يُستخدم لو مفيش أقسام. افصل الفقرات بسطر فاضي.'),
            Forms\Components\Repeater::make('sections')->label('أقسام المقال')
                ->schema([
                    Forms\Components\TextInput::make('heading')->label('عنوان فرعي'),
                    Forms\Components\Textarea::make('body')->label('النص')->rows(4)->required(),
                ])
                ->collapsed()
                ->columnSpanFull(),
            Forms\Components\Repeater::make('faqs')->label('أسئلة شائعة')
                ->schema([
                    Forms\Components\TextInput::make('q')->label('سؤال')->required(),
                    Forms\Components\Textarea::make('a')->label('إجابة')->rows(2)->required(),
                ])
                ->collapsed()
                ->columnSpanFull(),
            Forms\Components\Select::make('product_ids')->label('منتجات مرتبطة')
                ->multiple()->searchable()->preload()
                ->options(fn () => Product::query()->orderBy('name')->pluck('name', 'id')),
            Forms\Components\TextInput::make('cta_label')->label('نص الزر'),
            Forms\Components\TextInput::make('cta_url')->label('رابط الزر')->placeholder('/p/ginseng'),
            Forms\Components\TextInput::make('meta_title')->label('عنوان البحث'),
            Forms\Components\Textarea::make('meta_description')->label('وصف البحث')->rows(2),
            Forms\Components\DateTimePicker::make('published_at')->label('تاريخ النشر')->default(now()),
            Forms\Components\Toggle::make('is_active')->label('ظاهر')->default(true),
            Forms\Components\Toggle::make('is_featured')->label('في الرئيسية')->default(true),
            Forms\Components\TextInput::make('source')->label('المصدر')->disabled()->dehydrated(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                Tables\Columns\ImageColumn::make('cover')->label('')->square()->size(44),
                Tables\Columns\TextColumn::make('title')->label('العنوان')->searchable()->limit(42)->weight('bold'),
                Tables\Columns\TextColumn::make('category')->label('التصنيف')
                    ->formatStateUsing(fn (?string $state) => BlogTaxonomy::categoryLabel($state) ?: '—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('focus_keyword')->label('كلمة مفتاحية')->toggleable(),
                Tables\Columns\TextColumn::make('source')->label('المصدر')->badge()
                    ->formatStateUsing(fn (?string $state) => $state === 'gemini' ? 'ذكاء' : 'يدوي')
                    ->color(fn (?string $state) => $state === 'gemini' ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('published_at')->label('النشر')->dateTime('Y-m-d H:i')->sortable(),
                Tables\Columns\IconColumn::make('is_featured')->label('رئيسية')->boolean(),
                Tables\Columns\ToggleColumn::make('is_active')->label('ظاهر'),
            ])
            ->headerActions([
                Tables\Actions\Action::make('generateGemini')
                    ->label('اكتب مقالين دلوقتي')
                    ->icon('heroicon-o-sparkles')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('كتابة مقالين بالذكاء')
                    ->modalDescription('هيتكتب مقالين عن منتجات من الكتالوج بإجابة مباشرة وأسئلة شائعة، ويظهروا فوراً في المدونة.')
                    ->action(function () {
                        try {
                            $posts = app(GeminiBlogWriter::class)->generateDaily(2);
                            Notification::make()
                                ->title('اتنشر '.count($posts).' مقال')
                                ->body(collect($posts)->pluck('title')->implode(' · '))
                                ->success()
                                ->send();
                        } catch (Throwable $e) {
                            Notification::make()->title('فشل التوليد')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('الموقع')
                    ->url(fn (BlogPost $r) => route('blog.show', $r), true)
                    ->icon('heroicon-o-arrow-top-right-on-square'),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageBlogPosts::route('/'),
        ];
    }
}
