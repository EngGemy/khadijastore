<?php

namespace App\Support;

/**
 * Benefit banks for storefront «الفوايد».
 * Every product gets: ≥20 men’s sexual-health lines + energy + immunity (+ product-specific).
 * Tone: Egyptian Arabic marketing / awareness — no medical cure claims.
 */
class ProductBenefits
{
    /** Shared men’s sexual-health lines (≥20) — base pack for every product. */
    public static function sexualBank(): array
    {
        return [
            'بيدعم الحيوية الرجالية والصحة الجنسية مع الاستمرار المنتظم',
            'بيساعد على إحساس أقوى بالرغبة والنشاط الرجالي',
            'مناسب لروتين القدرة والتحمّل في العلاقة الزوجية',
            'كتير من الرجالة بيلاحظوا ثقة أعلى في نفسهم مع الاستخدام',
            'اختيار شائع لباقات العريس وهدايا الرجولة',
            'بيدعم الإحساس بالرجولة والقوة الداخلية',
            'روتين قدرة يومي ثابت يبني إحساس أوضح مع الوقت',
            'بيفتح شهية النشاط الرجالي تدريجيًا مش ضربة واحدة',
            'من كلاسيكيات وصفات الرجالة في الاستخدام التقليدي',
            'ينفع شريك عايز حيوية جنسية أوضح في حياته الخاصة',
            'بيتجمع ممتاز مع جذور الرجالة في عروض القوة',
            'يساعد على حماس أوضح قبل العلاقة مع الالتزام بالروتين',
            'مناسب لو هدفك نشاط رجالي مش بس طاقة شغل',
            'بيدعم الاستمرارية والتحمل في الجانب الحميمي',
            'تجربة رجالية واضحة الهدف: قدرة · رغبة · ثقة',
            'يعزّز الإحساس بالصلابة والثبات أثناء العلاقة مع الروتين',
            'يساعد الرجالة يفضلوا جاهزين نفسيًا وجسديًا للحميمية',
            'يدعم المزاج الجنسي الإيجابي والرغبة المتجددة',
            'اختيار عملي لو بتدور على صحة جنسية طبيعية للراجل',
            'يبني روتين رجالي متكامل: رغبة + قدرة + ثقة في النفس',
        ];
    }

