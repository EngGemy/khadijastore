<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReviewResource\Pages;
use App\Models\Review;
use App\Services\Smart\AdminCopyStudio;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static ?string $navigationIcon = 'heroicon-o-star';

    protected static ?string $navigationGroup = 'المبيعات';

    protected static ?string $modelLabel = 'تقييم';

    protected static ?string $pluralModelLabel = 'آراء العملاء';

    protected static ?string $navigationLabel = 'التقييمات';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $n = Review::where('is_approved', false)->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'تقييمات مستنية مراجعة';
    }

    public static function form(Form $form): Form
    {
        return $form->columns(2)->schema([
            Forms\Components\Placeholder::make('hint')->hiddenLabel()->columnSpanFull()
                ->content('ضيف آراء عملاء حقيقيين بس: سكرين شوت من الواتساب أو الماسنجر، أو فيديو عميل بيفتح طلبه. ده اللي بيبني الثقة وبيحميك مع ميتا.'),
            Forms\Components\Select::make('product_id')->label('المنتج')->relationship('product', 'name')->searchable()->preload(),
            Forms\Components\Select::make('order_id')->label('مربوط بطلب (اختياري)')->relationship('order', 'code')->searchable(),
            Forms\Components\TextInput::make('name')->label('اسم العميل')->required()->helperText('ممكن الاسم الأول بس'),
            Forms\Components\TextInput::make('city')->label('المحافظة'),
            Forms\Components\Select::make('rating')->label('التقييم')->options([5 => '★★★★★', 4 => '★★★★', 3 => '★★★', 2 => '★★', 1 => '★'])->default(5)->required(),
            Forms\Components\TextInput::make('phone')->label('موبايل العميل (مش بيظهر)')->tel(),
            Forms\Components\Textarea::make('body')->label('رأيه بكلامه')->rows(3)->columnSpanFull(),
            Forms\Components\FileUpload::make('screenshot')->label('سكرين شوت الرسالة')->image()->directory('reviews')
                ->helperText('امسح رقم التليفون والصورة الشخصية من السكرين قبل الرفع'),
            Forms\Components\FileUpload::make('video')->label('فيديو العميل')->directory('reviews')->acceptedFileTypes(['video/mp4', 'video/quicktime'])->maxSize(51200),
            Forms\Components\Toggle::make('is_verified')->label('طلب مؤكد'),
            Forms\Components\Toggle::make('is_approved')->label('يظهر في الموقع')->default(true),
            Forms\Components\Toggle::make('is_featured')->label('يظهر في الرئيسية'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\ImageColumn::make('screenshot')->label('')->square()->size(48),
                Tables\Columns\TextColumn::make('name')->label('العميل')->searchable()->description(fn (Review $r) => $r->city),
                Tables\Columns\TextColumn::make('product.name')->label('المنتج')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('rating')->label('التقييم')->formatStateUsing(fn ($state) => str_repeat('★', (int) $state))->color('warning'),
                Tables\Columns\TextColumn::make('body')->label('الرأي')->limit(50)->wrap(),
                Tables\Columns\IconColumn::make('is_verified')->label('مؤكد')->boolean(),
                Tables\Columns\ToggleColumn::make('is_approved')->label('ظاهر'),
                Tables\Columns\ToggleColumn::make('is_featured')->label('الرئيسية'),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_approved')->label('ظاهر')->placeholder('الكل')->trueLabel('ظاهر')->falseLabel('مستني مراجعة'),
                Tables\Filters\SelectFilter::make('product')->label('المنتج')->relationship('product', 'name'),
            ])
            ->actions([
                Tables\Actions\Action::make('ai_reply')->label('مسودة رد')->icon('heroicon-o-sparkles')->color('gray')
                    ->action(function (Review $record): void {
                        $draft = app(AdminCopyStudio::class)->reviewReplyDraft((string) $record->body, (int) $record->rating);
                        Notification::make()
                            ->title('مسودة رد بالذكاء')
                            ->body($draft['draft'] ?? '—')
                            ->persistent()
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('approve')->label('اعتمد')->icon('heroicon-o-check')->color('success')
                    ->visible(fn (Review $r) => ! $r->is_approved)->action(fn (Review $r) => $r->update(['is_approved' => true])),
                Tables\Actions\EditAction::make()->label(''),
                Tables\Actions\DeleteAction::make()->label(''),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('approve')->label('اعتمد المختار')->icon('heroicon-o-check')
                    ->action(fn ($records) => $records->each->update(['is_approved' => true])),
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageReviews::route('/')];
    }
}
