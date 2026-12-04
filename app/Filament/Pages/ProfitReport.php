<?php

namespace App\Filament\Pages;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProfitReport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'التقارير والظهور';

    protected static ?string $navigationLabel = 'هامش الربح';

    protected static ?string $title = 'تقرير هامش الربح';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.profit-report';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'from' => now()->startOfMonth()->toDateString(),
            'to' => now()->toDateString(),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form->statePath('data')->schema([
            Forms\Components\DatePicker::make('from')->label('من')->native(false)->required()->live(),
            Forms\Components\DatePicker::make('to')->label('إلى')->native(false)->required()->live(),
            Forms\Components\Select::make('preset')->label('اختصار')->live()
                ->placeholder('اختر فترة')
                ->options([
                    '7' => 'آخر 7 أيام',
                    '30' => 'آخر 30 يوم',
                    'month' => 'الشهر الحالي',
                ])
                ->afterStateUpdated(function (?string $state, Set $set) {
                    if (! $state) {
                        return;
                    }
                    [$from, $to] = match ($state) {
                        '7' => [today()->subDays(6), today()],
                        '30' => [today()->subDays(29), today()],
                        default => [now()->startOfMonth(), today()],
                    };
                    $set('from', $from->toDateString());
                    $set('to', $to->toDateString());
                }),
        ])->columns(3);
    }

    protected function fromDate(): string
    {
        return $this->data['from'] ?? now()->startOfMonth()->toDateString();
    }

    protected function toDate(): string
    {
        return $this->data['to'] ?? now()->toDateString();
    }

    public function getSummaryProperty(): array
    {
        $orderIds = Order::query()
            ->whereDate('created_at', '>=', $this->fromDate())
            ->whereDate('created_at', '<=', $this->toDate())
            ->whereIn('status', OrderStatus::counted())
            ->pluck('id');

        $revenue = (int) OrderItem::query()->whereIn('order_id', $orderIds)->sum('line_total');
        $cost = (float) OrderItem::query()
            ->whereIn('order_id', $orderIds)
            ->leftJoin('variants', 'variants.id', '=', 'order_items.variant_id')
            ->selectRaw('coalesce(sum(coalesce(variants.cost, 0) * order_items.qty), 0) as c')
            ->value('c');

        $profit = $revenue - $cost;
        $margin = $revenue > 0 ? (int) round(($profit / $revenue) * 100) : null;
        $missingCost = OrderItem::query()
            ->whereIn('order_id', $orderIds)
            ->where(function ($q) {
                $q->whereNull('variant_id')
                    ->orWhereHas('variant', fn ($v) => $v->whereNull('cost'));
            })
            ->count();

        return [
            'revenue' => $revenue,
            'cost' => (int) round($cost),
            'profit' => (int) round($profit),
            'margin' => $margin,
            'missing_cost' => $missingCost,
            'orders' => $orderIds->count(),
        ];
    }

    public function getByProductProperty(): Collection
    {
        $orderIds = Order::query()
            ->whereDate('created_at', '>=', $this->fromDate())
            ->whereDate('created_at', '<=', $this->toDate())
            ->whereIn('status', OrderStatus::counted())
            ->pluck('id');

        return OrderItem::query()
            ->whereIn('order_id', $orderIds)
            ->leftJoin('variants', 'variants.id', '=', 'order_items.variant_id')
            ->select([
                'order_items.product_name',
                DB::raw('sum(order_items.qty) as qty'),
                DB::raw('sum(order_items.line_total) as revenue'),
                DB::raw('sum(coalesce(variants.cost, 0) * order_items.qty) as cost'),
            ])
            ->groupBy('order_items.product_name')
            ->orderByDesc('revenue')
            ->limit(30)
            ->get()
            ->map(function ($row) {
                $profit = (float) $row->revenue - (float) $row->cost;

                return (object) [
                    'name' => $row->product_name,
                    'qty' => (int) $row->qty,
                    'revenue' => (int) $row->revenue,
                    'cost' => (int) round($row->cost),
                    'profit' => (int) round($profit),
                    'margin' => $row->revenue > 0 ? (int) round(($profit / $row->revenue) * 100) : null,
                ];
            });
    }

    public function getCancelReasonsProperty(): Collection
    {
        return Order::query()
            ->whereDate('created_at', '>=', $this->fromDate())
            ->whereDate('created_at', '<=', $this->toDate())
            ->whereIn('status', [OrderStatus::Cancelled->value, OrderStatus::Returned->value])
            ->whereNotNull('cancel_reason')
            ->select('cancel_reason', DB::raw('count(*) as cnt'))
            ->groupBy('cancel_reason')
            ->orderByDesc('cnt')
            ->get();
    }
}
