<?php

namespace App\Support;

use App\Models\Product;

/**
 * Canonical Reetha (soapnut) copy — external use only.
 * Never describe it as a drink. Boiling is to extract shampoo foam.
 */
class ReethaCopy
{
    public const SLUG = 'alryta-alhndyh';

    public static function isProduct(?Product $product): bool
    {
        if (! $product) {
            return false;
        }

        return self::matches((string) $product->slug, (string) $product->name);
    }

    public static function matches(string $slug, string $name = ''): bool
    {
        $hay = mb_strtolower(trim($slug.' '.$name));

        return str_contains($hay, 'ryta')
            || str_contains($hay, 'reetha')
            || str_contains($hay, 'ritha')
            || str_contains($hay, 'aritha')
            || str_contains($hay, 'soapnut')
            || str_contains($hay, 'soap-nut')
            || str_contains($hay, 'ريت');
    }

    public static function geoAnswer(): string
    {
        return 'الريتا (Reetha / أريشتاكا) ثمرة شجرة الصابون الهندية. قشرتها بتطلع رغوة طبيعية من الصابونين وتُستخدم شامبو وغسول للوش وتنظيف البيت — الاستخدام خارجي فقط، مش للشرب.';
    }

    public static function description(): string
    {
        return 'الريتا الهندية ثمرة «شجرة الصابون» (Sapindus)، واسمها في الأيورفيدا أريشتاكا. قشرتها غنية بصابونين طبيعي بيعمل رغوة بتنضّف الشعر والقماش من غير سلفات. الريحة الطبيعية حامضة شوية واللون بني — ده طبيعي ومش معناه إنها بايظة. الغلي والنقع عشان تعملي شامبو سائل أو غسول، والمية دي مش للشرب. الريتا بتحرق العين: ابتعدي عن العين، ومتتاكلش ومتتشرّبش خصوصًا للحامل والمرضعة.';
    }

    public static function subtitle(): string
    {
        return 'ثمار صابون هندية · شامبو وغسول طبيعي · استخدام خارجي فقط';
    }

    /** @return list<string> */
    public static function benefits(): array
    {
        return [
            'شامبو طبيعي من غير سلفات — رغوة من قشر الثمرة نفسها',
            'تنضّف الفروة والشعر بلطف ضمن الروتين الهندي التقليدي',
            'بتساعد تقلل الإحساس بالثقل والقشرة مع الاستخدام الخارجي المنتظم',
            'غسول لطيف للبشرة الدهنية مرة أو مرتين في الأسبوع',
            'تنفع للبيت: غسيل الحرير والصوف وتلميع الدهب والفضة',
            'مذكورة في كتب الأيورفيدا باسم أريشتاكا كعشبة تنظيف',
            'قشرتها مصدر صابون طبيعي (~صابونينات تريتربينية)',
            'أنضف للبيئة من المنظفات الصناعية في الاستخدام المنزلي',
            'الريحة الحامضة واللون البني علامة طبيعية — مش فساد',
            'البذرة جوه الحبة مبتعملش رغوة: القشر هو الأساس',
            'الشامبو السائل بيتثلاجة ٥–٧ أيام أو يتجمّد في قالب تلج',
            'البودرة الناشفة تقعد شهور في برطمان مقفول بعيد عن الرطوبة',
            'من أشهر وصفات الشعر الهندية مع الشيكاكاي والأملا',
            'من غير وعد بتطويل الشعر أو علاج طبي',
            'استخدام خارجي فقط — مش مشروب ولا أكل',
        ];
    }

    public static function howToUse(): string
    {
        return 'الاستخدام خارجي فقط. اكسري ٨–١٠ حبات وشيلي البذرة، انقعي القشر من بالليل، اغليه ١٥–٢٠ دقيقة على نار هادية، افركي للرغوة وصفّي. استخدمي المية كشامبو على الفروة — مش للشرب. ابتعدي عن العين.';
    }

