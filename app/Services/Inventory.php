<?php

namespace App\Services;

use App\Models\Order;
use App\Models\StockMovement;
use App\Models\Variant;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Inventory
{
    public function assertAvailable(Variant $variant, int $qty): void
    {
        if (! $variant->tracksStock()) {
            return;
        }

        if ($variant->stock < $qty) {
            $name = $variant->product?->name.' — '.$variant->name;
            throw new RuntimeException($variant->stock <= 0
                ? "خلصت كمية «{$name}»"
                : "المتبقي من «{$name}» هو {$variant->stock} بس");
        }
    }

    public function deductForOrder(Order $order): void
    {
        if ($order->stock_deducted) {
            return;
        }

        DB::transaction(function () use ($order) {
            $order->loadMissing('items.variant');
            foreach ($order->items as $item) {
                $variant = $item->variant;
                if (! $variant || ! $variant->tracksStock()) {
                    continue;
                }

                $locked = Variant::query()->whereKey($variant->id)->lockForUpdate()->first();
                $this->assertAvailable($locked, (int) $item->qty);
                $before = (int) $locked->stock;
                $locked->decrement('stock', (int) $item->qty);
                $this->log(
                    $locked,
                    StockMovement::TYPE_DEDUCT,
                    -(int) $item->qty,
                    $before,
                    $before - (int) $item->qty,
                    'خصم من الطلب '.$order->code,
                    $order->id,
                );
            }

            $order->forceFill(['stock_deducted' => true])->saveQuietly();
        });
    }

    public function restoreForOrder(Order $order): void
    {
        if (! $order->stock_deducted) {
            return;
        }

        DB::transaction(function () use ($order) {
            $order->loadMissing('items.variant');
            foreach ($order->items as $item) {
                $variant = $item->variant;
                if (! $variant || ! $variant->tracksStock()) {
                    continue;
                }

                $locked = Variant::query()->whereKey($variant->id)->lockForUpdate()->first();
                $before = (int) $locked->stock;
                $locked->increment('stock', (int) $item->qty);
                $this->log(
                    $locked,
                    StockMovement::TYPE_RESTORE,
                    (int) $item->qty,
                    $before,
                    $before + (int) $item->qty,
                    'إرجاع من الطلب '.$order->code,
                    $order->id,
                );
            }

            $order->forceFill(['stock_deducted' => false])->saveQuietly();
        });
    }

    /** Manual restock / adjust. Pass absolute new qty or a positive delta via $mode. */
    public function setStock(Variant $variant, int $newQty, string $note = '', string $type = StockMovement::TYPE_ADJUST): Variant
    {
        return DB::transaction(function () use ($variant, $newQty, $note, $type) {
            $locked = Variant::query()->whereKey($variant->id)->lockForUpdate()->firstOrFail();
            $before = $locked->stock;
            $locked->forceFill(['stock' => max(0, $newQty)])->save();
            $after = (int) $locked->stock;
            $delta = $before === null ? $after : ($after - (int) $before);

            $this->log(
                $locked,
                $type,
                $delta,
                $before === null ? null : (int) $before,
                $after,
                $note ?: null,
            );

            return $locked->fresh('product');
        });
    }

    public function adjustBy(Variant $variant, int $delta, string $note = '', string $type = StockMovement::TYPE_RESTOCK): Variant
    {
        $before = $variant->stock;
        $base = $before === null ? 0 : (int) $before;
        $type = $delta >= 0 ? ($type ?: StockMovement::TYPE_RESTOCK) : StockMovement::TYPE_ADJUST;

        return $this->setStock($variant, max(0, $base + $delta), $note, $type);
    }

    protected function log(
        Variant $variant,
        string $type,
        int $delta,
        ?int $before,
        ?int $after,
        ?string $note = null,
        ?int $orderId = null,
    ): void {
        StockMovement::create([
            'variant_id' => $variant->id,
            'order_id' => $orderId,
            'user_id' => auth()->id(),
            'type' => $type,
            'qty_before' => $before,
            'qty_delta' => $delta,
            'qty_after' => $after,
            'note' => $note,
        ]);
    }
}
