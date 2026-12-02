<?php

namespace App\Services;

use App\Models\Order;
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
                $locked->decrement('stock', (int) $item->qty);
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

                Variant::query()->whereKey($variant->id)->increment('stock', (int) $item->qty);
            }

            $order->forceFill(['stock_deducted' => false])->saveQuietly();
        });
    }
}
