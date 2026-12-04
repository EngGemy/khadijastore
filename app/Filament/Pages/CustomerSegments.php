<?php

namespace App\Filament\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\CustomerResource;
use App\Models\Customer;
use App\Models\Order;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerSegments extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-pie';

    protected static ?string $navigationGroup = 'المبيعات';

    protected static ?string $navigationLabel = 'شرائح العملاء';

    protected static ?string $title = 'شرائح العملاء';

    protected static ?int $navigationSort = 6;

    protected static string $view = 'filament.pages.customer-segments';

    public string $segment = 'loyal';

    /** @return array<string, array{label:string, description:string, count:int}> */
    public function getSummaryProperty(): array
    {
        $new = Customer::query()->where('orders_count', '<=', 1)
            ->where(fn ($q) => $q->whereNull('last_ordered_at')->orWhere('last_ordered_at', '>=', now()->subDays(30)))
            ->count();

        $loyal = Customer::query()->where('orders_count', '>=', 2)
            ->where('last_ordered_at', '>=', now()->subDays(60))
            ->count();

        $atRisk = Customer::query()->where('orders_count', '>=', 1)
            ->whereBetween('last_ordered_at', [now()->subDays(120), now()->subDays(45)])
            ->count();

        $lost = Customer::query()->where('orders_count', '>=', 1)
            ->where('last_ordered_at', '<', now()->subDays(120))
            ->count();

        $vip = Customer::query()->where('tier', 'vip')->count();

        return [
            'new' => ['label' => 'جدد', 'description' => 'أول طلب خلال شهر', 'count' => $new],
            'loyal' => ['label' => 'وفيّين', 'description' => '٢+ طلبات وطلبوا خلال ٦٠ يوم', 'count' => $loyal],
            'at_risk' => ['label' => 'معرّضين للفقدان', 'description' => 'آخر طلب من ٤٥–١٢٠ يوم', 'count' => $atRisk],
            'lost' => ['label' => 'مفقودين', 'description' => 'ما طلبوش من ١٢٠ يوم+', 'count' => $lost],
            'vip' => ['label' => 'VIP', 'description' => 'مُعلَّمين يدويًا', 'count' => $vip],
        ];
    }

    public function getCustomersProperty(): Collection
    {
        $q = Customer::query()->with('governorate')->orderByDesc('last_ordered_at')->limit(100);

        $q = match ($this->segment) {
            'new' => $q->where('orders_count', '<=', 1)
                ->where(fn ($inner) => $inner->whereNull('last_ordered_at')->orWhere('last_ordered_at', '>=', now()->subDays(30))),
            'loyal' => $q->where('orders_count', '>=', 2)->where('last_ordered_at', '>=', now()->subDays(60)),
            'at_risk' => $q->where('orders_count', '>=', 1)
                ->whereBetween('last_ordered_at', [now()->subDays(120), now()->subDays(45)]),
            'lost' => $q->where('orders_count', '>=', 1)->where('last_ordered_at', '<', now()->subDays(120)),
            'vip' => $q->where('tier', 'vip'),
            default => $q->where('orders_count', '>=', 2),
        };

        return $q->get()->map(function (Customer $c) {
            $c->edit_url = CustomerResource::getUrl('edit', ['record' => $c]);
            $c->spent = (int) Order::query()
                ->where(fn ($q) => $q->where('customer_id', $c->id)->orWhere('phone', $c->phone))
                ->whereIn('status', OrderStatus::counted())
                ->sum('total');

            return $c;
        });
    }

    public function export(): StreamedResponse
    {
        $rows = $this->customers;
        $filename = 'customers-'.$this->segment.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, ['الاسم', 'الموبايل', 'الدرجة', 'الطلبات', 'آخر طلب', 'المحافظة']);
            foreach ($rows as $c) {
                fputcsv($out, [
                    $c->name,
                    $c->phone,
                    $c->tierLabel(),
                    $c->orders_count,
                    optional($c->last_ordered_at)->format('Y-m-d'),
                    $c->governorate?->name,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
