<?php

namespace App\Filament\Pages;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Variant;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Reports extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?string $navigationGroup = 'التقارير والظهور';

    protected static ?string $navigationLabel = 'التقارير';

    protected static ?string $title = 'التقارير';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.reports';

    public ?array $data = [];

    public string $exportSection = 'orders';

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
            Forms\Components\Grid::make(3)->schema([
                Forms\Components\DatePicker::make('from')->label('من')->native(false)->required()->live(),
                Forms\Components\DatePicker::make('to')->label('إلى')->native(false)->required()->live(),
                Forms\Components\Select::make('preset')->label('اختصار')->live()
                    ->placeholder('اختر فترة')
                    ->options([
                        'today' => 'النهارده',
                        '7' => 'آخر 7 أيام',
                        '30' => 'آخر 30 يوم',
                        'month' => 'الشهر الحالي',
                        'last_month' => 'الشهر اللي فات',
                    ])
                    ->afterStateUpdated(function (?string $state, Set $set) {
                        if (! $state) {
                            return;
                        }
                        [$from, $to] = match ($state) {
                            'today' => [today(), today()],
                            '7' => [today()->subDays(6), today()],
                            '30' => [today()->subDays(29), today()],
                            'month' => [now()->startOfMonth(), today()],
                            'last_month' => [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()],
                            default => [now()->startOfMonth(), today()],
                        };
                        $set('from', $from->toDateString());
                        $set('to', $to->toDateString());
                    }),
            ]),
        ]);
    }

    protected function fromDate(): string
    {
        return $this->data['from'] ?? now()->startOfMonth()->toDateString();
    }

    protected function toDate(): string
    {
        return $this->data['to'] ?? now()->toDateString();
    }

    protected function ordersQuery()
    {
        return Order::query()
            ->whereDate('created_at', '>=', $this->fromDate())
            ->whereDate('created_at', '<=', $this->toDate());
    }

    /** @return array{orders:int, sales:int, avg:int, delivery_rate:?int, new:int, cancelled:int} */
    public function getSummaryProperty(): array
    {
        $base = $this->ordersQuery();
        $orders = (clone $base)->count();
        $sales = (int) (clone $base)->whereIn('status', OrderStatus::counted())->sum('total');
        $salesCount = (clone $base)->whereIn('status', OrderStatus::counted())->count();
        $avg = $salesCount ? (int) round($sales / $salesCount) : 0;
        $finished = (clone $base)->whereIn('status', [OrderStatus::Delivered->value, OrderStatus::Cancelled->value, OrderStatus::Returned->value]);
        $finishedCount = (clone $finished)->count();
        $delivered = (clone $finished)->where('status', OrderStatus::Delivered)->count();
        $deliveryRate = $finishedCount ? (int) round($delivered / $finishedCount * 100) : null;

        return [
            'orders' => $orders,
            'sales' => $sales,
            'avg' => $avg,
            'delivery_rate' => $deliveryRate,
            'new' => (clone $base)->where('status', OrderStatus::New)->count(),
            'cancelled' => (clone $base)->whereIn('status', [OrderStatus::Cancelled->value, OrderStatus::Returned->value])->count(),
        ];
    }

    public function getByChannelProperty(): Collection
    {
        return $this->ordersQuery()
            ->selectRaw("coalesce(nullif(utm_source, ''), 'مباشر') as channel, count(*) as orders, sum(case when status in (?, ?, ?) then total else 0 end) as sales", OrderStatus::counted())
            ->groupBy('channel')
            ->orderByDesc('orders')
            ->get();
    }

    public function getByGovernorateProperty(): Collection
    {
        return Order::query()
            ->whereDate('orders.created_at', '>=', $this->fromDate())
            ->whereDate('orders.created_at', '<=', $this->toDate())
            ->leftJoin('governorates', 'governorates.id', '=', 'orders.governorate_id')
            ->selectRaw("coalesce(governorates.name, 'غير محدد') as name, count(*) as orders, sum(case when orders.status in (?, ?, ?) then orders.total else 0 end) as sales", OrderStatus::counted())
            ->groupBy('name')
            ->orderByDesc('orders')
            ->get();
    }

    public function getByProductProperty(): Collection
    {
        $rows = OrderItem::query()
            ->whereHas('order', fn ($q) => $q
                ->whereDate('created_at', '>=', $this->fromDate())
                ->whereDate('created_at', '<=', $this->toDate())
                ->whereIn('status', array_merge(OrderStatus::counted(), [OrderStatus::New->value])))
            ->with(['variant.product'])
            ->selectRaw('product_name, variant_name, variant_id, sum(qty) as qty, sum(line_total) as revenue')
            ->groupBy('product_name', 'variant_name', 'variant_id')
            ->orderByDesc('revenue')
            ->limit(40)
            ->get();

        return $rows->map(function (OrderItem $row) {
            $cost = $this->estimateCost($row);
            $margin = $cost !== null ? (int) $row->revenue - $cost : null;

            return (object) [
                'product_name' => $row->product_name,
                'variant_name' => $row->variant_name,
                'qty' => (int) $row->qty,
                'revenue' => (int) $row->revenue,
                'cost' => $cost,
                'margin' => $margin,
                'is_offer' => (bool) $row->variant?->is_offer,
            ];
        });
    }

    public function getCatalogProperty(): array
    {
        return [
            'products_active' => Product::where('is_active', true)->count(),
            'products_inactive' => Product::where('is_active', false)->count(),
            'offers_live' => Variant::offers()->count(),
            'offers_total' => Variant::where('is_offer', true)->count(),
            'missing_meta' => Product::where('is_active', true)
                ->where(function ($q) {
                    $q->whereNull('meta_title')->orWhere('meta_title', '')
                        ->orWhereNull('meta_description')->orWhere('meta_description', '');
                })->count(),
            'missing_cost' => Variant::query()
                ->where('is_active', true)
                ->whereNull('cost')
                ->whereHas('product', fn ($q) => $q->where('is_active', true)->whereNull('cost_per_gram'))
                ->count(),
        ];
    }

    private function estimateCost(OrderItem $row): ?int
    {
        $qty = max(1, (int) $row->qty);
        $variant = $row->variant;

        // Packs / offers: use the explicit variant cost when present.
        if ($variant && $variant->cost !== null) {
            return (int) $variant->cost * $qty;
        }

        $product = $variant?->product;
        if (! $product || $product->cost_per_gram === null) {
            return null;
        }

        $grams = null;
        if (preg_match('/(\d+(?:\.\d+)?)\s*جرام/u', (string) $row->variant_name, $m)) {
            $grams = (float) $m[1];
        } elseif (preg_match('/(\d+(?:\.\d+)?)\s*كيلو/u', (string) $row->variant_name, $m)) {
            $grams = (float) $m[1] * 1000;
        }

        if ($grams === null || $grams <= 0) {
            return null;
        }

        return (int) round($product->cost_per_gram * $grams * $qty);
    }

    public function exportCsv(): StreamedResponse
    {
        $section = $this->exportSection;
        $filename = 'sanad-report-'.$section.'-'.$this->fromDate().'-'.$this->toDate().'.csv';

        return response()->streamDownload(function () use ($section) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            if ($section === 'channels') {
                fputcsv($out, ['القناة', 'الطلبات', 'المبيعات']);
                foreach ($this->byChannel as $row) {
                    fputcsv($out, [$row->channel, $row->orders, $row->sales]);
                }
            } elseif ($section === 'governorates') {
                fputcsv($out, ['المحافظة', 'الطلبات', 'المبيعات']);
                foreach ($this->byGovernorate as $row) {
                    fputcsv($out, [$row->name, $row->orders, $row->sales]);
                }
            } elseif ($section === 'products') {
                fputcsv($out, ['المنتج', 'المتغير', 'عرض؟', 'الكمية', 'الإيراد', 'تكلفة تقديرية', 'هامش تقديري']);
                foreach ($this->byProduct as $row) {
                    fputcsv($out, [
                        $row->product_name,
                        $row->variant_name,
                        $row->is_offer ? 'نعم' : 'لا',
                        $row->qty,
                        $row->revenue,
                        $row->cost ?? '',
                        $row->margin ?? '',
                    ]);
                }
            } else {
                fputcsv($out, ['الكود', 'التاريخ', 'العميل', 'الهاتف', 'المحافظة', 'الحالة', 'القناة', 'الإجمالي']);
                $this->ordersQuery()->with('governorate')->orderBy('id')->chunk(200, function ($orders) use ($out) {
                    foreach ($orders as $o) {
                        fputcsv($out, [
                            $o->code,
                            $o->created_at?->format('Y-m-d H:i'),
                            $o->customer_name,
                            $o->phone,
                            $o->governorate?->name,
                            $o->status?->getLabel(),
                            $o->utm_source ?: 'مباشر',
                            $o->total,
                        ]);
                    }
                });
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportOrders(): StreamedResponse
    {
        $this->exportSection = 'orders';

        return $this->exportCsv();
    }

    public function exportChannels(): StreamedResponse
    {
        $this->exportSection = 'channels';

        return $this->exportCsv();
    }

    public function exportGovernorates(): StreamedResponse
    {
        $this->exportSection = 'governorates';

        return $this->exportCsv();
    }

    public function exportProducts(): StreamedResponse
    {
        $this->exportSection = 'products';

        return $this->exportCsv();
    }
}
