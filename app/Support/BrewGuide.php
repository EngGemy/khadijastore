<?php

namespace App\Support;

use App\Models\Product;

/**
 * Illustrative brew-scene mapping for product prep animations.
 */
class BrewGuide
{
    public const SCENE_ROOT = 'root';

    public const SCENE_FLOWER = 'flower';

    public const SCENE_POWDER = 'powder';

    public const SCENE_RESIN = 'resin';

    public const SCENE_NONE = 'none';

    public const SCENE_WASH = 'wash';

    /**
     * @return array{
     *     scene: string,
     *     accent: string,
     *     label: string,
     *     steps: list<array{step: string, minutes: int}>,
     *     strong_steps: list<array{step: string, minutes: int}>,
     *     total_minutes: int,
     *     strong_total_minutes: int,
     *     caption: string,
     *     strong_caption: string
     * }
     */
    public static function forProduct(Product $product): array
    {
        $scene = self::sceneFor($product);
        [$steps, $strong] = self::stepsFor($scene);
        $accent = self::accentFor($product, $scene);

        return [
            'scene' => $scene,
            'accent' => $accent,
            'label' => self::labelFor($scene),
            'steps' => $steps,
            'strong_steps' => $strong,
            'total_minutes' => (int) collect($steps)->sum('minutes'),
            'strong_total_minutes' => (int) collect($strong)->sum('minutes'),
            'caption' => self::captionFor($scene, false),
            'strong_caption' => self::captionFor($scene, true),
        ];
    }

    public static function sceneFor(Product $product): string
    {
        $slug = (string) $product->slug;
        $form = mb_strtolower((string) ($product->form_type ?: ''));
        $name = mb_strtolower((string) $product->name);

        if (ReethaCopy::matches($slug, $name)) {
            return self::SCENE_WASH;
        }

        if (str_contains($slug, 'propolis') || str_contains($name, 'بروبوليس') || str_contains($name, 'عكبر')) {
            return self::SCENE_NONE;
        }

        if (
            str_contains($form, 'راتنج')
            || str_contains($slug, 'shilajit')
            || str_contains($slug, 'hell-stone')
            || str_contains($name, 'شيلاجيت')
            || str_contains($name, 'حجر جهنم')
        ) {
            return self::SCENE_RESIN;
        }

        if (
            str_contains($form, 'بودر')
            || str_contains($slug, 'powder')
            || str_contains($slug, 'matcha')
            || str_contains($slug, 'maca')
        ) {
            return self::SCENE_POWDER;
        }

        if (
            str_contains($form, 'شاي')
            || str_contains($form, 'زهر')
            || str_contains($slug, 'rose')
            || str_contains($slug, 'jasmine')
            || str_contains($slug, 'blue')
            || str_contains($slug, 'butterfly')
            || str_contains($slug, 'goat-weed')
            || str_contains($slug, 'horny-goat')
            || str_contains($slug, 'goji')
        ) {
            return self::SCENE_FLOWER;
        }

        return self::SCENE_ROOT;
    }

