<?php

namespace App\Support;

use App\Models\Product;

/**
 * Catalog fallback doses used when a product has no saved schedule yet.
 * Values follow the storefront usage copy: practical routines, no cure claims.
 */
class QuoteDoseDefaults
{
    /** @return array{dose_grams:?float,take_days:?int,rest_days:int,dose_timing:?string} */
    public static function forProduct(Product $product): array
    {
        $saved = [
            'dose_grams' => (float) $product->dose_grams > 0 ? (float) $product->dose_grams : null,
            'take_days' => (int) $product->take_days > 0 ? (int) $product->take_days : null,
            'rest_days' => max(0, (int) ($product->rest_days ?: 0)),
            'dose_timing' => filled($product->dose_timing) ? (string) $product->dose_timing : null,
        ];

        if ($saved['dose_grams'] !== null) {
            return $saved;
        }

        $fallback = self::bySlug((string) $product->slug);

        return [
            'dose_grams' => $fallback['dose_grams'],
            'take_days' => $saved['take_days'] ?? $fallback['take_days'],
            'rest_days' => $saved['rest_days'] ?: $fallback['rest_days'],
            'dose_timing' => $saved['dose_timing'] ?? $fallback['dose_timing'],
        ];
    }

    /** @return array{dose_grams:?float,take_days:?int,rest_days:int,dose_timing:?string} */
    public static function bySlug(string $slug): array
    {
        return self::map()[$slug] ?? [
            'dose_grams' => null,
            'take_days' => 14,
            'rest_days' => 0,
            'dose_timing' => 'مساءً',
        ];
    }

    /** @return array<string, array{dose_grams:?float,take_days:?int,rest_days:int,dose_timing:?string}> */
    public static function map(): array
    {
        return [
            'ginseng-fresh' => ['dose_grams' => 2.5, 'take_days' => 5, 'rest_days' => 2, 'dose_timing' => 'صباحًا'],
            'ginseng-dry' => ['dose_grams' => 2.5, 'take_days' => 5, 'rest_days' => 2, 'dose_timing' => 'صباحًا'],
            'ginseng-powder' => ['dose_grams' => 1.5, 'take_days' => 5, 'rest_days' => 2, 'dose_timing' => 'صباحًا'],
            'tongkat-pebbles' => ['dose_grams' => 3.0, 'take_days' => 5, 'rest_days' => 2, 'dose_timing' => 'مساءً'],
            'tongkat-powder' => ['dose_grams' => 1.5, 'take_days' => 5, 'rest_days' => 2, 'dose_timing' => 'مساءً'],
            'goat-weed-leaf' => ['dose_grams' => 2.0, 'take_days' => 5, 'rest_days' => 2, 'dose_timing' => 'مساءً'],
            'goat-weed-powder' => ['dose_grams' => 1.5, 'take_days' => 5, 'rest_days' => 2, 'dose_timing' => 'مساءً'],
            'maca' => ['dose_grams' => 3.0, 'take_days' => 14, 'rest_days' => 0, 'dose_timing' => 'صباحًا'],
            'barberry' => ['dose_grams' => 10.0, 'take_days' => 14, 'rest_days' => 0, 'dose_timing' => 'بعد الأكل'],
            'blue-tea' => ['dose_grams' => 2.0, 'take_days' => 14, 'rest_days' => 0, 'dose_timing' => 'مساءً'],
            'jasmine-balls' => ['dose_grams' => 2.0, 'take_days' => 14, 'rest_days' => 0, 'dose_timing' => 'مساءً'],
            'damask-rose' => ['dose_grams' => 2.0, 'take_days' => 14, 'rest_days' => 0, 'dose_timing' => 'مساءً'],
            'matcha-premium' => ['dose_grams' => 2.0, 'take_days' => 14, 'rest_days' => 0, 'dose_timing' => 'صباحًا'],
            'hell-stone-red' => ['dose_grams' => null, 'take_days' => null, 'rest_days' => 0, 'dose_timing' => null],
            'hell-stone-brown' => ['dose_grams' => null, 'take_days' => null, 'rest_days' => 0, 'dose_timing' => null],
            'shilajit' => ['dose_grams' => null, 'take_days' => null, 'rest_days' => 0, 'dose_timing' => null],
            'alryta-alhndyh' => ['dose_grams' => null, 'take_days' => null, 'rest_days' => 0, 'dose_timing' => null],
            'ginseng' => ['dose_grams' => 2.5, 'take_days' => 5, 'rest_days' => 2, 'dose_timing' => 'صباحًا'],
            'ashognda' => ['dose_grams' => 2.0, 'take_days' => 14, 'rest_days' => 0, 'dose_timing' => 'مساءً'],
            'ashwagandha' => ['dose_grams' => 2.0, 'take_days' => 14, 'rest_days' => 0, 'dose_timing' => 'مساءً'],
            'tongkat' => ['dose_grams' => 3.0, 'take_days' => 5, 'rest_days' => 2, 'dose_timing' => 'مساءً'],
            'horny-goat-weed' => ['dose_grams' => 2.0, 'take_days' => 5, 'rest_days' => 2, 'dose_timing' => 'مساءً'],
            'goji' => ['dose_grams' => 10.0, 'take_days' => 14, 'rest_days' => 0, 'dose_timing' => 'بعد الأكل'],
            'matcha' => ['dose_grams' => 2.0, 'take_days' => 14, 'rest_days' => 0, 'dose_timing' => 'صباحًا'],
            'butterfly-pea' => ['dose_grams' => 2.0, 'take_days' => 14, 'rest_days' => 0, 'dose_timing' => 'مساءً'],
            'rose' => ['dose_grams' => 2.0, 'take_days' => 14, 'rest_days' => 0, 'dose_timing' => 'مساءً'],
            'jasmine' => ['dose_grams' => 2.0, 'take_days' => 14, 'rest_days' => 0, 'dose_timing' => 'مساءً'],
            'propolis' => ['dose_grams' => 1.0, 'take_days' => 14, 'rest_days' => 0, 'dose_timing' => 'صباحًا'],
        ];
    }
}
