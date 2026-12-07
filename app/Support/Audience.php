<?php

namespace App\Support;

use Illuminate\Support\Facades\View;

/**
 * Storefront audience preference (male / female): cookie + view copy.
 */
class Audience
{
    public const COOKIE = 'sanad_audience';

    public const MALE = 'male';

    public const FEMALE = 'female';

    public static function current(): ?string
    {
        $raw = request()->cookie(self::COOKIE)
            ?? request()->attributes->get('audience');

        return self::normalize($raw);
    }

    public static function normalize(mixed $value): ?string
    {
        $v = is_string($value) ? strtolower(trim($value)) : '';

        return in_array($v, [self::MALE, self::FEMALE], true) ? $v : null;
    }

    public static function isFemale(): bool
    {
        return self::current() === self::FEMALE;
    }

    public static function isMale(): bool
    {
        return self::current() === self::MALE;
    }

    public static function known(): bool
    {
        return self::current() !== null;
    }

    public static function share(): void
    {
        $audience = self::current();
        View::share('audience', $audience);
        View::share('isFemaleAudience', $audience === self::FEMALE);
        View::share('isMaleAudience', $audience === self::MALE);
    }

    /** Home / marketing blocks that flip with audience. */
    public static function homeCopy(?string $audience = null): array
    {
        $audience = self::normalize($audience) ?? self::MALE;

        if ($audience === self::FEMALE) {
            return [
                'hero_trust' => ['خبرة ٥٠ عامًا', 'دفع عند الاستلام', 'توصيل لكل مصر'],
                'about_pills' => ['خبرة ٥٠ عامًا', 'أعشاب للعافية والأنوثة', 'من أفضل المستوردين'],
                'about_badge' => 'روتين هادي للستات',
                'about_caption' => 'في الأعشاب والعافية<br>بمصر والعالم العربي',
                'wellness_eyebrow' => 'اختاري براحة',
                'wellness_title' => 'ماتشا ولا ورد؟ ولا روتين هدوء؟',
                'wellness_cards' => [
                    [
                        'route' => 'compare',
                        'icon' => 'flower',
                        'title' => 'قارني الأعشاب',
                        'text' => 'جدول واضح: طاقة، صفاء، مزاج، هدوء — عشان تشتري وأنتِ فاهمة الفرق.',
                    ],
                    [
                        'route' => 'quiz',
                        'icon' => 'heart',
                        'title' => 'إيه المناسب ليكي؟',
                        'text' => 'اختبار دقيقة واحدة يرشّحلك منتج حسب يومك وروتينك الأنثوي.',
                    ],
                    [
                        'route' => 'guides',
                        'icon' => 'cup',
                        'title' => 'أدلة الاستخدام',
                        'text' => 'طرق تحضير لطيفة، روتين عناية، ومشروبات تهدّي الإيقاع.',
                    ],
                ],
                'reviews_eyebrow' => 'ستات زيك جربت',
                'reviews_title' => 'آراء عميلات سند',
                'blog_eyebrow' => 'معرفة تريح وتوضح',
            ];
        }

        return [
            'hero_trust' => ['خبرة ٥٠ عامًا', 'دفع عند الاستلام', 'توصيل لكل مصر'],
            'about_pills' => ['خبرة ٥٠ عامًا', 'طب بديل وأعشاب', 'من أفضل المستوردين'],
            'about_badge' => 'من أفضل المستوردين',
            'about_caption' => 'في الأعشاب والطب البديل<br>بمصر والعالم العربي',
            'wellness_eyebrow' => 'اختار صح',
            'wellness_title' => 'جينسنج ولا تونكات؟ ولا هدوء وتأمل؟',
            'wellness_cards' => [
                [
                    'route' => 'compare',
                    'icon' => 'root',
                    'title' => 'قارن الأعشاب',
                    'text' => 'جدول جنب جنب: طاقة، تركيز، قدرة، هدوء — عشان تشتري وأنت فاهم الفرق.',
                ],
                [
                    'route' => 'quiz',
                    'icon' => 'star',
                    'title' => 'إيه المناسب ليك؟',
                    'text' => 'اختبار دقيقة واحدة يرشّحلك منتج حسب هدفك وروتينك.',
                ],
                [
                    'route' => 'guides',
                    'icon' => 'cup',
                    'title' => 'أدلة الاستخدام',
                    'text' => 'مقارنات جاهزة، طرق التحضير، وروتين هدوء يكمّل الأعشاب.',
                ],
            ],
            'reviews_eyebrow' => 'ناس زيك جربت',
            'reviews_title' => 'آراء عملاء سند',
            'blog_eyebrow' => 'معرفة تبيع صح',
        ];
    }
}
