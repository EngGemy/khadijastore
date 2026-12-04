<?php

namespace App\Filament\Pages;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DuplicateOrders extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-duplicate';

    protected static ?string $navigationGroup = 'المبيعات';

    protected static ?string $navigationLabel = 'طلبات مكررة';

    protected static ?string $title = 'كشف الطلبات المكررة';

    protected static ?int $navigationSort = 5;

    protected static string $view = 'filament.pages.duplicate-orders';

    public int $hours = 24;

    public static function getNavigationBadge(): ?string
    {
        $n = static::duplicateGroups(24)->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    /** @return Collection<int, object{phone:string, cnt:int, order_ids:string, codes:string}> */
    public static function duplicateGroups(int $hours): Collection
    {
        return Order::query()
            ->select([
                'phone',
                DB::raw('count(*) as cnt'),
                DB::raw('group_concat(id) as order_ids'),
                DB::raw('group_concat(code) as codes'),
            ])
            ->where('created_at', '>=', now()->subHours($hours))
            ->groupBy('phone')
            ->having('cnt', '>', 1)
            ->orderByDesc('cnt')
            ->get();
    }

    public function getGroupsProperty(): Collection
    {
        return static::duplicateGroups($this->hours)->map(function ($row) {
            $ids = collect(explode(',', (string) $row->order_ids))->filter()->map(fn ($id) => (int) $id);
            $orders = Order::query()->with('items')->whereIn('id', $ids)->orderByDesc('id')->get();

            return (object) [
                'phone' => $row->phone,
                'count' => (int) $row->cnt,
                'orders' => $orders,
                'edit_urls' => $orders->mapWithKeys(fn (Order $o) => [$o->code => OrderResource::getUrl('edit', ['record' => $o])]),
            ];
        });
    }
}
