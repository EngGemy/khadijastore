<?php

namespace App\Services;

use App\Models\Governorate;
use App\Models\Variant;
use Illuminate\Support\Collection;

/**
 * Session cart: [variant_id => qty]. Prices are always read from the database,
 * never trusted from the browser. Auto pair-offers are tracked separately so
 * complementary lines can keep a server-side discount.
 */
class Cart
{
    private const KEY = 'cart';

    private const OFFERS_KEY = 'cart_auto_offers';

    public const MAX_QTY = 20;

    public function __construct(private AutoPairOffer $pairOffers) {}

    public function raw(): array
    {
        return session(self::KEY, []);
    }

    /** @return array<int, array{trigger_variant_id: int, discount_pct: int}> */
    public function autoOffers(): array
    {
        $raw = session(self::OFFERS_KEY, []);

        return is_array($raw) ? $raw : [];
    }

    public function add(int $variantId, int $qty = 1, bool $withPairOffers = true): array
    {
        $cart = $this->raw();
        $cart[$variantId] = min(self::MAX_QTY, ($cart[$variantId] ?? 0) + max(1, $qty));
        session([self::KEY => $cart]);

        $attached = [];
        if ($withPairOffers) {
            $attached = $this->attachPairOffersFor($variantId);
        }

        return $attached;
    }

    public function set(int $variantId, int $qty): void
    {
        $cart = $this->raw();
        $offers = $this->autoOffers();

        if ($qty <= 0) {
            unset($cart[$variantId]);
            unset($offers[$variantId]);
            // Drop complementary lines that were attached because of this trigger.
            foreach ($offers as $addonId => $meta) {
                if ((int) ($meta['trigger_variant_id'] ?? 0) === $variantId) {
                    unset($cart[$addonId], $offers[$addonId]);
                }
            }
        } else {
            $cart[$variantId] = min(self::MAX_QTY, $qty);
        }

        session([self::KEY => $cart, self::OFFERS_KEY => $offers]);
    }

    public function clear(): void
    {
        session()->forget([self::KEY, self::OFFERS_KEY]);
    }

    public function count(): int
    {
        return array_sum($this->raw());
    }

    /**
     * Attach up to N paired products at the configured discount.
     *
     * @return list<array{variant_id: int, product: string, price: int, list_price: int, discount_pct: int}>
     */
    public function attachPairOffersFor(int $triggerVariantId): array
    {
        if (! $this->pairOffers->enabled()) {
            return [];
        }

        $trigger = Variant::with('product')->find($triggerVariantId);
        $product = $trigger?->product;
        if (! $product) {
            return [];
        }

        $cart = $this->raw();
        $offers = $this->autoOffers();
        $exclude = array_map('intval', array_keys($cart));
        $attached = [];

        foreach ($this->pairOffers->linesFor($product, $exclude) as $line) {
            $id = $line['variant']->id;
            if (isset($cart[$id])) {
                continue;
            }

            $cart[$id] = 1;
            $offers[$id] = [
                'trigger_variant_id' => $triggerVariantId,
                'discount_pct' => $line['discount_pct'],
            ];
            $attached[] = [
                'variant_id' => $id,
                'product' => $line['product_name'],
                'price' => $line['price'],
                'list_price' => $line['list_price'],
                'discount_pct' => $line['discount_pct'],
            ];
        }

        session([self::KEY => $cart, self::OFFERS_KEY => $offers]);

        return $attached;
    }

    /** @return Collection<int, array{variant: Variant, qty: int, line: int, price: int, list_price: int, auto_offer: bool, discount_pct: int}> */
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
        $offers = array_intersect_key($this->autoOffers(), $clean);
        if ($clean !== $raw || $offers !== $this->autoOffers()) {
            session([self::KEY => $clean, self::OFFERS_KEY => $offers]);
        }

        return collect($clean)->map(function ($qty, $id) use ($variants, $offers) {
            $variant = $variants[$id];
            $list = (int) $variant->price;
            $meta = $offers[$id] ?? null;
            $pct = (int) ($meta['discount_pct'] ?? 0);
            $isOffer = $meta !== null;
            $price = $isOffer ? $this->pairOffers->discountedPrice($list, $pct ?: null) : $list;

            return [
                'variant' => $variant,
                'qty' => $qty,
                'price' => $price,
                'list_price' => $list,
                'line' => $price * $qty,
                'auto_offer' => $isOffer,
                'discount_pct' => $isOffer ? ($pct ?: $this->pairOffers->discountPercent()) : 0,
            ];
        })->values();
    }

    public function subtotal(): int
    {
        return (int) $this->lines()->sum('line');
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
        $freeOver = (int) shop_amount((int) setting('free_shipping_over'));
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
                'price' => $l['price'],
                'list_price' => $l['list_price'],
                'qty' => $l['qty'],
                'line' => $l['line'],
                'auto_offer' => $l['auto_offer'],
                'discount_pct' => $l['discount_pct'],
            ])->all(),
        ];
    }
}
