<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProductAffinity
{
    /**
     * Products frequently bought with this one (from real orders).
     *
     * @return Collection<int, Product>
     */
    public function frequentlyBoughtWith(Product $product, int $limit = 4): Collection
    {
        $variantIds = $product->variants()->pluck('id');
        if ($variantIds->isEmpty()) {
            return collect();
        }

        $orderIds = OrderItem::query()
            ->whereIn('variant_id', $variantIds)
            ->distinct()
            ->pluck('order_id');

        if ($orderIds->isEmpty()) {
            return $product->pairedProducts($limit);
        }

        $otherVariantIds = OrderItem::query()
            ->whereIn('order_id', $orderIds)
            ->whereNotIn('variant_id', $variantIds)
            ->select('variant_id', DB::raw('count(*) as hits'))
            ->groupBy('variant_id')
            ->orderByDesc('hits')
            ->limit(40)
            ->pluck('variant_id');

        if ($otherVariantIds->isEmpty()) {
            return $product->pairedProducts($limit);
        }

        $products = Product::active()
            ->with(['images', 'activeVariants', 'category', 'variants'])
            ->whereKeyNot($product->id)
            ->whereHas('variants', fn ($q) => $q->whereIn('id', $otherVariantIds))
            ->get()
            ->sortBy(function (Product $p) use ($otherVariantIds) {
                $best = $p->variants->pluck('id')->intersect($otherVariantIds)->first();

                return $otherVariantIds->search($best) === false ? 999 : $otherVariantIds->search($best);
            })
            ->take($limit)
            ->values();

        return $products->isNotEmpty() ? $products : $product->pairedProducts($limit);
    }
}
