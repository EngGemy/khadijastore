<?php

namespace App\Support;

/**
 * Benefit banks for storefront «الفوايد».
 * Every product gets: 15 men’s sexual/vitality + energy + immunity (+ product-specific).
 * Tone: Egyptian Arabic marketing / awareness — no medical cure claims.
 */
class ProductBenefits
{
    /** Exactly 15 men’s sexual / vitality lines — applied to every product. */
    public static function sexualBank(): array
    {
        return [
            'بيدعم الحيوية الرجالية بشكل أوضح مع الاستمرار المنتظم',
            'بيساعد على إحساس أقوى بالرغبة والنشاط الرجالي',
            'مناسب لروتين القدرة والتحمّل في العلاقة الزوجية',
            'كتير من الرجالة بيلاحظوا ثقة أعلى في نفسهم مع الاستخدام',
            'اختيار شائع لباقات العريس وهدايا الرجولة',
            'بيدعم الإحساس بالرجولة والقوة الداخلية',
            'روتين قدرة يومي ثابت يبني نتيجة مع الوقت',
            'بيفتح شهية النشاط الرجالي تدريجيًا مش ضربة واحدة',
            'من كلاسيكيات وصفات الرجالة في الاستخدام التقليدي',
            'ينفع شريك عايز حيوية أوضح في حياته الخاصة',
            'بيتجمع ممتاز مع جذور الرجالة في عروض القوة',
            'يساعد على حماس أوضح قبل العلاقة مع الالتزام بالروتين',
            'مناسب لو هدفك نشاط رجالي مش بس طاقة شغل',
            'بيدعم الاستمرارية والتحمل في الجانب الحميمي',
            'تجربة رجالية واضحة الهدف: قدرة · رغبة · ثقة',
        ];
    }

    public static function energyBank(): array
    {
        return [
            'طاقة صباحية أوضح من غير نكشة القهوة',
            'تحمل أحسن طول اليوم في الشغل والتحرك',
            'مناسب قبل الجيم أو المجهود البدني',
            'بيساعد تفضل نشيط من غير ترهّل الضهر',
            'بيدعم الحماس والهمة في اليوم الطويل',
            'روتين طاقة يومي سهل تلتزم بيه',
            'ينعش النشاط بعد يوم شغل تقيل',
            'طاقة أنضف تناسب الصباح وبداية المهام',
        ];
    }

    public static function immunityBank(): array
    {
        return [
            'بيدعم المناعة العامة للجسم مع الاستخدام المنتظم',
            'اختيار تقليدي لدعم درع الجسم في مواسم التعب',
            'يساعد الجسم يفضل أكثر صلابة قدام الإرهاق',
            'مناسب كروتين مناعي يومي بجانب الأكل الصحي',
            'بيدعم مقاومة الجسم للتقلبات الموسمية',
            'يساهم في إحساس عام أقوى بالعافية',
            'من الخامات اللي الناس بتطلبها لدعم المناعة الطبيعية',
            'روتين بسيط لحماية نشاط الجسم على المدى',
        ];
    }

    public static function qualityBank(): array
    {
        return [
            'خامة طبيعية تشوف جودتها بعينك',
            'من غير إضافات ولا مواد مالية',
            'متغلف نضيف ومحفوظ من الرطوبة',
            'مناسب للقطاعي والجملة',
        ];
    }

    /** Suggestions for Filament TagsInput. */
    public static function adminSuggestions(): array
    {
        return array_values(array_unique(array_merge(
            self::sexualBank(),
            self::energyBank(),
            self::immunityBank(),
            self::qualityBank(),
        )));
    }

