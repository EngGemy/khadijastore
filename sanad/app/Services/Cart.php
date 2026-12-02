<?php

namespace App\Services;

use App\Models\Governorate;
use App\Models\Variant;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Session cart: [variant_id => qty]. Prices are always read from the database,
 * never trusted from the browser.
 */
class Cart
{
    private const KEY = 'cart';

    public const MAX_QTY = 20;

    public function raw(): array
    {
        return session(self::KEY, []);
    }

    public function add(int $variantId, int $qty = 1): void
    {
        $cart = $this->raw();
        $next = min(self::MAX_QTY, ($cart[$variantId] ?? 0) + max(1, $qty));
        $this->assertStock($variantId, $next);
        $cart[$variantId] = $next;
        session([self::KEY => $cart]);
    }

    public function set(int $variantId, int $qty): void
    {
        $cart = $this->raw();
        if ($qty <= 0) {
            unset($cart[$variantId]);
        } else {
            $next = min(self::MAX_QTY, $qty);
            $this->assertStock($variantId, $next);
            $cart[$variantId] = $next;
        }
        session([self::KEY => $cart]);
    }

    private function assertStock(int $variantId, int $qty): void
    {
        $variant = Variant::find($variantId);
        if ($variant) {
            app(Inventory::class)->assertAvailable($variant, $qty);
        }
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    public function count(): int
    {
        return array_sum($this->raw());
    }

    /** @return Collection<int, array{variant: Variant, qty: int, line: int}> */
    public function lines(): Collection
    {
        $raw = $this->raw();
        if (! $raw) {
            return collect();
        }

        $variants = Variant::with('product.images')
            ->whereIn('id', array_keys($raw))
            ->where('is_active', true)
            ->whereNotNull('price')
            ->get()
            ->keyBy('id');

        // drop anything that was removed or lost its price since it was added
        $clean = array_intersect_key($raw, $variants->all());
        if ($clean !== $raw) {
            session([self::KEY => $clean]);
        }

        return collect($clean)->map(fn ($qty, $id) => [
            'variant' => $variants[$id],
            'qty' => $qty,
            'line' => $variants[$id]->price * $qty,
        ])->values();
    }

    public function subtotal(): int
    {
        return $this->lines()->sum('line');
    }

    public function shippingFor(?Governorate $gov): int
    {
        if (! $gov) {
            return 0;
        }
        $lines = $this->lines();
        if ($lines->contains(fn ($l) => $l['variant']->free_shipping)) {
            return 0;
        }
        $freeOver = (int) setting('free_shipping_over');
        if ($freeOver && $lines->sum('line') >= $freeOver) {
            return 0;
        }

        return $gov->shipping_fee;
    }

    public function toArray(): array
    {
        return [
            'count' => $this->count(),
            'subtotal' => $this->subtotal(),
            'lines' => $this->lines()->map(fn ($l) => [
                'id' => $l['variant']->id,
                'product' => $l['variant']->product->name,
                'variant' => $l['variant']->name,
                'image' => $l['variant']->image_url,
                'price' => $l['variant']->price,
                'qty' => $l['qty'],
                'line' => $l['line'],
            ])->all(),
        ];
    }
}