    /**
     * @return array{0: list<array{step: string, minutes: int}>, 1: list<array{step: string, minutes: int}>}
     */
    public static function stepsFor(string $scene): array
    {
        return match ($scene) {
            self::SCENE_WASH => [
                [
                    ['step' => 'اكسري الحبات وشيلي البذرة', 'minutes' => 0],
                    ['step' => 'غلي القشر على نار هادية (للرغوة مش للشرب)', 'minutes' => 18],
                    ['step' => 'افركي وصفّي واستخدمي شامبو', 'minutes' => 0],
                ],
                [
                    ['step' => 'اكسري الحبات وشيلي البذرة', 'minutes' => 0],
                    ['step' => 'غلي أطول لرغوة أوضح — برضو مش للشرب', 'minutes' => 22],
                    ['step' => 'افركي وصفّي كشامبو خارجي', 'minutes' => 0],
                ],
            ],
            self::SCENE_FLOWER => [
                [
                    ['step' => 'اغلي المية', 'minutes' => 0],
                    ['step' => 'انقع الزهور على نار هادية', 'minutes' => 7],
                    ['step' => 'اتركه يختمر', 'minutes' => 3],
                ],
                [
                    ['step' => 'اغلي المية كويس', 'minutes' => 0],
                    ['step' => 'نقع أطول لاستخلاص أقوى', 'minutes' => 12],
                    ['step' => 'خمرة كاملة قبل الشرب', 'minutes' => 5],
                ],
            ],
            self::SCENE_POWDER => [
                [
                    ['step' => 'مية دافية مش سخنة جدًا', 'minutes' => 0],
                    ['step' => 'قلب واتركه دقيقة', 'minutes' => 1],
                ],
                [
                    ['step' => 'مية دافية + كمية أوضح', 'minutes' => 0],
                    ['step' => 'خفق أطول لذوبان كامل', 'minutes' => 2],
                    ['step' => 'استنى دقيقة قبل الشرب', 'minutes' => 1],
                ],
            ],
            self::SCENE_RESIN => [
                [
                    ['step' => 'قطعة قد حبة الرز', 'minutes' => 0],
                    ['step' => 'دوبها في مية دافية', 'minutes' => 2],
                    ['step' => 'قلّب واشرب', 'minutes' => 0],
                ],
                [
                    ['step' => 'قطعة أوضح شوية', 'minutes' => 0],
                    ['step' => 'ذوبان أطول في مية دافية', 'minutes' => 4],
                    ['step' => 'قلّب كويس واشرب', 'minutes' => 0],
                ],
            ],
            self::SCENE_NONE => [
                [
                    ['step' => 'اتبع تعليمات المنتج', 'minutes' => 0],
                ],
                [
                    ['step' => 'اتبع تعليمات المنتج أو اسألنا واتساب', 'minutes' => 0],
                ],
            ],
            default => [
                [
                    ['step' => 'شريحة رفيعة في المية', 'minutes' => 0],
                    ['step' => 'غلي خفيف', 'minutes' => 10],
                    ['step' => 'تصفية وشرب', 'minutes' => 0],
                ],
                [
                    ['step' => 'شريحة أوضح في المية', 'minutes' => 0],
                    ['step' => 'غلي أطول لاستخلاص أقوى', 'minutes' => 15],
                    ['step' => 'صفّي واشرب مركز', 'minutes' => 0],
                ],
            ],
        };
    }

    public static function accentFor(Product $product, string $scene): string
    {
        $slug = (string) $product->slug;

        if (str_contains($slug, 'blue') || str_contains($slug, 'butterfly')) {
            return '#3B6EA5';
        }
        if (str_contains($slug, 'rose') || str_contains($slug, 'damask')) {
            return '#C47A8A';
        }
        if (str_contains($slug, 'matcha')) {
            return '#5A8A3A';
        }
        if (str_contains($slug, 'goji')) {
            return '#C45A3A';
        }

        return match ($scene) {
            self::SCENE_FLOWER => '#B8863A',
            self::SCENE_POWDER => '#6B8F4E',
            self::SCENE_RESIN => '#8B5A2B',
            default => '#B8863A',
        };
    }

    public static function labelFor(string $scene): string
    {
        return match ($scene) {
            self::SCENE_FLOWER => 'نقع الزهور',
            self::SCENE_POWDER => 'خلط البودر',
            self::SCENE_RESIN => 'ذوبان الراتنج',
            self::SCENE_NONE => 'تحضير بسيط',
            self::SCENE_WASH => 'تحضير شامبو الريتا',
            default => 'غلي الجذر',
        };
    }

    public static function captionFor(string $scene, bool $strong): string
    {
        if ($scene === self::SCENE_NONE) {
            return 'المنتج ده مش بيتغلي كشاي — اتبع طريقة الاستخدام المكتوبة أو اسألنا.';
        }

        if ($strong) {
            return match ($scene) {
                self::SCENE_WASH => 'غلي أطول يطلع رغوة شامبو أوضح — المية دي للاستخدام على الشعر، مش للشرب.',
                self::SCENE_FLOWER => 'نقع أطول ولون أوضح = استخلاص أقوى من الزهور.',
                self::SCENE_POWDER => 'خفق أطول وكمية أوضح = مشروب أثقل وأنعم.',
                self::SCENE_RESIN => 'ذوبان أطول وقطعة أوضح = تركيز أعلى في الكوباية.',
                default => 'غلي أطول وشريحة أوضح = استخلاص أقوى من الجذر.',
            };
        }

        return match ($scene) {
            self::SCENE_WASH => 'نقع وغلي للقشر عشان شامبو طبيعي. الريتا استخدام خارجي فقط — متتتشرّبش.',
            self::SCENE_FLOWER => 'زهور في مية سخنة لحد ما اللون يطلع والريحة تبان.',
            self::SCENE_POWDER => 'بودر على مية دافية، قلّب لحد ما يدوب ناعم.',
            self::SCENE_RESIN => 'قطعة صغيرة تدوب في مية دافية قبل الشرب.',
            default => 'شريحة جذر في المية، غلي خفيف، صفّي واشرب.',
        };
    }
}
