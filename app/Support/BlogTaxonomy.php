<?php

namespace App\Support;

use App\Models\BlogPost;

class BlogTaxonomy
{
    /** @return array<string, string> */
    public static function categories(): array
    {
        return [
            'ginseng' => 'الجينسنج',
            'tongkat' => 'التونكات علي',
            'goat-weed' => 'عشبة العنزة',
            'maca' => 'الماكا',
            'shilajit' => 'حجر جهنم',
            'routines' => 'الروتين والعروض',
            'safety' => 'الأمان والاستخدام',
            'care' => 'العناية الخارجية',
        ];
    }

    public static function categoryLabel(?string $slug): ?string
    {
        return self::categories()[$slug] ?? null;
    }

    /** @return array<string, string> */
    public static function tags(): array
    {
        return [
            'energy' => 'طاقة',
            'desire' => 'رغبة',
            'stamina' => 'تحمّل',
            'men' => 'للرجالة',
            'women' => 'للستات',
            'tea' => 'شاي',
            'powder' => 'مطحون',
            'routine' => 'روتين يومي',
            'safety' => 'أمان',
            'offers' => 'عروض',
            'egypt' => 'مصر',
        ];
    }

    public static function tagLabel(?string $slug): ?string
    {
        return self::tags()[$slug] ?? null;
    }

