<?php

namespace App\Filament\Resources;

use App\Enums\SalesRequestStatus;
use App\Enums\SalesRequestType;
use App\Filament\Resources\SalesRequestResource\Pages;
use App\Models\Order;
use App\Models\Product;
use App\Models\SalesRequest;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

class SalesRequestResource extends Resource
{
    protected static ?string $model = SalesRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-phone-arrow-up-right';

    protected static ?string $navigationGroup = 'المبيعات';

    protected static ?string $navigationLabel = 'المتابعات';

    protected static ?string $modelLabel = 'متابعة';

    protected static ?string $pluralModelLabel = 'المتابعات';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'customer_name';

    public static function getNavigationBadge(): ?string
    {
        $n = SalesRequest::overdue()->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'متابعات متأخرة لازم تتعمل النهارده';
    }

    public static function form(Form $form): Form
    {
        return $form->columns(3)->schema([
            Forms\Components\Group::make()->columnSpan(2)->schema([
                Forms\Components\Section::make('إيه نوع التواصل؟')->schema([
                    Forms\Components\ToggleButtons::make('type')->label('')
                        ->options(SalesRequestType::class)->default(SalesRequestType::Call->value)
                        ->inline()->grouped()->required()->live()
                        ->columnSpanFull(),
                ]),

                Forms\Components\Section::make('العميل')->columns(2)->schema([
                    Forms\Components\Select::make('order_id')->label('دوّر على عميل من الطلبات (اختياري)')
                        ->placeholder('اكتب اسم أو موبايل أو رقم طلب…')
                        ->searchable()
                        ->columnSpanFull()
                        ->getSearchResultsUsing(fn (string $search) => Order::query()
                            ->where(fn (Builder $q) => $q->where('customer_name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%")
                                ->orWhere('code', 'like', "%{$search}%"))
                            ->latest()->limit(15)->get()
                            ->mapWithKeys(fn (Order $o) => [$o->id => self::orderLabel($o)]))
                        ->getOptionLabelUsing(fn ($value) => ($o = Order::find($value)) ? self::orderLabel($o) : null)
                        ->noSearchResultsMessage('مفيش طلب بالاسم ده، اكتب البيانات يدوي تحت')
                        ->searchPrompt('ابدأ اكتب…')
                        ->live()
                        ->afterStateUpdated(function (Set $set, ?string $state) {
                            if ($o = Order::find($state)) {
                                $set('customer_name', $o->customer_name);
                                $set('country_code', $o->country_code ?: 'EG');
                                $set('phone', phone_display_local($o->phone, $o->country_code ?: 'EG') ?? $o->phone);
                            }
                        }),
                    Forms\Components\TextInput::make('customer_name')->label('الاسم')->required()->maxLength(80)
                        ->live(onBlur: true),
                    Forms\Components\Select::make('country_code')
                        ->label('الدولة')
                        ->options(fn () => country_options())
                        ->default('EG')
                        ->required()
                        ->searchable()
                        ->live(),
                    Forms\Components\TextInput::make('phone')->label('الموبايل')->tel()->required()
                        ->prefix(fn (Get $get) => '+'.(country_dial($get('country_code') ?: 'EG') ?: ''))
                        ->placeholder(fn (Get $get) => ($get('country_code') ?: 'EG') === 'EG' ? '010xxxxxxxx' : '5xxxxxxxx')
                        ->extraInputAttributes(['dir' => 'ltr', 'class' => 'text-right'])
                        ->live(onBlur: true)
                        ->dehydrateStateUsing(function (?string $state, Get $get) {
                            $country = detect_phone_country($state) ?: ($get('country_code') ?: 'EG');

                            return normalize_phone($state, $country) ?? $state;
                        })
                        ->formatStateUsing(fn (?string $state, Get $get) => phone_display_local($state, $get('country_code') ?: 'EG') ?? $state)
                        ->rule(fn (Get $get) => function (string $attribute, $value, $fail) use ($get) {
                            $country = detect_phone_country((string) $value) ?: ($get('country_code') ?: 'EG');
                            if (! normalize_phone((string) $value, $country)) {
                                $fail($country === 'EG'
                                    ? 'رقم الموبايل لازم يكون مصري صحيح (010/011/012/015)'
                                    : 'رقم الموبايل غير صالح');
                            }
                        })
                        ->suffixActions([
                            Action::make('wa')->icon('heroicon-m-chat-bubble-left-right')->color('success')->tooltip('واتساب')
                                ->url(fn (?string $state, Get $get) => SalesRequest::waLink((string) $state, '', $get('country_code') ?: 'EG'), shouldOpenInNewTab: true)
                                ->hidden(fn (?string $state) => strlen(preg_replace('/\D/', '', (string) $state)) < 8),
                            Action::make('call')->icon('heroicon-m-phone')->tooltip('اتصال')
                                ->url(fn (?string $state, Get $get) => 'tel:'.(phone_display_local($state, $get('country_code') ?: 'EG') ?? $state))
                                ->hidden(fn (?string $state) => strlen(preg_replace('/\D/', '', (string) $state)) < 8),
                        ]),
                ]),

                Forms\Components\Section::make('الموعد')->columns(2)->schema([
                    Forms\Components\ToggleButtons::make('quick_when')->label('اختار بسرعة')
                        ->options(SalesRequest::PRESETS)->inline()->grouped()->dehydrated(false)->columnSpanFull()
                        ->afterStateUpdated(function (Set $set, ?string $state) {
                            if ($state) {
                                $set('scheduled_at', SalesRequest::presetAt($state)->format('Y-m-d H:i:s'));
                            }
                        })
                        ->live(),
                    Forms\Components\DateTimePicker::make('scheduled_at')->label('الميعاد بالظبط')
                        ->native(false)->seconds(false)->minutesStep(15)
                        ->displayFormat('l j F · h:i A')
                        ->live(),
                    Forms\Components\Placeholder::make('preview')->label('هيبقى كده')->columnSpanFull()
                        ->content(fn (Get $get) => self::preview($get)),
                ]),
            ]),

            Forms\Components\Group::make()->schema([
                Forms\Components\Section::make('الحالة')->schema([
                    Forms\Components\ToggleButtons::make('status')->label('')
                        ->options(SalesRequestStatus::class)->default(SalesRequestStatus::Open->value)
                        ->inline()->grouped()->required(),
                    Forms\Components\Select::make('assigned_to')->label('المسؤول')
                        ->relationship('assignee', 'name')->default(fn () => auth()->id())->searchable()->preload(),
                    Forms\Components\Select::make('product_id')->label('بيسأل عن منتج؟')
                        ->options(fn () => Product::orderBy('name')->pluck('name', 'id'))
                        ->searchable()->placeholder('مش محدد'),
                ]),
                Forms\Components\Section::make('التفاصيل')->schema([
                    Forms\Components\Textarea::make('message')->label('اللي كتبه العميل')->rows(3)
                        ->placeholder('هيظهر هنا لو جت من الموقع'),
                    Forms\Components\Textarea::make('notes')->label('ملاحظات داخلية')->rows(3)
                        ->placeholder('اتفقنا على إيه؟ هيجرّب إيه؟ هيرجع إمتى؟'),
                ]),
                Forms\Components\Section::make('معلومات')->collapsed()->schema([
                    Forms\Components\Placeholder::make('source')->label('المصدر')
                        ->content(fn (?SalesRequest $r) => $r?->source === 'site' ? 'من الموقع' : 'أضافها فريق المبيعات'),
                    Forms\Components\Placeholder::make('created_at')->label('اتسجلت')
                        ->content(fn (?SalesRequest $r) => $r?->created_at?->translatedFormat('Y/m/d · h:i A') ?? '—'),
                    Forms\Components\Placeholder::make('completed_at')->label('اتعملت')
                        ->content(fn (?SalesRequest $r) => $r?->completed_at?->translatedFormat('Y/m/d · h:i A') ?? '—'),
                ]),
            ]),
        ]);
    }

    private static function orderLabel(Order $o): string
    {
        return $o->customer_name.' · '.$o->phone.' · '.$o->code;
    }

    /** A live sentence that says exactly what is about to be saved. */
    private static function preview(Get $get): HtmlString
    {
        $type = SalesRequestType::tryFrom((string) $get('type'));
        $name = e(trim((string) $get('customer_name')) ?: '…');
        $when = $get('scheduled_at') ? Carbon::parse($get('scheduled_at'))->locale('ar')->translatedFormat('l j F · h:i A') : 'مش محدد الميعاد';

        $what = match ($type) {
            SalesRequestType::Consultation => 'استشارة مع',
            SalesRequestType::Call => 'مكالمة مع',
            SalesRequestType::FollowUp => 'متابعة طلب مع',
            default => 'تواصل مع',
        };

        $bg = $type?->getColor() === 'warning' ? '#D9A441' : ($type?->getColor() === 'info' ? '#3b82f6' : '#2C4702');

        return new HtmlString(
            '<div style="border-radius:16px;padding:14px 16px;border:1px solid '.$bg.'55;background:'.$bg.'14;font-size:15px;line-height:1.9">'
            .'<span style="font-weight:700">'.$what.' '.$name.'</span>'
            .'<br><span style="opacity:.8">'.e($when).'</span>'
            .'</div>'
        );
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('scheduled_at', 'asc')
            ->poll('30s')
            ->columns([
                Tables\Columns\TextColumn::make('type')->label('النوع')->badge(),
                Tables\Columns\TextColumn::make('customer_name')->label('العميل')->searchable(['customer_name', 'phone'])
                    ->weight('bold')
                    ->description(fn (SalesRequest $r) => $r->phone),
                Tables\Columns\TextColumn::make('scheduled_at')->label('الميعاد')->sortable()
                    ->formatStateUsing(fn ($state, SalesRequest $r) => $r->dueLabel())
                    ->description(fn (SalesRequest $r) => $r->scheduled_at?->translatedFormat('D j M · h:i A'))
                    ->color(fn (SalesRequest $r) => $r->dueColor())
                    ->icon(fn (SalesRequest $r) => $r->isOverdue() ? 'heroicon-m-exclamation-triangle' : null),
                Tables\Columns\TextColumn::make('product.name')->label('المنتج')->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('order.code')->label('الطلب')->placeholder('—')
                    ->fontFamily('mono')->copyable()->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('status')->label('الحالة')->badge(),
                Tables\Columns\TextColumn::make('source')->label('المصدر')->badge()
                    ->formatStateUsing(fn (string $state) => $state === 'site' ? 'من الموقع' : 'يدوي')
                    ->color(fn (string $state) => $state === 'site' ? 'primary' : 'gray'),
                Tables\Columns\TextColumn::make('assignee.name')->label('المسؤول')->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')->label('النوع')->options(SalesRequestType::class)->multiple(),
                Tables\Filters\SelectFilter::make('status')->label('الحالة')->options(SalesRequestStatus::class),
                Tables\Filters\SelectFilter::make('source')->label('المصدر')->options(['site' => 'من الموقع', 'manual' => 'يدوي']),
            ])
            ->actions([
                Tables\Actions\Action::make('done')->label('')->tooltip('اتعملت')->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (SalesRequest $r) => $r->status === SalesRequestStatus::Open)
                    ->action(function (SalesRequest $r) {
                        $r->update(['status' => SalesRequestStatus::Done]);
                        Notification::make()->title("تمت متابعة {$r->customer_name}")->success()->send();
                    }),
                Tables\Actions\Action::make('wa')->label('')->tooltip('واتساب')->icon('heroicon-o-chat-bubble-left-right')->color('success')
                    ->url(fn (SalesRequest $r) => $r->whatsapp_url, shouldOpenInNewTab: true),
                Tables\Actions\Action::make('call')->label('')->tooltip('اتصال')->icon('heroicon-o-phone')->color('gray')
                    ->url(fn (SalesRequest $r) => 'tel:'.$r->phone),
                Tables\Actions\Action::make('reschedule')->label('')->tooltip('أجّل الموعد')->icon('heroicon-o-calendar-days')->color('gray')
                    ->visible(fn (SalesRequest $r) => $r->status === SalesRequestStatus::Open)
                    ->modalHeading(fn (SalesRequest $r) => 'أجّل متابعة '.$r->customer_name)
                    ->modalSubmitActionLabel('حفظ الموعد')
                    ->form([
                        Forms\Components\ToggleButtons::make('when')->label('اختار بسرعة')
                            ->options(SalesRequest::PRESETS)->inline()->grouped()->live()
                            ->afterStateUpdated(fn (Set $set, ?string $state) => $state ? $set('custom', null) : null),
                        Forms\Components\DateTimePicker::make('custom')->label('أو ميعاد مخصص')
                            ->native(false)->seconds(false)->minutesStep(15)->displayFormat('l j F · h:i A')
                            ->afterStateUpdated(fn (Set $set) => $set('when', null)),
                    ])
                    ->action(function (SalesRequest $r, array $data) {
                        $at = $data['custom'] ?: ($data['when'] ? SalesRequest::presetAt($data['when']) : null);
                        if (! $at) {
                            Notification::make()->title('اختار ميعاد الأول')->warning()->send();

                            return;
                        }
                        $r->update(['scheduled_at' => $at]);
                        Notification::make()->title('اتأجلت المتابعة')->body(Carbon::parse($at)->locale('ar')->translatedFormat('l j F · h:i A'))->success()->send();
                    }),
                Tables\Actions\EditAction::make()->label(''),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('done')->label('اتعملت')->icon('heroicon-o-check-circle')->color('success')
                        ->action(fn (Collection $records) => $records->each->update(['status' => SalesRequestStatus::Done]))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-phone-arrow-up-right')
            ->emptyStateHeading('مفيش متابعات مستنية')
            ->emptyStateDescription('لما حد يطلب استشارة أو مكالمة من الموقع، أو تضيف متابعة يدوي، هتلاقيها هنا.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSalesRequests::route('/'),
            'create' => Pages\CreateSalesRequest::route('/create'),
            'edit' => Pages\EditSalesRequest::route('/{record}/edit'),
        ];
    }
}
