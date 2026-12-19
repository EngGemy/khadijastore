<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Pages\DuplicateOrders;
use App\Filament\Pages\InventoryHub;
use App\Filament\Pages\ReorderReminders;
use App\Filament\Resources\OrderResource;
use App\Filament\Resources\ReviewResource;
use App\Models\Order;
use App\Models\Review;
use App\Models\Variant;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Schema;

class AlertsOverview extends Widget
{
    protected static bool $isDiscovered = false;

    protected static string $view = 'filament.widgets.alerts-overview';

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $pollingInterval = '60s';

    public function getAlertsProperty(): array
    {
        $alerts = [];

        $stale = Order::query()->where('status', OrderStatus::New)->where('created_at', '<', now()->subHours(2))->count();
        if ($stale) {
            $alerts[] = ['level' => 'danger', 'label' => "{$stale} طلب جديد متأخر أكتر من ساعتين", 'url' => OrderResource::getUrl('index', ['tableFilters' => ['stale_new' => ['isActive' => true]]])];
        }

        if (Schema::hasColumn('variants', 'stock')) {
            $low = Variant::query()->whereNotNull('stock')->where('is_active', true)
                ->where(fn ($q) => $q->where('stock', '<=', 0)
                    ->orWhereColumn('stock', '<=', 'low_stock_threshold')
                    ->orWhere(fn ($x) => $x->whereNull('low_stock_threshold')->where('stock', '<=', 5)))
                ->count();
            if ($low) {
                $alerts[] = ['level' => 'warning', 'label' => "{$low} صنف مخزونه منخفض أو نفد", 'url' => InventoryHub::getUrl()];
            }
        }

        $dupes = DuplicateOrders::duplicateGroups(24)->count();
        if ($dupes) {
            $alerts[] = ['level' => 'warning', 'label' => "{$dupes} مجموعة طلبات مكررة خلال ٢٤ ساعة", 'url' => DuplicateOrders::getUrl()];
        }

        $reviews = Review::where('is_approved', false)->count();
        if ($reviews) {
            $alerts[] = ['level' => 'info', 'label' => "{$reviews} تقييم مستني اعتماد", 'url' => ReviewResource::getUrl()];
        }

        $reorders = ReorderReminders::dueRows()->count();
        if ($reorders) {
            $alerts[] = ['level' => 'info', 'label' => "{$reorders} عميل قرب معاد تجديد طلبه", 'url' => ReorderReminders::getUrl()];
        }

        return $alerts;
    }
}