    /** @return array<string, array{category: string, tags: list<string>, facts: list<string>}> */
    public static function posts(): array
    {
        return [
            'korean-red-ginseng-sexual-vitality' => [
                'category' => 'ginseng',
                'tags' => ['energy', 'desire', 'men', 'tea', 'routine'],
                'facts' => [
                    'الجينسنج الأحمر الكوري جذر مطبوخ ومجفف، بيتغلى كشاي يومي.',
                    'المراجعات لقت تحسن متواضع في درجات الوظيفة الجنسية، والأثر مش مضمون لكل راجل.',
                    'في سند الجذور الطازجة كاملة، والدفع عند الاستلام داخل مصر.',
                ],
            ],
            'dried-ginseng-daily-strength-routine' => [
                'category' => 'ginseng',
                'tags' => ['energy', 'stamina', 'men', 'powder', 'routine'],
                'facts' => [
                    'الجينسنج الناشف من نفس عائلة الجذر الأحمر، وتخزينه أطول.',
                    'الطحن يكون على قد يوم أو يومين عشان الرائحة تفضل واضحة.',
                    'الاستمرار أسابيع أهم من تكبير الكمية.',
                ],
            ],
            'ginseng-powder-libido-routine' => [
                'category' => 'ginseng',
                'tags' => ['desire', 'energy', 'men', 'powder', 'routine'],
                'facts' => [
                    'الجينسنج المطحون يتاخد بالمعلقة من غير غلي.',
                    'الجرعة المعتادة ربع لنص معلقة صغيرة على مشروب دافي.',
                    'تكبير الجرعة مش معناه رغبة أعلى، وممكن يسبب أرق عند بعض الناس.',
                ],
            ],
            'fresh-vs-dried-vs-ginseng-powder' => [
                'category' => 'ginseng',
                'tags' => ['energy', 'men', 'tea', 'powder'],
                'facts' => [
                    'الطازج جذور كاملة للشاي، والناشف أنسب للتخزين والطحن، والمطحون أسهل جرعة.',
                    'مفيش دليل إن شكل واحد أقوى جنسيًا من التاني.',
                    'الاختيار حسب سهولة الاستمرار اليومي.',
                ],
            ],
            'tongkat-ali-male-libido-stamina' => [
                'category' => 'tongkat',
                'tags' => ['desire', 'stamina', 'men', 'tea', 'routine'],
                'facts' => [
                    'التونكات علي جذر ماليزي مرّ بيتغلى كشاي.',
                    'بعض التجارب لاحظت تحسن الرغبة، والنتائج مش واحدة في كل الدراسات.',
                    'في سند الشريحة تتغلى حوالي 10 دقايق مرة في اليوم.',
                ],
            ],
            'tongkat-ali-powder-daily-dose' => [
                'category' => 'tongkat',
                'tags' => ['desire', 'stamina', 'men', 'powder', 'routine'],
                'facts' => [
                    'التونكات المطحون نفس الجذر بعد الطحن، من غير غلي.',
                    'البداية ربع معلقة صغيرة، والاستمرار أسابيع أوضح من تجربة يومين.',
                    'المرارة جزء من الخامة، والعسل بيخففها.',
                ],
            ],
            'horny-goat-weed-tea-desire' => [
                'category' => 'goat-weed',
                'tags' => ['desire', 'men', 'tea', 'safety'],
                'facts' => [
                    'عشبة العنزة أوراق تتنقع كشاي، وشهرتها أكبر من الدليل البشري الحالي.',
                    'الورق يتنقع 5–7 دقايق.',
                    'متتجمعش مع أدوية الانتصاب أو النترات من غير طبيب.',
                ],
            ],
            'horny-goat-weed-powder-smoothie' => [
                'category' => 'goat-weed',
                'tags' => ['desire', 'men', 'powder', 'safety'],
                'facts' => [
                    'عشبة العنزة المطحونة تدخل المشروب من غير تصفية.',
                    'الجرعة ربع لنص معلقة صغيرة يوميًا.',
                    'التحذيرات هي نفس تحذيرات الورق.',
                ],
            ],
            'maca-root-male-sexual-desire' => [
                'category' => 'maca',
                'tags' => ['desire', 'energy', 'men', 'powder', 'routine'],
                'facts' => [
                    'الماكا جذر من جبال الأنديز بيتضاف للسموزي أو اللبن.',
                    'الدليل على الرغبة محدود، والتجربة الأشهر ما ربطتش الأثر بارتفاع التستوستيرون.',
                    'الروتين معلقة صغيرة يوميًا لمدة أسابيع، مش جرعة قبل العلاقة بدقايق.',
                ],
            ],
            'maca-for-women-desire-energy' => [
                'category' => 'maca',
                'tags' => ['desire', 'energy', 'women', 'routine'],
                'facts' => [
                    'الماكا غذاء يومي، ومش علاج هرموني.',
                    'نتائج الدراسات الصغيرة على الرغبة بعد انقطاع الطمث متعارضة.',
                    'الحمل والرضاعة والأدوية الهرمونية محتاجة استشارة مختص.',
                ],
            ],
            'red-shilajit-hell-stone-vitality' => [
                'category' => 'shilajit',
                'tags' => ['energy', 'men', 'safety'],
                'facts' => [
                    'حجر جهنم الأحمر خامة كثيفة من عائلة الشيلاجيت.',
                    'الدراسات المتاحة صغيرة، والخام غير المنقّى ممكن يحمل معادن ثقيلة.',
                    'الكمية وطريقة الإذابة تتحدد بعد السؤال، مش بجرعة عشوائية.',
                ],
            ],
            'brown-shilajit-safe-use' => [
                'category' => 'shilajit',
                'tags' => ['energy', 'men', 'safety'],
                'facts' => [
                    'لون حجر جهنم مش مقياس قوة جنسية.',
                    'الإذابة تكون لجزء صغير جدًا في مية دافية حسب توجيه القطعة.',
                    'سند بتبعت صور القطعة وطريقة الاستخدام قبل الطلب.',
                ],
            ],
            'power-offer-ginseng-tongkat' => [
                'category' => 'routines',
                'tags' => ['energy', 'desire', 'men', 'offers', 'routine'],
                'facts' => [
                    'عرض القوة بيجمع جينسنج أحمر مع تونكات علي.',
                    'الأوضح جينسنج الصبح وتونكات المسا، خصوصًا أول أسبوع.',
                    'العرض روتين أسابيع، مش كبسولة قبل العلاقة.',
                ],
            ],
            'groom-box-vitality-herbs' => [
                'category' => 'routines',
                'tags' => ['energy', 'desire', 'men', 'offers'],
                'facts' => [
                    'بوكس العريس باقة روتين قبل الزواج على أسابيع.',
                    'الخامات تتدخل واحدة واحدة، مش كلها في ليلة واحدة.',
                    'التفاصيل والجرامات على صفحة العرض وقت الطلب.',
                ],
            ],
            'ginseng-vs-maca-vs-tongkat' => [
                'category' => 'routines',
                'tags' => ['energy', 'desire', 'men'],
                'facts' => [
                    'الجينسنج أقرب للطاقة والتحمّل، والماكا لرغبة أهدى، والتونكات لمسار رجالي أمرّ.',
                    'البداية بخامة واحدة أوضح من جمع التلاتة في أول يوم.',
                    'التلاتة موجودين في سند بطرق استخدام مختلفة.',
                ],
            ],
            'how-long-vitality-herbs-take-to-work' => [
                'category' => 'safety',
                'tags' => ['routine', 'safety', 'energy', 'desire'],
                'facts' => [
                    'أعشاب الحيوية مش منشطات لحظية.',
                    'التقييم العملي بعد أسابيع من الالتزام، مش بعد أول كوباية.',
                    'لو مفيش فرق بعد المدة المعقولة، متضاعفش الجرعة من نفسك.',
                ],
            ],
            'tribulus-terrestris-hasak-evidence' => [
                'category' => 'safety',
                'tags' => ['desire', 'men', 'safety'],
                'facts' => [
                    'الحسك عشبة مشهورة، ومعظم الدراسات لم تجد رفع ثابت للتستوستيرون.',
                    'سند لا تعرض الحسك حاليًا ضمن الكتالوج النشط.',
                    'البدائل المتاحة تشمل الجينسنج والتونكات والماكا.',
                ],
            ],
            'reetha-not-sexual-herb-external-only' => [
                'category' => 'care',
                'tags' => ['safety', 'women'],
                'facts' => [
                    'الريتا ثمرة صابون للاستخدام الخارجي فقط.',
                    'ممنوع الشرب أو الأكل، والغلي لاستخراج الرغوة مش لتحضير مشروب.',
                    'الريتا مش عشبة قدرة ولا علاقة لها بروتين النشاط الجنسي.',
                ],
            ],
            'morning-energy-intimacy-routine' => [
                'category' => 'routines',
                'tags' => ['energy', 'routine', 'tea'],
                'facts' => [
                    'طاقة اليوم بتأثر على الرغبة والاستعداد.',
                    'الروتين الصباحي يبدأ بخامة واحدة: ماتشا أو ماكا أو جينسنج.',
                    'المنبهات الكتير آخر اليوم بتبوّظ النوم.',
                ],
            ],
            'vitality-herbs-safety-who-should-wait' => [
                'category' => 'safety',
                'tags' => ['safety', 'men', 'women'],
                'facts' => [
                    'الجمع بين كذا جذر في يوم واحد يصعّب معرفة السبب لو حصل تعب.',
                    'أدوية السيولة والسكر والضغط والقلب محتاجة سؤال الطبيب قبل الروتين.',
                    'الحامل والمرضع والأطفال مش جمهور أعشاب الحيوية دي.',
                ],
            ],
            'ginseng-fresh' => [
                'category' => 'ginseng',
                'tags' => ['energy', 'stamina', 'men', 'tea', 'egypt'],
                'facts' => [
                    'الجينسنج الأحمر الكوري الطازج جذور كاملة تتقطع وتتغلى كشاي.',
                    'الاستخدام روتين يومي للطاقة والتحمّل، ومش منشط لحظي.',
                    'السعر والوزن الحاليين على صفحة المنتج في سند.',
                ],
            ],
            'ginseng-dry' => [
                'category' => 'ginseng',
                'tags' => ['energy', 'stamina', 'men', 'powder', 'egypt'],
                'facts' => [
                    'الجينسنج الناشف جاهز للطحن أو الغلي، وتخزينه أطول من الطازج.',
                    'الطحن على قد الاستخدام يحافظ على الريحة.',
                    'السعر الحالي على صفحة المنتج، ومش رقم ثابت في المقال.',
                ],
            ],
        ];
    }