    /**
     * Base pack for every SKU: 15 sexual + energy + immunity (≥ 20 guaranteed).
     *
     * @param  list<string>  $extra
     * @return list<string>
     */
    public static function pack(array $extra = []): array
    {
        return self::unique([
            ...self::sexualBank(),
            ...self::energyBank(),
            ...self::immunityBank(),
            ...$extra,
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    public static function bySlug(): array
    {
        $q = self::qualityBank();

        return [
            'ginseng-fresh' => self::pack([
                'جذور جينسنج أحمر كاملة — مش بودرة مجهولة',
                'من أشهر الجذور في الطب الكوري والصيني التقليدي',
                'طعم قوي وريحة جذور طبيعية',
                'ينفع شاي أو مضغ حسب روتينك',
                'أساس عرض القوة مع التونكات',
                $q[0], $q[2],
            ]),
            'ginseng-dry' => self::pack([
                'جذور ناشفة جاهزة للطحن أو الغلي',
                'تطحن على قد احتياجك فتفضل طازة',
                'مناسبة للعطارين والكميات الكبيرة',
                'تخزين أطول مع نفس عيلة الجينسنج',
                $q[0], $q[1], $q[3],
            ]),
            'ginseng-powder' => self::pack([
                'جينسنج مطحون 100% من غير إضافات',
                'مش محتاج غلي — جرعة سريعة بالمعلقة',
                'بيدوب في المشروبات الدافية والعصاير',
                'أنسب لروتين يومي ثابت',
                $q[1], $q[2],
            ]),
            'tongkat-pebbles' => self::pack([
                'شرائح تونكات علي الأصلي',
                'معروف باسم الجينسنج الماليزي',
                'أقوى محور قدرة ضمن اختيارات الرجالة',
                'بيتغلي ويتشرب زي الشاي التقليدي',
                'هدية عريس عملية وواضحة الهدف',
                $q[0], $q[2],
            ]),
            'tongkat-powder' => self::pack([
                'تونكات مطحون ناعم — بدون غلي',
                'تتحكم في الجرعة بالظبط كل يوم',
                'نفس هدف الشرايح بشكل أسهل للالتزام',
                'يتضاف للمشروبات والعصاير',
                $q[1], $q[2],
            ]),
            'goat-weed-leaf' => self::pack([
                'أوراق عشبة العنزة مجففة كاملة',
                'معروفة في الطب الصيني التقليدي',
                'بتتعمل شاي أعشاب بسيط',
                'كلاسيك روتين الرغبة والحيوية',
                $q[0], $q[2],
            ]),
            'goat-weed-powder' => self::pack([
                'عشبة العنزة مطحونة — بدون تصفية',
                'أسهل في المشروبات والسموزي',
                'جرعة يومية سريعة للرجالة',
                'تتكامل مع التونكات أو الجينسنج',
                $q[1], $q[2],
            ]),
            'maca' => self::pack([
                'ماكا من جبال الأنديز في بيرو',
                'من أشهر السوبر فود عالميًا',
                'طعم خفيف قريب من المكسرات',
                'بتتضاف للسموزي والشوفان',
                'ألطف لروتين طويل المدى',
                $q[1], $q[2],
            ]),
            'hell-stone-red' => self::pack([
                'قطع حجر جهنم أحمر طبيعية',
                'كثافة عالية للحيوية الرجالية',
                'السعر بالقطعة حسب الحجم',
                'صور القطع على واتساب قبل الطلب',
                $q[0], $q[2],
            ]),
            'hell-stone-brown' => self::pack([
                'قطع حجر جهنم بني طبيعية',
                'حيوية مركّزة من الخامة الطبيعية',
                'السعر بالقطعة حسب الحجم',
                'متغلف ومحفوظ بعناية',
                $q[0], $q[2],
            ]),
            'barberry' => self::pack([
                'توت جوجي أحمر مجفف طبيعي',
                'سناك أو على الزبادي والشوفان',
                'يتنقع ويتعمل مشروب',
                'دعم خفيف للعافية اليومية',
                $q[0], $q[2],
            ]),
            'blue-tea' => self::pack([
                'لون أزرق طبيعي بدون ألوان صناعية',
                'نقطة ليمون واللون يقلب بنفسجي',
                'يتشرب سخن أو ساقع',
                'طقس نشاط هادي في أي وقت',
                $q[0], $q[2],
            ]),
            'jasmine-balls' => self::pack([
                'كور ياسمين بتتفتح في الكوباية',
                'ريحة طبيعية وتجربة أنيقة',
                'تتعمل أكتر من مرة',
                'هدية شيك مع روتين حيوية الراجل',
                $q[2],
            ]),
            'damask-rose' => self::pack([
                'براعم ورد محمدي مجففة',
                'ريحة قوية وتتشرب لوحدها أو مع الشاي',
                'تكملة هادية بعد روتين القدرة',
                'شكلها حلو في الكوباية',
                $q[0], $q[2],
            ]),
            'matcha-premium' => self::pack([
                'ماتشا بريميوم بلون أخضر زاهي',
                'طاقة أنظف مع صفاء ذهني للشغل',
                'لاتيه سخن أو ساقع',
                'الكيس يكفي كوبايات كتير',
                $q[1], $q[2],
            ]),
        ];
    }

    /** @param  list<string|list<string>>  $parts */
    private static function unique(array $parts): array
    {
        $flat = [];
        foreach ($parts as $p) {
            if (is_array($p)) {
                foreach ($p as $line) {
                    $flat[] = (string) $line;
                }
            } else {
                $flat[] = (string) $p;
            }
        }

        return array_values(array_unique(array_filter($flat, fn ($s) => trim($s) !== '')));
    }

    /** Classify a benefit line for sectional UI. */
    public static function group(string $benefit): string
    {
        $b = mb_strtolower($benefit);
        foreach (['حيوي', 'رجا', 'رغب', 'قدر', 'علاق', 'عريس', 'رجول', 'حميم', 'شريك', 'زوج'] as $n) {
            if (str_contains($b, $n)) {
                return 'sexual';
            }
        }
        foreach (['مناع', 'درع الجسم', 'عافي', 'موسم', 'مقاوم', 'حماية', 'صلاب'] as $n) {
            if (str_contains($b, $n)) {
                return 'immunity';
            }
        }
        foreach (['طاق', 'تحمل', 'جيم', 'شغل', 'حماس', 'نشيط', 'صباح', 'تركيز', 'نكش', 'إرهاق', 'مهام'] as $n) {
            if (str_contains($b, $n)) {
                return 'energy';
            }
        }

        return 'quality';
    }

    public static function groupLabel(string $group): string
    {
        return match ($group) {
            'sexual' => 'قدرة وحيوية للراجل',
            'energy' => 'طاقة ونشاط',
            'immunity' => 'مناعة وعافية',
            default => 'جودة واستخدام',
        };
    }

    public static function groupMeta(string $group): array
    {
        return match ($group) {
            'sexual' => [
                'eyebrow' => 'للرجالة',
                'title' => 'قدرة وحيوية',
                'hint' => '١٥ فايدة مركّزة على الرغبة · القدرة · الثقة',
                'icon' => 'star',
                'tone' => 'gold',
            ],
            'energy' => [
                'eyebrow' => 'نشاط يومي',
                'title' => 'طاقة وتحمّل',
                'hint' => 'صباح · شغل · جيم · يوم طويل',
                'icon' => 'root',
                'tone' => 'leaf',
            ],
            'immunity' => [
                'eyebrow' => 'درع الجسم',
                'title' => 'مناعة وعافية',
                'hint' => 'دعم عام ومقاومة المواسم',
                'icon' => 'shield',
                'tone' => 'cream',
            ],
            default => [
                'eyebrow' => 'الخامة',
                'title' => 'جودة واستخدام',
                'hint' => 'أصل · تغليف · سهولة',
                'icon' => 'box',
                'tone' => 'cream',
            ],
        };
    }

    /** Ordered sections for UI. */
    public static function sectionOrder(): array
    {
        return ['sexual', 'energy', 'immunity', 'quality'];
    }
}
