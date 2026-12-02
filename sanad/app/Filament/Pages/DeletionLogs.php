<?php

namespace App\Filament\Pages;

use App\Models\Customer;
use App\Models\DeletionLog;
use App\Models\Order;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

class DeletionLogs extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-shield-exclamation';

    protected static ?string $navigationGroup = 'التقارير والظهور';

    protected static ?string $navigationLabel = 'تقرير الحذف';

    protected static ?string $title = 'تقرير الحذف';

    protected static ?int $navigationSort = 40;

    protected static string $view = 'filament.pages.deletion-logs';

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(DeletionLog::query()->latest())
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('وقت الحذف')
                    ->dateTime('Y/m/d g:i a')
                    ->sortable(),
                Tables\Columns\TextColumn::make('subject_type')
                    ->label('النوع')
                    ->badge()
                    ->formatStateUsing(fn (DeletionLog $r) => $r->subjectTypeLabel())
                    ->color(fn (DeletionLog $r) => match ($r->subject_type) {
                        Order::class => 'warning',
                        Customer::class => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('subject_label')
                    ->label('المرجع')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (DeletionLog $r) => '#'.$r->subject_id),
                Tables\Columns\TextColumn::make('user_name')
                    ->label('حذف بواسطة')
                    ->description(fn (DeletionLog $r) => $r->user_email)
                    ->placeholder('غير معروف'),
                Tables\Columns\TextColumn::make('reason')
                    ->label('السبب')
                    ->wrap()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('ip')
                    ->label('IP')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('subject_type')
                    ->label('النوع')
                    ->options([
                        Order::class => 'طلب',
                        Customer::class => 'عميل',
                    ]),
                Tables\Filters\Filter::make('created_at')
                    ->label('التاريخ')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('from')->label('من'),
                        \Filament\Forms\Components\DatePicker::make('until')->label('إلى'),
                    ])
                    ->query(fn (\Illuminate\Database\Eloquent\Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
                        ->when($data['until'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))),
            ])
            ->actions([
                Tables\Actions\Action::make('snapshot')
                    ->label('التفاصيل')
                    ->icon('heroicon-o-document-text')
                    ->modalHeading(fn (DeletionLog $r) => 'بيانات قبل الحذف · '.$r->subject_label)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('إغلاق')
                    ->modalContent(fn (DeletionLog $r) => view('filament.pages.deletion-log-snapshot', [
                        'log' => $r,
                    ])),
            ])
            ->emptyStateHeading('مفيش عمليات حذف مسجّلة')
            ->emptyStateDescription('أي حذف لطلب أو عميل هيظهر هنا مع اسم الأدمن والسبب.');
    }

    public static function getNavigationBadge(): ?string
    {
        $n = DeletionLog::query()->where('created_at', '>=', now()->subDays(7))->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }
}