    public static function arabicCopy(string $text): string
    {
        $map = [
            'Panax ginseng' => 'باناكس جينسنج',
            'Eurycoma longifolia' => 'يوريكوما لونجيفوليا',
            'Horny Goat Weed' => 'اسم أجنبي شائع',
            'Tribulus terrestris' => 'تريبولوس تيريستريس',
            'Reetha / Sapindus' => 'من شجر السابيندوس',
            'Epimedium' => 'إبيميديوم',
            'Sapindus' => 'سابيندوس',
            'Reetha' => 'ريتا',
            'مثبطات PDE5' => 'مثبطات إنزيم أدوية الانتصاب',
            'مثبط PDE5' => 'مثبط إنزيم أدوية الانتصاب',
            'إنزيم PDE5' => 'إنزيم أدوية الانتصاب',
            'PDE5' => 'مسار أدوية الانتصاب',
            'Panax' => 'باناكس',
            'بوستر تستوستيرون' => 'رافع تستوستيرون',
            'البوسترات' => 'المكملات',
            'جينسنج بودر بيور' => 'جينسنج مطحون نقي',
            'جينسنج بودر' => 'جينسنج مطحون',
            'تونكات بودر' => 'تونكات مطحون',
            'عشبة العنزة بودر' => 'عشبة العنزة المطحونة',
            'بيور' => 'نقي',
            'الفريش' => 'الطازج',
            'فريش' => 'طازج',
            'سوبر فود' => 'غذاء يومي',
        ];

        $text = str_replace(array_keys($map), array_values($map), $text);
        $text = preg_replace('/البودر(?!ة)/u', 'المطحون', $text) ?? $text;
        $text = preg_replace('/بودر(?!ة)/u', 'مطحون', $text) ?? $text;

        return $text;
    }

    public static function arabicTree(mixed $value): mixed
    {
        if (is_string($value)) {
            return self::arabicCopy($value);
        }

        if (is_array($value)) {
            return array_map(fn ($item) => self::arabicTree($item), $value);
        }

        return $value;
    }

    /** @return array<string, string> */
    public static function usedCategories(): array
    {
        $used = BlogPost::query()
            ->where('is_active', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category');

        return collect(self::categories())->only($used)->all();
    }

    /** @return array<string, string> */
    public static function usedTags(): array
    {
        $used = BlogPost::query()
            ->where('is_active', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->whereNotNull('tags')
            ->pluck('tags')
            ->flatten()
            ->filter()
            ->unique()
            ->values();

        return collect(self::tags())->only($used)->all();
    }
}