    /**
     * Extra researched sexual lines by slug (fallback / padding to 20+ unique).
     *
     * @return list<string>
     */
    public static function sexualBankExtended(string $slug): array
    {
        $extra = [
            'ginseng-fresh' => [
                'جذور الجينسنج الأحمر مرتبطة تقليديًا بتنشيط الرغبة الرجالية',
                'يدعم الإحساس بالانتصاب الأوضح ضمن روتين الأعشاب الرجالية',
                'مناسب قبل العلاقة كجزء من روتين حيوية جنسية يومي',
                'يساعد على طاقة جنسية أنظف من غير إرهاق مفاجئ',
                'خامة كاملة تزيد ثقة الراجل في اللي بياخده لقدرته',
                'شاي الجذور يبني إحساس بالصلابة مع الالتزام أسابيع',
                'اختيار أساسي في باقات العريس والصحة الجنسية للراجل',
            ],
            'ginseng-dry' => [
                'نفس عيلة الجينسنج الأحمر لروتين قدرة بعد الطحن',
                'يدعم الرغبة الرجالية بجرعة طازة تطحنها بنفسك',
                'مناسب لروتين انتصاب وحيوية يومي بالبودر أو الغلي',
            ],
            'ginseng-powder' => [
                'بودر الجينسنج يسهّل روتين القدرة الرجالية كل يوم',
                'جرعة بالمعلقة لدعم الرغبة قبل العلاقة أو الجيم',
                'يعزّز الإحساس بالنشاط الجنسي من غير تعقيد الغلي',
            ],
            'tongkat-pebbles' => [
                'تونكات علي مشهور تقليديًا كعشبة قدرة ورغبة للرجالة',
                'يغلي كشاي رجالي لدعم التحمل الحميمي',
                'محور أساسي في باقات العريس والصحة الجنسية',
                'يعزّز الإحساس بالصلابة مع الاستمرار في الغلي اليومي',
                'اختيار قوي لو هدفك وضوح في الجانب الجنسي الرجالي',
                'يرتبط في الاستخدام التقليدي بتقوية الرغبة والرجولة',
                'شاي مرّ واضح الهدف: قدرة · رغبة · ثقة كراجل',
            ],
            'tongkat-powder' => [
                'تونكات بودر لروتين صلابة ورغبة بدون غلي',
                'جرعة أدق لدعم التحمل الحميمي اليومي للرجالة',
                'يسهّل الالتزام بأسابيع القدرة والصحة الجنسية',
            ],
            'maca' => [
                'الماكا مرتبطة في الاستخدام التقليدي بزيادة الرغبة الجنسية',
                'تدعم التحمل العام اللي بينعكس على الأداء الحميمي للراجل',
                'روتين صباحي لطيف للصحة الجنسية على المدى',
                'مناسبة لو عايز رغبة مستقرة من غير توتر',
                'سوبر فود بيرو لدعم الحيوية الرجالية تدريجيًا',
            ],
            'goat-weed-leaf' => [
                'عشبة العنزة في التراث الصيني مرتبطة بطاقة النشاط الجنسي',
                'شاي الأوراق كروتين رغبة وقدرة رجالية هادي',
                'تدعم الإحساس بالحيوية الجنسية مع الاستمرار',
                'كلاسيك Epimedium لروتين الرغبة عند الرجالة',
            ],
            'goat-weed-powder' => [
                'بودر عشبة العنزة يسهّل روتين الرغبة الرجالية',
                'يتضاف للسموزي كدعم يومي للصحة الجنسية',
                'مكمل عملي مع التونكات أو الجينسنج للقدرة',
            ],
            'hell-stone-red' => [
                'الشيلاجيت/حجر جهنم يُربط تقليديًا بكثافة الحيوية الرجالية',
                'يدعم الإحساس بالقوة الجنسية حسب روتين الاستخدام',
                'اختيار مركّز للصحة الجنسية عند الرجالة اللي جربوا جذور قبل كده',
                'خامة كثيفة لروتين الرجولة بعد توجيه الجرعة',
            ],
            'hell-stone-brown' => [
                'حجر جهنم بني لكثافة الحيوية الرجالية حسب القطعة',
                'يدعم الإحساس بالقدرة ضمن استخدام حذر ومنظّم',
                'مكمل قوي لباقات الصحة الجنسية بعد الجذور',
            ],
            'matcha-premium' => [
                'طاقة الماتشا الأنظف تدعم حماس الراجل قبل العلاقة',
                'تركيز أوضح يزيد الثقة في الجانب الحميمي',
                'روتين صباحي يجهّز النشاط الرجالي ليومك',
            ],
            'barberry' => [
                'عافية الجوجي تدعم مزاج ونشاط ينعكسان على الحيوية الرجالية',
                'سناك يومي يساعد الثقة والطاقة قبل اللقاء الحميمي',
            ],
            'blue-tea' => [
                'طقس الشاي الأزرق يهدّي الأعصاب قبل العلاقة الزوجية',
                'جو استرخاء يدعم الثقة الحميمية للراجل',
            ],
            'jasmine-balls' => [
                'ريحة الياسمين تفتح جو رومانسي بجانب روتين القدرة الرجالية',
                'تجربة حسيّة تعزّز المزاج الجنسي الإيجابي',
            ],
            'damask-rose' => [
                'الورد المحمدي يهيّئ مزاج هادي للعلاقة بعد جذور الرجالة',
                'تهدئة حواس تدعم الثقة في الجانب الحميمي',
            ],
        ];

        $base = $extra[$slug] ?? [
            'يدعم روتين الصحة الجنسية الطبيعية للراجل',
            'يعزّز الرغبة الرجالية ضمن استخدام يومي منظم',
            'يساعد على ثقة أعلى في العلاقة والجانب الحميمي',
            'مكمل لجذور القدرة في باقات الرجالة',
            'يبني إحساس تدريجي بالنشاط الجنسي مع الالتزام',
        ];

        return array_map(fn ($l) => $l, array_merge(self::sexualBank(), $base));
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
     * Base pack for every SKU: ≥20 sexual + energy + immunity.
     *
     * @param  list<string>  $extra
     * @return list<string>
     */
    public static function pack(array $extra = [], ?string $slug = null): array
    {
        $sexual = $slug
            ? self::unique([...self::sexualBank(), ...array_slice(self::sexualBankExtended($slug), 20)])
            : self::sexualBank();

        // Guarantee ≥20 sexual lines classified as sexual.
        if (count($sexual) < 20) {
            $sexual = array_slice(self::sexualBankExtended($slug ?: 'generic'), 0, 20);
        }

        return self::unique([
            ...$sexual,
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
            ], 'ginseng-fresh'),
            'ginseng-dry' => self::pack([
                'جذور ناشفة جاهزة للطحن أو الغلي',
                'تطحن على قد احتياجك فتفضل طازة',
                'مناسبة للعطارين والكميات الكبيرة',
                'تخزين أطول مع نفس عيلة الجينسنج',
                $q[0], $q[1], $q[3],
            ], 'ginseng-dry'),
            'ginseng-powder' => self::pack([
                'جينسنج مطحون 100% من غير إضافات',
                'مش محتاج غلي — جرعة سريعة بالمعلقة',
                'بيدوب في المشروبات الدافية والعصاير',
                'أنسب لروتين يومي ثابت',
                $q[1], $q[2],
            ], 'ginseng-powder'),
            'tongkat-pebbles' => self::pack([
                'شرائح تونكات علي الأصلي',
                'معروف باسم الجينسنج الماليزي',
                'أقوى محور قدرة ضمن اختيارات الرجالة',
                'بيتغلي ويتشرب زي الشاي التقليدي',
                'هدية عريس عملية وواضحة الهدف',
                $q[0], $q[2],
            ], 'tongkat-pebbles'),
            'tongkat-powder' => self::pack([
                'تونكات مطحون ناعم — بدون غلي',
                'تتحكم في الجرعة بالظبط كل يوم',
                'نفس هدف الشرايح بشكل أسهل للالتزام',
                'يتضاف للمشروبات والعصاير',
                $q[1], $q[2],
            ], 'tongkat-powder'),
            'goat-weed-leaf' => self::pack([
                'أوراق عشبة العنزة مجففة كاملة',
                'معروفة في الطب الصيني التقليدي',
                'بتتعمل شاي أعشاب بسيط',
                'كلاسيك روتين الرغبة والحيوية',
                $q[0], $q[2],
            ], 'goat-weed-leaf'),
            'goat-weed-powder' => self::pack([
                'عشبة العنزة مطحونة — بدون تصفية',
                'أسهل في المشروبات والسموزي',
                'جرعة يومية سريعة للرجالة',
                'تتكامل مع التونكات أو الجينسنج',
                $q[1], $q[2],
            ], 'goat-weed-powder'),
            'maca' => self::pack([
                'ماكا من جبال الأنديز في بيرو',
                'من أشهر السوبر فود عالميًا',
                'طعم خفيف قريب من المكسرات',
                'بتتضاف للسموزي والشوفان',
                'ألطف لروتين طويل المدى',
                $q[1], $q[2],
            ], 'maca'),
            'hell-stone-red' => self::pack([
                'قطع حجر جهنم أحمر طبيعية',
                'كثافة عالية للحيوية الرجالية',
                'السعر بالقطعة حسب الحجم',
                'صور القطع على واتساب قبل الطلب',
                $q[0], $q[2],
            ], 'hell-stone-red'),
            'hell-stone-brown' => self::pack([
                'قطع حجر جهنم بني طبيعية',
                'حيوية مركّزة من الخامة الطبيعية',
                'السعر بالقطعة حسب الحجم',
                'متغلف ومحفوظ بعناية',
                $q[0], $q[2],
            ], 'hell-stone-brown'),
            'barberry' => self::pack([
                'توت جوجي أحمر مجفف طبيعي',
                'سناك أو على الزبادي والشوفان',
                'يتنقع ويتعمل مشروب',
                'دعم خفيف للعافية اليومية',
                $q[0], $q[2],
            ], 'barberry'),
            'blue-tea' => self::pack([
                'لون أزرق طبيعي بدون ألوان صناعية',
                'نقطة ليمون واللون يقلب بنفسجي',
                'يتشرب سخن أو ساقع',
                'طقس نشاط هادي في أي وقت',
                $q[0], $q[2],
            ], 'blue-tea'),
            'jasmine-balls' => self::pack([
                'كور ياسمين بتتفتح في الكوباية',
                'ريحة طبيعية وتجربة أنيقة',
                'تتعمل أكتر من مرة',
                'هدية شيك مع روتين حيوية الراجل',
                $q[2],
            ], 'jasmine-balls'),
            'damask-rose' => self::pack([
                'براعم ورد محمدي مجففة',
                'ريحة قوية وتتشرب لوحدها أو مع الشاي',
                'تكملة هادية بعد روتين القدرة',
                'شكلها حلو في الكوباية',
                $q[0], $q[2],
            ], 'damask-rose'),
            'matcha-premium' => self::pack([
                'ماتشا بريميوم بلون أخضر زاهي',
                'طاقة أنظف مع صفاء ذهني للشغل',
                'لاتيه سخن أو ساقع',
                'الكيس يكفي كوبايات كتير',
                $q[1], $q[2],
            ], 'matcha-premium'),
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
        foreach (['حيوي', 'رجا', 'رغب', 'قدر', 'علاق', 'عريس', 'رجول', 'حميم', 'شريك', 'زوج', 'انتصاب', 'جنسي', 'صلاب', 'عريس'] as $n) {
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
                'hint' => '٢٠+ فايدة مركّزة على الصحة الجنسية للراجل',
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
    public static function sectionOrder(?string $audience = null): array
    {
        $audience = Audience::normalize($audience) ?? Audience::current() ?? Audience::MALE;

        if ($audience === Audience::FEMALE) {
            return FemaleProductBenefits::sectionOrder();
        }

        return ['sexual', 'energy', 'immunity', 'quality'];
    }

    /**
     * Resolve benefit lines for the active (or given) audience.
     *
     * @param  list<string>|null  $stored
     * @return list<string>
     */
    public static function forAudience(?string $slug, ?array $stored = null, ?string $audience = null): array
    {
        $audience = Audience::normalize($audience) ?? Audience::current() ?? Audience::MALE;

        if (ReethaCopy::matches((string) $slug)) {
            return ReethaCopy::benefits();
        }

        if ($audience === Audience::FEMALE) {
            return FemaleProductBenefits::forSlug((string) $slug);
        }

        $stored = array_values(array_filter((array) $stored, fn ($s) => trim((string) $s) !== ''));

        return $stored !== [] ? $stored : self::bySlug()[(string) $slug] ?? self::pack([], $slug);
    }

    public static function classify(string $benefit, ?string $audience = null): string
    {
        $audience = Audience::normalize($audience) ?? Audience::current() ?? Audience::MALE;

        return $audience === Audience::FEMALE
            ? FemaleProductBenefits::group($benefit)
            : self::group($benefit);
    }

    public static function metaFor(string $group, ?string $audience = null): array
    {
        $audience = Audience::normalize($audience) ?? Audience::current() ?? Audience::MALE;

        return $audience === Audience::FEMALE
            ? FemaleProductBenefits::groupMeta($group)
            : self::groupMeta($group);
    }
}
