<?php

namespace App\Filament\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\WhatsappTemplate;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class ReorderReminders extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-bell-alert';

    protected static ?string $navigationGroup = 'المبيعات';

    protected static ?string $navigationLabel = 'تذكير إعادة الطلب';

    protected static ?string $title = 'تذكير إعادة الطلب';

    protected static ?int $navigationSort = 7;

    protected static string $view = 'filament.pages.reorder-reminders';

    public static function getNavigationBadge(): ?string
    {
        $n = static::dueRows()->count();

        return $n ? (string) $n : null;
    }

    /** @return Collection<int, object> */
    public static function dueRows(): Collection
    {
        $delivered = Order::query()
            ->with(['items.variant.product', 'customer'])
            ->where('status', OrderStatus::Delivered)
            ->where('delivered_at', '>=', now()->subDays(120))
            ->where('delivered_at', '<=', now()->subDays(10))
            ->orderByDesc('delivered_at')
            ->limit(200)
            ->get();

        $template = WhatsappTemplate::query()->where('slug', 'reorder')->where('is_active', true)->first();

        return $delivered->map(function (Order $order) use ($template) {
            $daysSupply = 0;
            foreach ($order->items as $item) {
                $product = $item->variant?->product;
                if (! $product || ! $product->hasUsageScheduleDefaults()) {
                    continue;
                }
                $grams = self::guessGrams($item);
                if ($grams <= 0) {
                    continue;
                }
                $dose = max(0.1, (float) $product->dose_grams);
                $cycle = max(1, (int) $product->take_days + (int) $product->rest_days);
                $daily = $dose * ((int) $product->take_days / $cycle);
                if ($daily <= 0) {
                    continue;
                }
                $daysSupply = max($daysSupply, (int) ceil($grams / $daily));
            }

            if ($daysSupply <= 0) {
                $daysSupply = 30;
            }

            $dueAt = $order->delivered_at?->copy()->addDays($daysSupply);
            // Show if due within the past 14 days or the next 7 days.
            if (! $dueAt || $dueAt->lt(now()->subDays(14)) || $dueAt->gt(now()->addDays(7))) {
                return null;
            }

            $later = Order::query()
                ->where('phone', $order->phone)
                ->where('id', '>', $order->id)
                ->whereIn('status', OrderStatus::counted())
                ->exists();
            if ($later) {
                return null;
            }

            return (object) [
                'order' => $order,
                'due_at' => $dueAt,
                'days_supply' => $daysSupply,
                'edit_url' => OrderResource::getUrl('edit', ['record' => $order]),
                'wa_url' => $template ? $template->waUrl($order) : $order->whatsapp_url,
            ];
        })->filter()->sortBy('due_at')->values();
    }

    protected static function guessGrams(OrderItem $item): float
    {
        $name = $item->variant_name.' '.$item->variant?->name;
        if (preg_match('/(\d+)\s*جرام/u', $name, $m)) {
            return (float) $m[1] * max(1, (int) $item->qty);
        }
        if (preg_match('/كيلو/u', $name)) {
            return 1000.0 * max(1, (int) $item->qty);
        }

        return 100.0 * max(1, (int) $item->qty);
    }

    public function getRowsProperty(): Collection
    {
        return static::dueRows();
    }
}
