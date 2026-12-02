<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OfferResource\Pages;
use App\Models\Variant;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * "العروض": every variant flagged as an offer, with all its details in one place.
 * An offer is a purchasable option (variant) of a product, so there is no separate table:
 * this resource is a focused view/editor over variants where is_offer = true.
 */
class OfferResource extends Resource
{
    protected static ?string $model = Variant::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'الكتالوج';

    protected static ?string $modelLabel = 'عرض';

    protected static ?string $pluralModelLabel = 'العروض';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('is_offer', true)->with('product');
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Variant::offers()->whereNotNull('price')->reorder()->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'عروض شغالة دلوقتي في المتجر';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('product_id')->label('المنتج')->relationship('product', 'name')
                ->searchable()->preload()->required()->columnSpanFull(),
            Forms\Components\TextInput::make('name')->label('اسم العرض')->required()->maxLength(80)->placeholder('عرض القوة'),
            Forms\Components\TextInput::make('note')->label('محتوى العرض / التفاصيل')->maxLength(160)
                ->placeholder('200 جرام جنسنج + 50 جرام تونكات علي')
                ->helperText('اكتب فيه إيه اللي العميل هياخده في العرض.'),
            Forms\Components\TextInput::make('price')->label('سعر العرض')->numeric()->suffix('ج')->minValue(1)->required(),
            Forms\Components\TextInput::make('old_price')->label('السعر قبل الخصم')->numeric()->suffix('ج')->gt('price')
                ->helperText('اكتبه بس لو ده سعر حقيقي اتباع بيه قبل كده.'),
            Forms\Components\TextInput::make('stock')->label('المخزون')->numeric()->minValue(0)
                ->helperText('فاضي = مش متابع'),
            Forms\Components\DateTimePicker::make('offer_ends_at')->label('العرض ينتهي')->native(false)
                ->helperText('سيبه فاضي لو العرض مفتوح من غير تاريخ نهاية.'),
            Forms\Components\TextInput::make('sort')->label('الترتيب')->numeric()->default(0),
            Forms\Components\Toggle::make('free_shipping')->label('شحن مجاني'),
            Forms\Components\Toggle::make('is_active')->label('العرض شغال')->default(true),
            Forms\Components\FileUpload::make('offer_image')->label('صورة العرض (اختياري)')->image()->imageEditor()
                ->directory('offers')->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->defaultGroup('product.name')
            ->groups([
                Tables\Grouping\Group::make('product.name')->label('المنتج')->collapsible()->titlePrefixedWithLabel(false),
            ])
            ->groupingSettingsHidden()
            ->columns([
                Tables\Columns\ImageColumn::make('image_url')->label('')->square()->size(56),
                Tables\Columns\TextColumn::make('name')->label('العرض')->searchable()->weight('bold')
                    ->description(fn (Variant $record) => $record->product?->name),
                Tables\Columns\TextColumn::make('note')->label('محتوى العرض')->wrap()->placeholder('—')->limit(70),
                Tables\Columns\TextColumn::make('price')->label('السعر')->sortable()->weight('bold')
                    ->formatStateUsing(fn ($state) => $state === null ? 'بدون سعر' : number_format((int) $state).' ج')
                    ->color(fn ($state) => $state === null ? 'warning' : null)
                    ->description(fn (Variant $record) => $record->old_price ? 'بدل '.number_format($record->old_price).' ج' : null),
                Tables\Columns\TextColumn::make('stock')->label('المخزون')
                    ->placeholder('∞')
                    ->color(fn (Variant $r) => $r->isOutOfStock() ? 'danger' : ($r->isLowStock() ? 'warning' : null)),
                Tables\Columns\TextColumn::make('saving')->label('التوفير')
                    ->state(fn (Variant $record) => $record->saving
                        ? number_format($record->saving).' ج · '.round($record->saving / $record->old_price * 100).'%'
                        : null)
                    ->placeholder('—')->badge()->color('success'),
                Tables\Columns\IconColumn::make('free_shipping')->label('شحن مجاني')->boolean()->alignCenter(),
                Tables\Columns\TextColumn::make('offer_ends_at')->label('ينتهي')->sortable()
                    ->formatStateUsing(fn ($state) => $state ? Carbon::parse($state)->translatedFormat('j F · h:i A') : null)
                    ->description(fn (Variant $record) => $record->offer_ends_at?->diffForHumans())
                    ->placeholder('مفتوح'),
                Tables\Columns\TextColumn::make('offer_status')->label('الحالة')->badge()
                    ->state(fn (Variant $record) => $record->offer_status)
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'live' => 'شغال',
                        'ended' => 'انتهى',
                        'paused' => 'موقوف',
                        'noprice' => 'من غير سعر',
                        'hidden' => 'المنتج مخفي',
                        default => $state,
                    })
                    ->color(fn (string $state) => match ($state) {
                        'live' => 'success',
                        'ended' => 'danger',
                        'noprice', 'hidden' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\ToggleColumn::make('is_active')->label('شغال'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('product_id')->label('المنتج')
                    ->options(fn () => \App\Models\Product::orderBy('name')->pluck('name', 'id'))->searchable(),
                Tables\Filters\TernaryFilter::make('free_shipping')->label('شحن مجاني'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('تعديل')->iconButton(),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('view')->label('افتح في المتجر')->icon('heroicon-o-arrow-top-right-on-square')
                        ->url(fn (Variant $record) => route('product', $record->product), shouldOpenInNewTab: true),
                    Tables\Actions\Action::make('remove')->label('شيل من العروض')->icon('heroicon-o-x-circle')->color('danger')
                        ->requiresConfirmation()
                        ->modalDescription('الاختيار هيفضل موجود في المنتج بسعره العادي، بس هيختفي من صفحة العروض.')
                        ->action(fn (Variant $record) => $record->update(['is_offer' => false, 'offer_ends_at' => null])),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('pause')->label('وقّف العروض')->icon('heroicon-o-pause-circle')
                        ->action(fn ($records) => $records->each->update(['is_active' => false]))->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('resume')->label('شغّل العروض')->icon('heroicon-o-play-circle')
                        ->action(fn ($records) => $records->each->update(['is_active' => true]))->deselectRecordsAfterCompletion(),
                ]),
            ])
            ->emptyStateHeading('مفيش عروض لسه')
            ->emptyStateDescription('اضغط «عرض جديد» وحدد المنتج والسعر والتفاصيل.')
            ->emptyStateIcon('heroicon-o-tag');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageOffers::route('/')];
    }
}
