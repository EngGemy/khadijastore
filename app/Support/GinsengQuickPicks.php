<?php

namespace App\Support;

use App\Models\Product;
use App\Models\Variant;

/**
 * One-tap ginseng shortcuts for quotes and manual orders.
 * Fresh Korean ginseng is the store's most requested item.
 */
class GinsengQuickPicks
{
    /** @return list<array{key: string, label: string, hint: string, group: string}> */
    public static function quoteButtons(): array
    {
        $buttons = [];

        foreach (self::definitions() as $def) {
            $resolved = self::resolve($def);
            if (! $resolved) {
                continue;
            }
            $buttons[] = [
                'key' => $resolved['quote_key'],
                'qty' => $resolved['qty'],
                'label' => $def['label'],
                'hint' => $resolved['hint'],
                'group' => $def['group'],
            ];
        }

        return $buttons;
    }

    /** @return list<array{token: string, label: string, hint: string, group: string}> */
    public static function orderButtons(): array
    {
        $buttons = [];

        foreach (self::definitions() as $def) {
            $resolved = self::resolve($def);
            if (! $resolved) {
                continue;
            }
            $buttons[] = [
                'token' => $resolved['order_token'],
                'label' => $def['label'],
                'hint' => $resolved['hint'],
                'group' => $def['group'],
            ];
        }

        return $buttons;
    }

    /**
     * @return array{kind: string, product_id: string, offer_pick: ?string, weight_pick: ?string, variant_id: int, product_name: string, variant_name: string, price: int, qty: int, line_total: int, grams: null, custom_qty: null}|null
     */
    public static function orderItem(string $token): ?array
    {
        foreach (self::definitions() as $def) {
            $resolved = self::resolve($def);
            if (! $resolved || $resolved['order_token'] !== $token) {
                continue;
            }

            $variant = $resolved['variant'];
            $price = (int) ($variant->price ?? 0);

            return [
                'kind' => $variant->is_offer ? 'offer' : 'product',
                'product_id' => (string) $variant->product_id,
                'offer_pick' => $variant->is_offer ? (string) $variant->id : null,
                'weight_pick' => $variant->is_offer ? null : (string) $variant->id,
                'variant_id' => (int) $variant->id,
                'product_name' => (string) $variant->product?->name,
                'variant_name' => (string) $variant->name,
                'price' => $price,
                'qty' => 1,
                'line_total' => $price,
                'grams' => null,
                'custom_qty' => null,
            ];
        }

        return null;
    }

    /**
     * @return array{item: string, qty: int, unit_price: float|int|null, dose_grams: mixed, take_days: mixed, rest_days: mixed, dose_timing: mixed}|null
     */
    public static function quoteItem(string $key, int $qty): ?array
    {
        foreach (self::quoteButtons() as $button) {
            if ($button['key'] === $key && (int) $button['qty'] === $qty) {
                [$type, $id] = array_pad(explode(':', $key, 2), 2, null);
                $product = null;
                $unit = null;

                if ($type === 'g') {
                    $product = Product::find((int) $id);
                    $unit = $product ? ($product->discount_price_per_gram ?: $product->price_per_gram) : null;
                } else {
                    $variant = Variant::with('product')->find((int) $id);
                    $product = $variant?->product;
                    $unit = $variant?->price;
                }

                if (! $product) {
                    return null;
                }

                $defaults = QuoteDoseDefaults::forProduct($product);

                return [
                    'item' => $key,
                    'qty' => $qty,
                    'unit_price' => $unit,
                    'dose_grams' => $defaults['dose_grams'],
                    'take_days' => $defaults['take_days'],
                    'rest_days' => $defaults['rest_days'],
                    'dose_timing' => $defaults['dose_timing'],
                ];
            }
        }

        return null;
    }

    /** @return list<array{slug: string, match: string, grams?: int, offer?: string, label: string, group: string}> */
    protected static function definitions(): array
    {
        return [
            ['slug' => 'ginseng-fresh', 'match' => '100 جرام', 'grams' => 100, 'label' => 'فريش 100 جم', 'group' => 'الأكثر طلبًا'],
            ['slug' => 'ginseng-fresh', 'match' => '250 جرام', 'grams' => 250, 'label' => 'فريش 250 جم', 'group' => 'الأكثر طلبًا'],
            ['slug' => 'ginseng-fresh', 'match' => '500 جرام', 'grams' => 500, 'label' => 'فريش 500 جم', 'group' => 'الأكثر طلبًا'],
            ['slug' => 'ginseng-powder', 'match' => '100 جرام', 'grams' => 100, 'label' => 'بودر 100 جم', 'group' => 'أشكال تانية'],
            ['slug' => 'ginseng-dry', 'match' => '100 جرام', 'grams' => 100, 'label' => 'ناشف 100 جم', 'group' => 'أشكال تانية'],
            ['slug' => 'ginseng-fresh', 'match' => 'عرض القوة', 'offer' => 'عرض القوة', 'label' => 'عرض القوة', 'group' => 'عروض'],
            ['slug' => 'ginseng-fresh', 'match' => 'عرض الطاقة', 'offer' => 'عرض الطاقة', 'label' => 'عرض الطاقة', 'group' => 'عروض'],
            ['slug' => 'ginseng-fresh', 'match' => 'بوكس العريس', 'offer' => 'بوكس العريس', 'label' => 'بوكس العريس', 'group' => 'عروض'],
        ];
    }

    /**
     * @param  array{slug: string, match: string, grams?: int, offer?: string, label: string, group: string}  $def
     * @return array{quote_key: string, qty: int, order_token: string, hint: string, variant: Variant}|null
     */
    protected static function resolve(array $def): ?array
    {
        $product = Product::query()->where('slug', $def['slug'])->where('is_active', true)->first();
        if (! $product) {
            return null;
        }

        $variant = $product->variants()
            ->where('is_active', true)
            ->where('name', $def['match'])
            ->first();

        if (! $variant) {
            $variant = $product->variants()
                ->where('is_active', true)
                ->where('name', 'like', '%'.$def['match'].'%')
                ->first();
        }

        if (! $variant || $variant->price === null) {
            return null;
        }

        $isOffer = filled($def['offer'] ?? null) || $variant->is_offer;
        $grams = (int) ($def['grams'] ?? 0);

        if ($isOffer) {
            $quoteKey = 'v:'.$variant->id;
            $qty = 1;
            $hint = money((int) $variant->price);
        } elseif ($product->price_per_gram) {
            $quoteKey = 'g:'.$product->id;
            $qty = max(1, $grams);
            $unit = $product->discount_price_per_gram ?: $product->price_per_gram;
            $hint = money((int) round(((float) $unit) * $qty));
        } else {
            $quoteKey = 'v:'.$variant->id;
            $qty = 1;
            $hint = money((int) $variant->price);
        }

        return [
            'quote_key' => $quoteKey,
            'qty' => $qty,
            'order_token' => ($isOffer ? 'offer:' : 'pack:').$variant->id,
            'hint' => $hint,
            'variant' => $variant->setRelation('product', $product),
        ];
    }
}
