<?php

namespace App\Filament\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\OfferResource;
use App\Filament\Resources\OrderResource;
use App\Filament\Resources\ReviewResource;
use App\Filament\Resources\SalesRequestResource;
use App\Models\Order;
use App\Models\Review;
use App\Models\SalesRequest;
use App\Models\Variant;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Schema;

class DailyOps extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationGroup = 'التشغيل';

    protected static ?string $navigationLabel = 'مهام اليوم';

    protected static ?string $title = 'مهام اليوم';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.daily-ops';

    public function getTasksProperty(): array
    {
        $staleNew = Order::query()->where('status', OrderStatus::New)->where('created_at', '<', now()->subHours(2))->count();
        $confirmed = Order::query()->where('status', OrderStatus::Confirmed)->count();
        $shipped = Order::query()->where('status', OrderStatus::Shipped)->count();
        $awaitingCollection = Order::query()->awaitingCollection()->count();
        $lowStock = 0;
        try {
            if (Schema::hasColumn('variants', 'stock')) {
                $lowStock = Variant::query()->whereNotNull('stock')->where('is_active', true)
                    ->where(function ($q) {
                        $q->where('stock', '<=', 0)
                            ->orWhereColumn('stock', '<=', 'low_stock_threshold')
                            ->orWhere(fn ($x) => $x->whereNull('low_stock_threshold')->where('stock', '<=', 5));
                    })->count();
            }
        } catch (\Throwable) {
            $lowStock = 0;
        }
        $reviews = Review::where('is_approved', false)->count();
        $expiring = Variant::query()->where('is_offer', true)->where('is_active', true)
            ->whereNotNull('offer_ends_at')->whereBetween('offer_ends_at', [now(), now()->addDays(7)])->count();
        $overdue = SalesRequest::overdue()->count();
        $duplicates = DuplicateOrders::duplicateGroups(24)->count();
        $reorders = ReorderReminders::dueRows()->count();

        return [
            ['key' => 'stale', 'done' => $staleNew === 0, 'label' => 'طلبات جديدة متأخرة', 'count' => $staleNew, 'url' => OrderResource::getUrl('index', ['tableFilters' => ['status' => ['value' => 'new']]])],
            ['key' => 'confirmed', 'done' => $confirmed === 0, 'label' => 'طلبات متأكدة جاهزة للشحن', 'count' => $confirmed, 'url' => OrderResource::getUrl('index')],
            ['key' => 'shipped', 'done' => true, 'label' => 'طلبات في الطريق', 'count' => $shipped, 'url' => OrderResource::getUrl('index'), 'info' => true],
            ['key' => 'collection', 'done' => $awaitingCollection === 0, 'label' => 'طلبات لم يتم تحصيلها', 'count' => $awaitingCollection, 'url' => OrderResource::getUrl('index', ['activeTab' => 'awaiting_collection'])],
            ['key' => 'stock', 'done' => $lowStock === 0, 'label' => 'مخزون منخفض / نفد', 'count' => $lowStock, 'url' => InventoryHub::getUrl()],
            ['key' => 'reviews', 'done' => $reviews === 0, 'label' => 'تقييمات مستنية مراجعة', 'count' => $reviews, 'url' => ReviewResource::getUrl()],
            ['key' => 'offers', 'done' => $expiring === 0, 'label' => 'عروض تنتهي خلال أسبوع', 'count' => $expiring, 'url' => OfferResource::getUrl()],
            ['key' => 'sales', 'done' => $overdue === 0, 'label' => 'متابعات مبيعات متأخرة', 'count' => $overdue, 'url' => SalesRequestResource::getUrl()],
            ['key' => 'dupes', 'done' => $duplicates === 0, 'label' => 'طلبات مكررة (٢٤ ساعة)', 'count' => $duplicates, 'url' => DuplicateOrders::getUrl()],
            ['key' => 'reorder', 'done' => $reorders === 0, 'label' => 'تذكير إعادة طلب مستحق', 'count' => $reorders, 'url' => ReorderReminders::getUrl()],
        ];
    }

    public function getProgressProperty(): array
    {
        $tasks = collect($this->tasks)->where('info', '!=', true);
        $total = $tasks->count();
        $done = $tasks->where('done', true)->count();

        return [
            'done' => $done,
            'total' => $total,
            'percent' => $total ? (int) round(($done / $total) * 100) : 100,
        ];
    }
}
