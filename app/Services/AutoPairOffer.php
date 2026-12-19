<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Variant;
use Illuminate\Support\Collection;

/**
 * Auto complementary offer: when ordering product A, attach up to N paired
 * products (from pairs_with) at a percent discount — used by quick order + cart.
 */
class AutoPairOffer
{
    public function enabled(): bool
    {
        return filter_var(setting('auto_pair_offer_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
    }

    public function discountPercent(): int
    {
        return max(0, min(90, (int) setting('auto_pair_offer_discount', 10)));
    }

    public function limit(): int
    {
        return max(0, min(5, (int) setting('auto_pair_offer_limit', 2)));
    }

    public function discountedPrice(int $listPrice, ?int $percent = null): int
    {
        $percent ??= $this->discountPercent();
        if ($percent <= 0) {
            return $listPrice;
        }

        return (int) max(0, round($listPrice * (100 - $percent) / 100));
    }

    /**
     * Build offer lines for a trigger product.
     *
     * @param  array<int, int>  $excludeVariantIds  already in cart / order
     * @return Collection<int, array{variant: Variant, qty: int, price: int, list_price: int, discount_pct: int, product_name: string, label: string}>
     */
    public function linesFor(Product $product, array $excludeVariantIds = [], ?int $limit = null): Collection
    {
        if (! $this->enabled()) {
            return collect();
        }

        $limit ??= $this->limit();
        if ($limit <= 0) {
            return collect();
        }

        $pct = $this->discountPercent();
        $exclude = collect($excludeVariantIds)->map(fn ($id) => (int) $id)->filter()->all();

        return $product->pairedProducts($limit)
            ->map(function (Product $paired) use ($pct, $exclude) {
                $variant = $paired->default_variant;
                if (! $variant || ! $variant->buyable || in_array($variant->id, $exclude, true)) {
                    return null;
                }

                $list = (int) $variant->price;
                $price = $this->discountedPrice($list, $pct);

                return [
                    'variant' => $variant,
                    'qty' => 1,
                    'price' => $price,
                    'list_price' => $list,
                    'discount_pct' => $pct,
                    'product_name' => $paired->name,
                    'label' => $this->variantLabel($variant, $pct),
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * @param  array<int, int>  $excludeVariantIds
     * @return list<array{variant_id: int, product: string, variant: string, image: ?string, price: int, list_price: int, discount_pct: int, qty: int}>
     */
    public function payloadFor(Product $product, array $excludeVariantIds = [], ?int $limit = null): array
    {
        return $this->linesFor($product, $excludeVariantIds, $limit)
            ->map(fn (array $line) => [
                'variant_id' => $line['variant']->id,
                'product' => $line['product_name'],
                'variant' => $line['variant']->name,
                'image' => $line['variant']->image_url ?: $line['variant']->product?->cover,
                'price' => $line['price'],
                'list_price' => $line['list_price'],
                'discount_pct' => $line['discount_pct'],
                'qty' => $line['qty'],
            ])
            ->all();
    }

    /**
     * Keep only client-selected IDs that are still valid pair offers.
     *
     * @param  list<int>|null  $selectedIds  null = keep all
     * @return Collection<int, array{variant: Variant, qty: int, price: int, list_price: int, discount_pct: int, product_name: string, label: string}>
     */
    public function filterSelected(Product $product, ?array $selectedIds, array $excludeVariantIds = []): Collection
    {
        $lines = $this->linesFor($product, $excludeVariantIds);
        if ($selectedIds === null) {
            return $lines;
        }

        $wanted = collect($selectedIds)->map(fn ($id) => (int) $id)->filter()->unique()->all();

        return $lines->filter(fn (array $line) => in_array($line['variant']->id, $wanted, true))->values();
    }

    public function variantLabel(Variant $variant, ?int $percent = null): string
    {
        $percent ??= $this->discountPercent();
        $base = $variant->name.($variant->note ? ' · '.$variant->note : '');

        return $percent > 0
            ? $base.' · عرض تكميلي −'.$percent.'٪'
            : $base.' · عرض تكميلي';
    }
}
