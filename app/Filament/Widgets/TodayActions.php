<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Pages\DailyOps;
use App\Filament\Pages\InventoryHub;
use App\Filament\Pages\QuoteBuilder;
use App\Filament\Resources\OrderResource;
use App\Filament\Resources\ReviewResource;
use App\Filament\Resources\SalesRequestResource;
use App\Models\Order;
use App\Models\Review;
use App\Models\SalesRequest;
use App\Models\Variant;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Schema;

class TodayActions extends Widget
{
    protected static bool $isDiscovered = false;

    protected static string $view = 'filament.widgets.today-actions';

    protected int|string|array $columnSpan = 'full';

    protected static ?string $pollingInterval = '30s';

    /** @return list<array{label:string,hint:string,count:?int,url:string,tone:string}> */
    public function getActionsProperty(): array
    {
        $newOrders = Order::query()->where('status', OrderStatus::New)->count();
        $overdue = SalesRequest::overdue()->count();
        $reviews = Review::query()->where('is_approved', false)->count();
        $lowStock = 0;

        if (Schema::hasColumn('variants', 'stock')) {
            $lowStock = Variant::query()->whereNotNull('stock')->where('is_active', true)
                ->where(fn ($q) => $q->where('stock', '<=', 0)
                    ->orWhereColumn('stock', '<=', 'low_stock_threshold')
                    ->orWhere(fn ($x) => $x->whereNull('low_stock_threshold')->where('stock', '<=', 5)))
                ->count();
        }

        return [
            [
                'label' => 'طلب جديد',
                'hint' => 'واتساب أو تليفون',
                'count' => null,
                'url' => OrderResource::getUrl('create'),
                'tone' => 'primary',
            ],
            [
                'label' => 'طلبات مستنية',
                'hint' => 'اتصل أو ابعت واتساب',
                'count' => $newOrders,
                'url' => OrderResource::getUrl('index', ['activeTab' => 'new']),
                'tone' => $newOrders ? 'warning' : 'ok',
            ],
            [
                'label' => 'متابعات متأخرة',
                'hint' => 'مواعيد فاتت',
                'count' => $overdue,
                'url' => SalesRequestResource::getUrl('index'),
                'tone' => $overdue ? 'danger' : 'ok',
            ],
            [
                'label' => 'مهام اليوم',
                'hint' => 'قائمة التشغيل',
                'count' => null,
                'url' => DailyOps::getUrl(),
                'tone' => 'neutral',
            ],
            [
                'label' => 'المخزون',
                'hint' => $lowStock ? 'أصناف ناقصة' : 'المخزون تمام',
                'count' => $lowStock,
                'url' => InventoryHub::getUrl(),
                'tone' => $lowStock ? 'warning' : 'ok',
            ],
            [
                'label' => 'تقييمات',
                'hint' => 'مستنية موافقة',
                'count' => $reviews,
                'url' => ReviewResource::getUrl('index'),
                'tone' => $reviews ? 'warning' : 'ok',
            ],
            [
                'label' => 'عرض سعر',
                'hint' => 'جرعات ودراسة قبل الإرسال',
                'count' => null,
                'url' => QuoteBuilder::getUrl(),
                'tone' => 'neutral',
            ],
        ];
    }
}
