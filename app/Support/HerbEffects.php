<?php

namespace App\Support;

use App\Models\Product;

class HerbEffects
{
    /** @return array<string, array{label: string, hint: string, icon: string}> */
    public static function dimensions(): array
    {
        return [
            'energy' => ['label' => 'طاقة', 'hint' => 'نشاط يومي وحماس', 'icon' => 'root'],
            'vitality' => ['label' => 'حيوية', 'hint' => 'تحمل واستعادة', 'icon' => 'leaf'],
            'focus' => ['label' => 'تركيز', 'hint' => 'صفاء ذهني', 'icon' => 'star'],
            'immunity' => ['label' => 'مناعة', 'hint' => 'دعم عام للجسم', 'icon' => 'shield'],
            'libido' => ['label' => 'قدرة', 'hint' => 'حيوية رجالية / أنثوية', 'icon' => 'flower'],
            'calm' => ['label' => 'هدوء وتأمل', 'hint' => 'استرخاء ومزاج هادي', 'icon' => 'cup'],
        ];
    }

    public static function score(Product $product, string $key): ?int
    {
        $col = 'effect_'.$key;
        $v = $product->{$col} ?? null;

        return $v === null ? null : max(0, min(10, (int) $v));
    }

    /** @return array<string, int|null> */
    public static function scores(Product $product): array
    {
        $out = [];
        foreach (array_keys(self::dimensions()) as $key) {
            $out[$key] = self::score($product, $key);
        }

        return $out;
    }

    public static function hasAny(Product $product): bool
    {
        foreach (self::scores($product) as $v) {
            if ($v !== null) {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    public static function formTypes(): array
    {
        return ['جذور كاملة', 'شرائح', 'بودر', 'شاي / زهور', 'راتنج', 'خلطة / عرض'];
    }

    /** @return list<string> */
    public static function bestForSuggestions(): array
    {
        return [
            'طاقة الصباح',
            'تركيز الشغل',
            'حيوية الرجالة',
            'هدوء قبل النوم',
            'طقس التأمل',
            'مناعة الموسم',
            'روتين الجيم',
            'شاي المساء',
            'هدية عريس',
            'مبتدئين',
        ];
    }
}