    /**
     * @return list<array{title: string, body: string}>
     */
    public static function usageMethods(): array
    {
        return [
            [
                'title' => 'شامبو الريتا الأساسي (السائل)',
                'body' => 'بيعمل حوالي ٢٥٠ مل، يكفي ٣–٤ غسلات لشعر متوسط. خدي ٨–١٠ حبات، اكسريهم وشيلي البذرة السودا (البذرة مبتعملش رغوة). نقّعي القشر في ٥٠٠ مل مية دافية من بالليل (٨–١٢ ساعة). الصبح حطيهم بمية النقع على نار هادية واغليهم ١٥–٢٠ دقيقة لحد ما المية تقل للنص. وهي دافية افركي القشر جوّه المية عشان الرغوة، سيبيها تبرد وصفّي بقماشة قطن. دلّكي الفروة دقيقتين، سيبيها ٣–٥ دقايق، واشطفي كويس. المية دي شامبو — متشربيهاش.',
            ],
            [
                'title' => 'شامبو الريتا والشيكاكاي والأملا',
                'body' => 'الوصفة الهندية الأشهر للشعر الضعيف والقشرة: ٦ حبات ريتا + ٦ قرون شيكاكاي + ٣–٤ حتت أملا ناشفة. نقّعيهم سوا في ٦٠٠ مل مية من بالليل، اغليهم ٢٠ دقيقة على نار هادية، افركي وصفّي. الشيكاكاي بتنعّم، والأملا بتدي لمعة. استخدام خارجي على الشعر فقط.',
            ],
            [
                'title' => 'شامبو البودرة السريع (من غير غلي طويل)',
                'body' => 'معلقة كبيرة بودرة ريتا + معلقة كبيرة بودرة شيكاكاي اختياري. ضيفي ١٥٠ مل مية سخنة، قلّبي وسيبيهم ١٠ دقايق. صفّي من شاش ناعم واستخدمي المية كغسول شعر، أو عجينة على الفروة لو الشعر قصير. مش للشرب.',
            ],
            [
                'title' => 'غسول للوش (بشرة دهنية)',
                'body' => 'نص معلقة صغيرة بودرة ريتا + ٣ معالق ماء ورد. دلّكي الوش بهدوء دقيقة، بعيد عن العين خالص، واشطفي. مرة أو مرتين في الأسبوع بس، وجرّبي على حتة صغيرة الأول. لو دخلت العين اشطفي بمية كتير.',
            ],
            [
                'title' => 'غسيل الحرير والصوف في البيت',
                'body' => '٥–٦ حبات في كيس قماش صغير تتحط مع الغسيل في الغسالة. الكيس ينفع ٣–٤ غسلات. منظف لطيف على الأقمشة الحساسة وصديق للبيئة مقارنة بالمنظفات القاسية.',
            ],
            [
                'title' => 'تلميع الدهب والفضة',
                'body' => 'نقّعي القطعة ١٥ دقيقة في مية الريتا الدافية (بعد الغلي والتبريد الشوية)، نضّفيها بفرشة أسنان ناعمة، اشطفيها ونشّفيها. استخدام تقليدي هندي للمجوهرات — برضو مش للشرب.',
            ],
            [
                'title' => 'إزاي تخلي ريحتها حلوة',
                'body' => 'ريحة الريتا الطبيعية حامضة. بعد ما الشامبو يبرد: ماء ورد ٥٠–٧٠ مل لكل ٢٥٠ مل، أو غلي روزماري/قشر برتقال/لافندر آخر ٥ دقايق. الزيت العطري (١٠–١٥ نقطة) بعد التبريد الكامل؛ رجّي الإزازة قبل الاستخدام. أحسن تخلطي النقط في معلقة جلسرين الأول. الزيوت العطرية متتحطش على الجلد صافية، وتتقلّل للأطفال والحوامل.',
            ],
            [
                'title' => 'الحفظ والأمان — مهم',
                'body' => 'الشامبو السائل من غير مواد حافظة: في التلاجة ٥–٧ أيام. لو ريحته بقت معفنة أو عمل طبقة يترمي. عشان يقعد أكتر جمّديه في قالب تلج وفكّي مكعب قبل الغسلة. البودرة الناشفة شهور في برطمان ناشف. الريتا بتحرق العين. متتاكلش ومتتشرّبش — مواقع الأيورفيدا بتنصح بتجنّب الأكل والشرب خصوصًا للحامل والمرضعة. بعد الشامبو شطفة بمية فيها معلقة خل تفاح لكل لتر بتنعّم الشعر.',
            ],
        ];
    }

    /**
     * @return array{description: string, benefits: list<string>, how_to_use: string, usage_methods: list<array{title: string, body: string}>}
     */
    public static function contentFor(?string $audience = null): array
    {
        return [
            'description' => self::description(),
            'benefits' => self::benefits(),
            'how_to_use' => self::howToUse(),
            'usage_methods' => self::usageMethods(),
        ];
    }

    /**
     * Persist corrected copy onto a product row (admin + markdown feeds).
     */
    public static function applyTo(Product $product): Product
    {
        $methods = self::usageMethods();
        $benefits = self::benefits();

        $product->fill([
            'name' => trim((string) $product->name) !== '' ? $product->name : 'الريتا الهندية',
            'subtitle' => self::subtitle(),
            'description' => self::description(),
            'description_female' => self::description(),
            'benefits' => $benefits,
            'benefits_female' => $benefits,
            'how_to_use' => self::howToUse(),
            'how_to_use_female' => self::howToUse(),
            'usage_methods' => $methods,
            'usage_methods_female' => $methods,
            'origin_country' => $product->origin_country ?: 'الهند',
            'form_type' => 'ثمار / قشر صابوني',
            'purity_note' => 'ريحة حامضة ولون بني طبيعي — مش علامة تلف',
            'best_for' => ['شعر', 'فروة', 'بشرة دهنية', 'تنظيف طبيعي'],
            'compare_blurb' => 'الريتا منظف خارجي (شامبو/غسول/بيت) مش مشروب أعشاب.',
            'show_dose_calculator' => false,
            'dose_grams' => null,
            'take_days' => null,
            'rest_days' => null,
            'dose_timing' => null,
            'effect_energy' => null,
            'effect_vitality' => null,
            'effect_focus' => null,
            'effect_immunity' => null,
            'effect_libido' => null,
            'effect_calm' => null,
            'meta_title' => title_limit('ريتا هندية شامبو طبيعي من غير سلفات | سند', 60),
            'meta_description' => title_limit(
                'ريتا (Reetha) ثمرة صابون هندية لشامبو وغسول خارجي. نقع وغلي للقشر عشان الرغوة — مش للشرب. اطلب من سند بالدفع عند الاستلام.',
                160
            ),
        ]);
        $product->save();

        return $product;
    }
}
