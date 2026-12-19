<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Storefront experience pack (UX + content + SEO/GEO + herb-commerce trust).
 * Distinct from SmartFeatureCatalog's commerce/admin AI tools.
 *
 * Wave 1–2: features 1–50 (AI/SEO, UX shell, trust basics).
 * Wave 3: features 51–130 (~80) inspired by global herb DTC leaders
 * (Mountain Rose, Gaia, Pukka, Traditional Medicinals, Sacred Plant Co, Herbno)
 * adapted to Sanad: Egyptian Arabic, COD, WhatsApp, 50-year heritage.
 */
class ExperiencePack
{
    /** @return list<array{id:int,key:string,group:string,title_ar:string,description_ar:string}> */
    public static function all(): array
    {
        return self::definitions();
    }

    public static function count(): int
    {
        return count(self::definitions());
    }

    /** @return list<array{slug:string,title:string,blurb:string,keywords:list<string>}> */
    public static function topics(): array
    {
        return [
            ['slug' => 'energy', 'title' => 'طاقة وحيوية', 'blurb' => 'جذور وأعشاب بتساعد على النشاط اليومي من غير منبّهات قاسية.', 'keywords' => ['طاقة', 'جينسنج', 'قوي', 'نشاط', 'حيوية']],
            ['slug' => 'digestion', 'title' => 'هضم وراحة معدة', 'blurb' => 'خيارات لطيفة للهضم والانتفاخ ضمن كتالوج سند.', 'keywords' => ['هضم', 'معدة', 'يانسون', 'نعناع', 'قرفة']],
            ['slug' => 'immunity', 'title' => 'مناعة وموسم', 'blurb' => 'منتجات مناسبة لدعم الجسم في تغيّر الجو.', 'keywords' => ['مناعة', 'زنجبيل', 'عسل', 'ثوم', 'موسم']],
            ['slug' => 'calm', 'title' => 'هدوء ونوم', 'blurb' => 'أعشاب تهدّي الإيقاع اليومي وتساعد على الاسترخاء.', 'keywords' => ['هدوء', 'نوم', 'استرخاء', 'بابونج', 'لافندر']],
            ['slug' => 'men', 'title' => 'عناية رجالي', 'blurb' => 'منتجات وجذور بتطلبها الرجالة أكتر في سند.', 'keywords' => ['رجالة', 'قوه', 'جذور', 'عنبر', 'غزل']],
            ['slug' => 'women', 'title' => 'عناية نسائي', 'blurb' => 'خيارات مناسبة لعرض الستات وفوائد مخصّصة.', 'keywords' => ['ستات', 'أنوثة', 'بشرة', 'شعر', 'دورة']],
            ['slug' => 'roots', 'title' => 'جذور فاخرة', 'blurb' => 'مجموعة الجذور المستوردة والمنتقاة بعناية.', 'keywords' => ['جذر', 'جذور', 'ناشف', 'مستورد']],
            ['slug' => 'tea', 'title' => 'مشروبات عشبية', 'blurb' => 'أعشاب تتنقع أو تتغلي كمشروب يومي.', 'keywords' => ['شاي', 'نقع', 'غلي', 'مشروب', 'كيس']],
            ['slug' => 'skin', 'title' => 'بشرة ولمعة', 'blurb' => 'أعشاب وبودر بتدخل في روتين العناية بالمظهر من جوّا وبرّا.', 'keywords' => ['بشرة', 'لمعة', 'وجه', 'ماسك', 'توت']],
            ['slug' => 'focus', 'title' => 'تركيز وذهن', 'blurb' => 'خيارات تدعم الصفا الذهني والانتباه في اليوم الطويل.', 'keywords' => ['تركيز', 'ذهن', 'ماتشا', 'شاي أخضر', 'انتباه']],
            ['slug' => 'powders', 'title' => 'بودر ناعم', 'blurb' => 'أشكال مطحونة جاهزة للخلط في لبن أو عصير أو ماسك.', 'keywords' => ['بودر', 'مطحون', 'ناعم', 'مسحوق']],
            ['slug' => 'gifts', 'title' => 'هدايا وأناقة', 'blurb' => 'منتجات بشكل شيك مناسبة للإهداء أو الطقس الخاص.', 'keywords' => ['هدية', 'ياسمين', 'كورة', 'شيك', 'أنيق']],
        ];
    }

    /** @return array{slug:string,title:string,blurb:string,keywords:list<string>}|null */
    public static function topic(string $slug): ?array
    {
        foreach (self::topics() as $t) {
            if ($t['slug'] === $slug) {
                return $t;
            }
        }

        return null;
    }

    /** @return Collection<int, Product> */
    public static function productsForTopic(array $topic, int $limit = 12): Collection
    {
        $keywords = $topic['keywords'] ?? [];
        $products = Product::active()->with(['category', 'activeVariants', 'images'])->get();

        $scored = $products->map(function (Product $p) use ($keywords) {
            $hay = Str::lower(implode(' ', array_filter([
                $p->name, $p->subtitle, $p->category?->name,
                is_array($p->best_for) ? implode(' ', $p->best_for) : '',
                is_array($p->benefits) ? implode(' ', $p->benefits) : '',
            ])));
            $score = 0;
            foreach ($keywords as $kw) {
                if (Str::contains($hay, Str::lower($kw))) {
                    $score += 2;
                }
            }

            return ['p' => $p, 'score' => $score];
        })->filter(fn ($r) => $r['score'] > 0)
            ->sortByDesc('score')
            ->take($limit)
            ->pluck('p')
            ->values();

        if ($scored->isNotEmpty()) {
            return $scored;
        }

        return $products->take($limit)->values();
    }

    /** Seasonal tip strip copy (Egypt-aware, non-medical). */
    public static function seasonalTip(?\DateTimeInterface $now = null): array
    {
        $m = (int) ($now ?? now())->format('n');

        return match (true) {
            in_array($m, [12, 1, 2], true) => [
                'title' => 'نصيحة الشتاء',
                'body' => 'في البرد، المشروبات الدافية من الأعشاب بتكون ألطف على الروتين اليومي — اختار من عروض النهارده أو اسأل الكونسيرج.',
                'cta' => 'شوف العروض',
                'href' => '/offers',
            ],
            in_array($m, [3, 4, 5], true) => [
                'title' => 'نصيحة الربيع',
                'body' => 'موسم تجديد الروتين: قارن الأعشاب أو خد اختبار «إيه المناسب ليك؟» قبل ما تطلب.',
                'cta' => 'ابدأ الاختبار',
                'href' => '/quiz',
            ],
            in_array($m, [6, 7, 8], true) => [
                'title' => 'نصيحة الصيف',
                'body' => 'اشرب سوائل كفاية واختار أحجام مناسبة لأيامك — أداة تكلفة اليوم على صفحة المنتج بتساعدك تحسب.',
                'cta' => 'تصفّح المتجر',
                'href' => '/shop',
            ],
            default => [
                'title' => 'نصيحة الخريف',
                'body' => 'الجو متغيّر: ثبّت طلبك بدري من العروض، والتوصيل لكل محافظات مصر مع الدفع عند الاستلام.',
                'cta' => 'العروض',
                'href' => '/offers',
            ],
        };
    }

    /** Tiny herb glossary for tooltips (non-medical, store-facing). */
    public static function glossary(): array
    {
        return [
            'جينسنج' => 'جذر آسيوي مشهور في الكتالوج بطاقته التقليدية؛ عندنا أشكال ناشفة ومستورد بعناية.',
            'قسط' => 'جذر عطري يُستخدم في التركيبات التقليدية؛ شوف صفحة المنتج لطريقة الاستخدام.',
            'زنجبيل' => 'جذر حار مناسب للمشروبات الدافية؛ اتبع طريقة الاستخدام المكتوبة على المنتج.',
            'بابونج' => 'عشب يتنقع غالبًا كمشروب هادي؛ التفاصيل والجرعات على صفحة المنتج.',
            'عسل' => 'يُذكر أحيانًا مع الأعشاب كمحلي طبيعي — مش بديل لدواء.',
            'نقع' => 'تغطيس العشب في ماء دافئ لمدة معيّنة حسب التعليمات.',
            'غلي' => 'غلي الجذر أو العشب في ماء ثم تهدية؛ مؤقت الغلي الذكي يساعدك بالخطوات.',
            'ماكا' => 'جذر أنديزي يُقدَّم غالبًا كبودر؛ يُخلط في مشروبات أو أكل خفيف حسب صفحة المنتج.',
            'عنزة' => 'اسم شائع لجذر يُستخدم في روتين الطاقة التقليدي؛ التفاصيل على بطاقة المنتج.',
            'ماتشا' => 'بودر شاي أخضر مطحون ناعم؛ يُخفق مع ماء أو لبن حسب التعليمات.',
            'ياسمين' => 'زهور عطرية تُستخدم في مشروبات ومشاهد حسية؛ مش دواء.',
            'توت' => 'ثمار مجففة غنية بالمضادات الطبيعية في العرف التقليدي؛ للاستخدام الغذائي/التقديمي.',
            'بودر' => 'شكل مطحون يسهّل القياس والخلط؛ احفظه بعيدًا عن الرطوبة.',
            'جذر ناشف' => 'جذر مجفف يُغلى أو يُنقع؛ اللون والريحة مؤشرات جودة ظاهرية.',
            'منشأ' => 'البلد أو المنطقة اللي اتورّد منها المنتج لما تكون معلنة عندنا.',
            'نقاوة' => 'ملاحظة جودة ظاهرية (ريحة، لون، خلو من شوائب واضحة) — مش شهادة معمل لكل دفعة.',
            'كود' => 'الدفع عند الاستلام في مصر: تتأكد من الطلب وتدفع لما يوصلك.',
            'ستاك' => 'تجميع منتجات تكمّل بعض لهدف واحد — مش وصفة طبية.',
            'COA' => 'شهادة تحليل معملية (لو متاحة للدُفعة)؛ في سند اسأل واتساب عن تفاصيل الدفعة.',
            'لطين' => 'الاسم العلمي للنبات؛ بيظهر في بطاقة هوية العشب لما يكون معروف عندنا.',
            'ريتا' => 'ثمرة شجرة الصابون الهندية (Reetha / أريشتاكا). قشرتها بتعمل رغوة شامبو — استخدام خارجي، مش للشرب.',
            'أريشتاكا' => 'الاسم الأيورفيدي للريتا. التنظيف الخارجي هو الأساس في المراجع الهندية.',
            'صابونين' => 'مادة طبيعية في قشر الريتا بتطلع رغوة بتنضّف الشعر والقماش.',
        ];
    }

    /** Trust milestones for the 50-year story. */
    public static function milestones(): array
    {
        return [
            ['year' => '١٩٧٠s', 'title' => 'بداية الخبرة', 'body' => 'جذور الخبرة العائلية في انتقاء الأعشاب والجذور.'],
            ['year' => '٢٠٠٠s', 'title' => 'انتشار أوضح', 'body' => 'توسيع الاختيار والتعامل مع مستوردين أوثق.'],
            ['year' => '٢٠٢٠s', 'title' => 'سند أونلاين', 'body' => 'متجر إلكتروني مصري: طلب سريع، واتساب، ودفع عند الاستلام.'],
            ['year' => 'الآن', 'title' => 'ذكاء + أصالة', 'body' => 'أدوات مساعدة للعميل مع نفس الشفافية في المنشأ والاستخدام.'],
        ];
    }

    /**
     * Quality pledges adapted from global herb transparency (non-lab-claim careful).
     *
     * @return list<array{title:string,body:string,icon:string}>
     */
    public static function qualityPledges(): array
    {
        return [
            ['title' => 'منشأ معلن', 'body' => 'بنكتب بلد/منطقة المنشأ على المنتج لما تكون متاحة عندنا — من غير مبالغة.', 'icon' => 'leaf'],
            ['title' => 'انتقاء بالعين والريحة', 'body' => 'خبرة عقود في شكل ولون ورائحة الجذور والأعشاب قبل ما توصل للكيس.', 'icon' => 'spark'],
            ['title' => 'دفعة واضحة عند السؤال', 'body' => 'لو حابب تفاصيل دفعة معيّنة، اسأل واتساب — هنرد بصراحة على المتاح.', 'icon' => 'shield'],
            ['title' => 'تخزين جاف وبارد', 'body' => 'بننصح بعبوة محكمة بعيد عن الضوء والرطوبة بعد الاستلام.', 'icon' => 'cup'],
            ['title' => 'مفيش ضغط وهمي', 'body' => 'التوافر يتحقّق بالتليفون؛ مش بنعرض عدّادات نفاذ كاذبة.', 'icon' => 'check'],
            ['title' => 'دفع عند الاستلام', 'body' => 'تشوف المنتج وتدفع في مصر بعد التأكيد — شفافية زي ما العملاء العالميين يطلبوا ضمانات.', 'icon' => 'cart'],
        ];
    }

    /**
     * Storage guidance by form (global herb best practice, Egypt climate aware).
     *
     * @return array{title:string,tips:list<string>}
     */
    public static function storageTips(?Product $product = null): array
    {
        $form = Str::lower((string) ($product?->form_type ?? ''));
        $name = Str::lower((string) ($product?->name ?? ''));

        if (ReethaCopy::isProduct($product)) {
            return [
                'title' => 'حفظ الريتا بأمان',
                'tips' => [
                    'الحبات والبودرة الناشفة: برطمان محكم بعيد عن الرطوبة والشمس — تقعد شهور.',
                    'الشامبو السائل من غير مواد حافظة: التلاجة ٥–٧ أيام فقط.',
                    'لو الريحة بقت معفنة أو ظهرت طبقة، ارمي السائل.',
                    'ينفع تجمّدي السائل في قالب تلج وتفكّي مكعب قبل كل غسلة.',
                    'متحطيش معلقة مبلولة جوه كيس البودرة.',
                    'الاستخدام خارجي فقط — متتاكلش ومتتشرّبش، وابتعدي عن العين.',
                ],
            ];
        }

        $tips = [
            'احفظ العبوة محكمة القفل بعد كل استخدام.',
            'بعيد عن الشمس المباشرة والحرارة العالية (مطبخ مش فوق البوتاجاز).',
            'مكان جاف — الرطوبة عدو البودر والجذور الناشفة.',
            'ما تحطّش المعلق المبلول جوّه الكيس.',
        ];

        if (Str::contains($form.' '.$name, ['بودر', 'مطحون', 'مسحوق', 'ماتشا'])) {
            $tips[] = 'البودر يتكتّل مع الرطوبة؛ لو لاحظت تكتّل خفيف قلّبه وتهوّي العبوة بسرعة.';
            $tips[] = 'استخدم ملعقة نظيفة وجافة للقياس.';
        } elseif (Str::contains($form.' '.$name, ['جذر', 'ناشف', 'قطع'])) {
            $tips[] = 'الجذور الناشفة تحب مكان بارد وجاف؛ الريحة القوية علامة طزاجة ظاهرية.';
            $tips[] = 'لو هتغلي كمية، خُد اللي محتاجه واقفل باقي الكيس فورًا.';
        } elseif (Str::contains($form.' '.$name, ['شاي', 'ورق', 'زهر', 'كورة'])) {
            $tips[] = 'الأزهار والأوراق تفقد عطرها أسرع — استخدمها في مدة معقولة بعد الفتح.';
        }

        $tips[] = 'اتبع تاريخ/تعليمات الاستخدام على صفحة المنتج؛ المحتوى مش بديل لاستشارة طبية.';

        return [
            'title' => 'حفظ وتخزين بعد الاستلام',
            'tips' => $tips,
        ];
    }

    /**
     * Herb identity / passport card (inspired by botanical labeling on Herbno, Gaia, MRH).
     *
     * @return array{
     *   name:string,
     *   form:?string,
     *   origin:?string,
     *   purity:?string,
     *   plant_part:?string,
     *   sensory:list<string>,
     *   best_for:list<string>,
     *   rows:list<array{label:string,value:string}>
     * }
     */
    public static function herbPassport(Product $product): array
    {
        $form = filled($product->form_type) ? (string) $product->form_type : null;
        $origin = filled($product->origin_country) ? (string) $product->origin_country : null;
        $purity = filled($product->purity_note) ? (string) $product->purity_note : null;
        $plantPart = self::guessPlantPart($product);
        $sensory = self::sensoryNotes($product);
        $bestFor = array_values(array_filter((array) ($product->best_for ?? [])));

        $rows = [];
        $rows[] = ['label' => 'الاسم في المتجر', 'value' => (string) $product->name];
        if ($product->category?->name) {
            $rows[] = ['label' => 'القسم', 'value' => (string) $product->category->name];
        }
        if ($form) {
            $rows[] = ['label' => 'الشكل', 'value' => $form];
        }
        if ($plantPart) {
            $rows[] = ['label' => 'جزء النبات', 'value' => $plantPart];
        }
        if ($origin) {
            $rows[] = ['label' => 'المنشأ', 'value' => $origin];
        }
        if ($purity) {
            $rows[] = ['label' => 'ملاحظة نقاوة', 'value' => $purity];
        }
        if ($sensory !== []) {
            $rows[] = ['label' => 'الملمس الحسي', 'value' => implode(' · ', $sensory)];
        }
        if ($bestFor !== []) {
            $rows[] = ['label' => 'أنسب لـ', 'value' => implode('، ', $bestFor)];
        }

        return [
            'name' => (string) $product->name,
            'form' => $form,
            'origin' => $origin,
            'purity' => $purity,
            'plant_part' => $plantPart,
            'sensory' => $sensory,
            'best_for' => $bestFor,
            'rows' => $rows,
        ];
    }

    /** Soft sensory notes (Pukka-style flavour cues) — non-medical. */
    public static function sensoryNotes(Product $product): array
    {
        $hay = Str::lower(implode(' ', array_filter([
            $product->name, $product->subtitle, $product->form_type, $product->purity_note,
        ])));

        $notes = [];
        if (ReethaCopy::isProduct($product) || Str::contains($hay, ['ريت', 'صابون'])) {
            return [
                'ريحة حامضة طبيعية',
                'لون بني للقشر',
                'رغوة كثيفة بعد الفرك في المية',
            ];
        }
        if (Str::contains($hay, ['جينسنج', 'جذر'])) {
            $notes[] = 'رائحة ترابية عميقة';
            $notes[] = 'طعم مرّ خفيف بعد الغلي';
        }
        if (Str::contains($hay, ['زنجبيل'])) {
            $notes[] = 'سخونة لطيفة على الحلق';
            $notes[] = 'رائحة حارة منعشة';
        }
        if (Str::contains($hay, ['بابونج'])) {
            $notes[] = 'عطر تفاحي هادي';
            $notes[] = 'مشروب ذهبي فاتح';
        }
        if (Str::contains($hay, ['ماتشا', 'شاي أخضر'])) {
            $notes[] = 'لون أخضر زاهي';
            $notes[] = 'طعم عشبي مركّز';
        }
        if (Str::contains($hay, ['ياسمين'])) {
            $notes[] = 'عطر زهري واضح';
            $notes[] = 'تجربة بصرية عند التفتح';
        }
        if (Str::contains($hay, ['بودر', 'مطحون'])) {
            $notes[] = 'قوام ناعم سهل الخلط';
        }
        if (Str::contains($hay, ['عسل'])) {
            $notes[] = 'حلاوة طبيعية';
        }
        if ($notes === [] && filled($product->form_type)) {
            $notes[] = 'اتبع الريحة واللون الظاهرين على العبوة كمؤشر جودة يومي';
        }

        return array_values(array_unique($notes));
    }

    public static function guessPlantPart(Product $product): ?string
    {
        $hay = Str::lower(implode(' ', array_filter([
            $product->name, $product->subtitle, $product->form_type, $product->category?->name,
        ])));

        return match (true) {
            ReethaCopy::isProduct($product) || Str::contains($hay, ['ريت', 'صابون']) => 'قشرة الثمرة (من غير البذرة)',
            Str::contains($hay, ['جذر', 'جذور', 'جينسنج', 'قسط', 'ماكا', 'عنزة', 'زنجبيل']) => 'جذر',
            Str::contains($hay, ['ورق', 'أوراق', 'شاي', 'ماتشا', 'نعناع']) => 'أوراق',
            Str::contains($hay, ['زهر', 'ورد', 'ياسمين', 'بابونج', 'كورة']) => 'أزهار',
            Str::contains($hay, ['توت', 'ثمر', 'بذر', 'بذور']) => 'ثمار / بذور',
            Str::contains($hay, ['بودر', 'مطحون']) => 'مسحوق (من النبات)',
            default => null,
        };
    }

    /**
     * Preparation difficulty hint (guided selling microcopy).
     *
     * @return array{level:string,label:string,hint:string}
     */
    public static function prepDifficulty(Product $product): array
    {
        if (ReethaCopy::isProduct($product)) {
            return [
                'level' => 'medium',
                'label' => 'تحضير شامبو (مش مشروب)',
                'hint' => 'نقع ثم غلي للقشر عشان الرغوة. المية تتحط على الشعر — متتتشرّبش.',
            ];
        }

        $hay = Str::lower(implode(' ', array_filter([$product->name, $product->form_type])));
        $methods = (array) ($product->usage_methods ?? []);

        if (Str::contains($hay, ['بودر', 'مطحون', 'ماتشا']) || count($methods) <= 2) {
            return [
                'level' => 'easy',
                'label' => 'تحضير سهل',
                'hint' => 'خلط أو نقع سريع — مناسب لروتين يومي بدون تعقيد.',
            ];
        }
        if (Str::contains($hay, ['جذر', 'ناشف', 'غلي'])) {
            return [
                'level' => 'medium',
                'label' => 'تحضير متوسط',
                'hint' => 'غلي أو نقع أطول؛ مؤقت الغلي في سند بيساعدك بالخطوات.',
            ];
        }

        return [
            'level' => 'guided',
            'label' => 'بخطوات واضحة',
            'hint' => 'اتبع طرق الاستخدام على الصفحة أو اسأل واتساب لو محتار.',
        ];
    }

    /**
     * Group labels for /experience showcase.
     *
     * @return array<string, string>
     */
    public static function groupLabels(): array
    {
        return [
            'seo' => 'ظهور في البحث والـ AI',
            'ux' => 'تجربة الاستخدام',
            'content' => 'محتوى وثقة',
            'trust' => 'شفافية وجودة الأعشاب',
            'product' => 'صفحة المنتج الغنية',
            'discovery' => 'اكتشاف واختيار أذكى',
            'commerce' => 'تسوق وتحويل واضح',
            'care' => 'بعد الشراء والعناية',
        ];
    }

    /**
     * @return list<array{id:int,key:string,group:string,title_ar:string,description_ar:string}>
     */
    protected static function definitions(): array
    {
        $f = fn (int $id, string $key, string $group, string $title, string $desc) => compact('id', 'key', 'group') + [
            'title_ar' => $title,
            'description_ar' => $desc,
        ];

        return [
            // —— AI / SEO / GEO (1–18)
            $f(1, 'ai_txt', 'seo', 'ملف ai.txt', 'سياسة واضحة لمحركات الذكاء: إيه يتنقّل وإزاي نستشهد بسند.'),
            $f(2, 'humans_txt', 'seo', 'ملف humans.txt', 'جهة اتصال بشرية للمتجر بمحركي البحث والمطورين.'),
            $f(3, 'blog_atom_feed', 'seo', 'خلاصة المدونة', 'تغذية Atom للمقالات عشان الفهرسة والمتابعة.'),
            $f(4, 'products_json_feed', 'seo', 'تغذية منتجات JSON', 'كتالوج مقروء للآلات: أسعار وروابط Markdown.'),
            $f(5, 'facts_json_feed', 'seo', 'تغذية الحقائق', 'حقائق المتجر بصيغة JSON موحّدة مع صفحة من نحن.'),
            $f(6, 'knowledge_hub', 'seo', 'مركز المعرفة', 'صفحة كيانات تلخّص سند للأفراد ومحركات الإجابة.'),
            $f(7, 'cite_page', 'seo', 'صفحة الاستشهاد', 'صيغة اقتباس جاهزة للمقالات والمساعدين الذكيين.'),
            $f(8, 'topic_hubs', 'seo', 'محاور المواضيع', 'صفحات أهداف (طاقة، هضم، هدوء…) تربط المنتجات دلاليًا.'),
            $f(9, 'howto_schema', 'seo', 'بيانات HowTo', 'خطوات الاستخدام كـ Schema عشان تظهر كتعليمات.'),
            $f(10, 'speakable_product', 'seo', 'Speakable للمنتج', 'تحديد فقرات تصلح للقراءة الصوتية والإجابة المباشرة.'),
            $f(11, 'geo_answer_box', 'content', 'صندوق إجابة مباشرة', 'خلاصة جاهزة للاقتباس أعلى صفحة المنتج والمقال.'),
            $f(12, 'copy_citation', 'ux', 'نسخ الاقتباس', 'زر ينسخ جملة الاستشهاد مع رابط الصفحة.'),
            $f(13, 'llms_discovery_links', 'seo', 'اكتشاف LLM موسّع', 'llms.txt يشير لكل التغذيات وصفحات المعرفة.'),
            $f(14, 'robots_ai_hints', 'seo', 'إشارات robots للـ AI', 'robots يذكر ai.txt والخلاصات لمحركات الزحف.'),
            $f(15, 'sitemap_experience', 'seo', 'خريطة تجربة موسّعة', 'إضافة المعرفة والمواضيع والاستشهاد للـ sitemap.'),
            $f(16, 'og_article_polish', 'seo', 'Open Graph للمقالات', 'وسوم أغنى لمشاركة المدونة.'),
            $f(17, 'experience_showcase', 'seo', 'عرض ميزات التجربة', 'صفحة /experience توثّق الحزمة لمحركات البحث والشفافية.'),
            $f(18, 'answer_engine_jsonld', 'seo', 'JSON-LD للإجابة', 'سؤال/جواب مهيكل بجانب صندوق الخلاصة.'),

            // —— UX shell (19–36)
            $f(19, 'a11y_toolbar', 'ux', 'شريط إتاحة', 'تكبير خط وتباين عالي وتقليل حركة — محفوظة محليًا.'),
            $f(20, 'scroll_progress', 'ux', 'شريط تقدّم القراءة', 'خط ذهبي أعلى الصفحة يوضح موضعك في المحتوى الطويل.'),
            $f(21, 'back_to_top', 'ux', 'رجوع للأعلى', 'زر يظهر بعد التمرير لتسهيل التنقل على الموبايل.'),
            $f(22, 'recent_drawer', 'ux', 'درج شوفت قبل كده', 'آخر منتجات اتفتحت في شيت سريع.'),
            $f(23, 'coach_marks', 'ux', 'جولة أولى لطيفة', '٣ نصائح للزائر الجديد من غير إزعاج.'),
            $f(24, 'ask_this_page', 'ux', 'اسأل عن الصفحة', 'يفتح الكونسيرج بسياق عنوان الصفحة الحالية.'),
            $f(25, 'form_memory', 'ux', 'ذاكرة النموذج', 'حفظ الاسم والموبايل محليًا لتسريع الطلب السريع.'),
            $f(26, 'reading_mode', 'ux', 'وضع القراءة', 'تركيز على النص في المدونة والأدلة.'),
            $f(27, 'reading_time', 'content', 'وقت القراءة', 'تقدير دقائق المقال بوضوح أكبر.'),
            $f(28, 'auto_toc', 'ux', 'فهرس تلقائي', 'روابط لعناوين المقال للتنقل السريع.'),
            $f(29, 'print_product', 'ux', 'طباعة بطاقة منتج', 'تنسيق طباعة نظيف لصفحة المنتج.'),
            $f(30, 'share_quote', 'ux', 'مشاركة كاقتباس', 'نسخ وصف قصير + الرابط للمشاركة.'),
            $f(31, 'wishlist_share', 'ux', 'مشاركة المفضلة', 'رابط يلخّص عناصر المفضلة للمشاركة.'),
            $f(32, 'order_celebration', 'ux', 'احتفال إتمام الطلب', 'حركة خفيفة عند نجاح الطلب.'),
            $f(33, 'exit_intent_wa', 'ux', 'تذكير واتساب مهذّب', 'على الديسكتوب فقط، مرة واحدة، بدون حيل مزعجة.'),
            $f(34, 'search_empty_chips', 'ux', 'اقتراحات بحث فارغ', 'شيبس أهداف جاهزة لما مفيش نتائج.'),
            $f(35, 'sticky_help_chip', 'ux', 'شريحة مساعدة لاصقة', 'اختصارات: اختبار، قارن، معرفة.'),
            $f(36, 'keyboard_hint', 'ux', 'تلميح اختصارات', 'زر / يفتح البحث على الديسكتوب.'),

            // —— Content & trust (37–46)
            $f(37, 'herb_glossary', 'content', 'قاموس أعشاب', 'تعريفات قصيرة عند المرور على كلمات شائعة.'),
            $f(38, 'seasonal_tip', 'content', 'نصيحة موسمية', 'شريط يتغيّر مع فصول مصر.'),
            $f(39, 'trust_milestones', 'content', 'خط زمني للثقة', 'محطات خبرة الـ ٥٠ عامًا.'),
            $f(40, 'why_sanad', 'content', 'ليه سند', 'مقارنة شفافة: منشأ، دفع عند الاستلام، دعم واتساب.'),
            $f(41, 'related_content_rail', 'content', 'سكة محتوى مرتبط', 'مقالات بجانب المنتج والعكس.'),
            $f(42, 'faq_jump_links', 'ux', 'قفز للأسئلة', 'روابط سريعة لأسئلة المنتج الشائعة.'),
            $f(43, 'freshness_note', 'content', 'ملاحظة حداثة الأسعار', 'تاريخ آخر تحديث ظاهر بجانب السعر/الحقائق.'),
            $f(44, 'honest_stock_note', 'content', 'ملاحظة توافر صادقة', 'توضيح التوافر من غير ضغط وهمي.'),
            $f(45, 'compare_from_benefits', 'ux', 'قارن من الفوائد', 'CTA مقارنة من قسم الفوائد.'),
            $f(46, 'disclaimer_clarity', 'content', 'توضيح المسؤولية', 'تنويه أوضح أن المحتوى مش تشخيص طبي.'),

            // —— Conversion helpers (47–50)
            $f(47, 'governorate_eta_chip', 'ux', 'شريحة موعد محافظة', 'تقدير توصيل سريع بجانب الشراء.'),
            $f(48, 'bundle_nudge_soft', 'ux', 'تلميح تجميع ناعم', 'اقتراح مسار هدف بدون إلحاح.'),
            $f(49, 'whatsapp_context_page', 'ux', 'واتساب بسياق الصفحة', 'رسالة واتساب تتضمّن اسم الصفحة/المنتج.'),
            $f(50, 'footer_experience_links', 'seo', 'روابط تجربة في الفوتر', 'معرفة · استشهاد · مواضيع · تجربة سند ظاهرة للزحف والبشر.'),

            // ============================================================
            // Wave 3 — ~80 features from global herb DTC, Sanad-adapted
            // ============================================================

            // —— trust (51–70) Gaia / Mountain Rose / Sacred Plant transparency
            $f(51, 'herb_passport', 'trust', 'بطاقة هوية العشب', 'بطاقة موحّدة: الشكل، جزء النبات، المنشأ، النقاوة — زي بطاقات الـ botanical labeling العالمية.'),
            $f(52, 'origin_region_clarity', 'trust', 'وضوح منطقة المنشأ', 'عرض بلد/منطقة التوريد لما تكون معلنة، بدون وعود فضفاضة.'),
            $f(53, 'purity_visible_note', 'trust', 'ملاحظة نقاوة ظاهرة', 'ريحة ولون وخلو من شوائب واضحة — خبرة العين قبل أي شعار.'),
            $f(54, 'quality_pledges_panel', 'trust', 'لوحة تعهدات الجودة', 'ست تعهدات شفافة: منشأ، انتقاء، دفعة، تخزين، صدق توافر، كاش عند الاستلام.'),
            $f(55, 'lot_inquiry_whatsapp', 'trust', 'استفسار الدفعة واتساب', 'بديل عملي لـ COA Finder: اسأل عن دفعتك وهنرد بالمتاح بصراحة.'),
            $f(56, 'no_fake_scarcity', 'trust', 'بدون ندرة مزيفة', 'سياسة مكتوبة ضد العدّادات الوهمية — زي ما أفضل المتاجر بتتجنّب الحيل.'),
            $f(57, 'seed_to_shelf_story', 'trust', 'من المصدر للرف', 'سرد مبسّط لمسار الانتقاء والتوريد والتخزين حتى طلبك.'),
            $f(58, 'heritage_as_cert', 'trust', 'الخبرة كشهادة', '٥٠ عام خبرة عائلية كبديل محلي لشهادات الاستيراد المعقّدة — مع شفافية الحدود.'),
            $f(59, 'honest_lab_boundary', 'trust', 'حدود التحليل المعملي', 'نوضّح إمتى عندنا تفاصيل دفعة وإمتى مفيش — من غير ادّعاء معمل وهمي.'),
            $f(60, 'packaging_integrity_tip', 'trust', 'سلامة التعبئة', 'نصيحة فحص الكيس عند الاستلام قبل الدفع الكامل.'),
            $f(61, 'allergen_soft_prompt', 'trust', 'تنبيه حساسية مهذّب', 'تذكير بسؤال واتساب لو عندك حساسية معروفة — مش قائمة طبية كاملة.'),
            $f(62, 'pregnancy_soft_gate', 'trust', 'بوابة حمل/رضاعة لطيفة', 'توجيه للاستشارة قبل الاستخدام الحسّاس — نفس روح safety gates العالمية.'),
            $f(63, 'medication_caution_link', 'trust', 'رابط حذر مع الأدوية', 'يربط لفحص التحذيرات الذكي أو واتساب قبل الدمج مع علاج.'),
            $f(64, 'third_party_voice', 'trust', 'صوت طرف ثالث', 'إبراز تقييمات معتمدة وملخص آراء بدل شهادات ذاتية فقط.'),
            $f(65, 'photo_of_real_lot', 'trust', 'صورة من الواقع', 'تشجيع صور غلاف حقيقية للمنتج؛ الشفافية البصرية زي متاجر الأعشاب الكبرى.'),
            $f(66, 'import_care_note', 'trust', 'ملاحظة عناية الاستيراد', 'جملة قصيرة عن اختيار المستورد وتهوية/تخزين ما بعد الوصول.'),
            $f(67, 'egypt_climate_storage', 'trust', 'تخزين لمناخ مصر', 'إرشادات حفظ تراعي الحر والرطوبة المصرية.'),
            $f(68, 'return_clarity_cod', 'trust', 'وضوح الاستلام والكاش', 'إيه اللي يحصل لو المنتج مختلف عن الوصف — مسار واتساب واضح.'),
            $f(69, 'support_herbalist_wa', 'trust', 'اسأل خبير سند', 'زر «اسأل عن الاستخدام» يعادل Ask an herbalist في المتاجر العالمية عبر واتساب.'),
            $f(70, 'trust_compare_strip', 'trust', 'شريط ليه سند', 'مقارنة سريعة: منشأ معلن · كاش · واتساب · خبرة — مقابل وعود عامة.'),

            // —— product page richness (71–90) Potion / Pukka / TM PDP hierarchy
            $f(71, 'plant_part_label', 'product', 'وسم جزء النبات', 'جذر / ورق / زهر / ثمر — عشان تعرف إيه اللي بتشتريه بالظبط.'),
            $f(72, 'form_type_badge', 'product', 'شارة الشكل', 'ناشف، بودر، كورة، مشروب… ظاهرة بجانب السعر.'),
            $f(73, 'sensory_profile', 'product', 'بروفايل حسي', 'رائحة وطعم وملمس متوقع — زي بطاقات النكهة عند Pukka.'),
            $f(74, 'prep_difficulty', 'product', 'سهولة التحضير', 'سهل / متوسط / بخطوات — يقلل قلق المبتدئ.'),
            $f(75, 'storage_panel', 'product', 'لوحة الحفظ', 'نصائح تخزين بعد الاستلام حسب شكل المنتج.'),
            $f(76, 'usage_methods_gallery', 'product', 'معرض طرق الاستخدام', 'أكتر من طريقة تحضير في بطاقات واضحة.'),
            $f(77, 'dose_schedule_defaults', 'product', 'جدول جرعة افتراضي', 'أيام أخذ وراحة ظاهرة لما تكون معرّفة.'),
            $f(78, 'effect_radar', 'product', 'رادار التأثير', 'طاقة، هدوء، تركيز… كدرجات شفافة غير طبية.'),
            $f(79, 'pairs_with_rail', 'product', 'بيتوافق مع', 'منتجات تكمّل الروتين من غير إجبار شراء.'),
            $f(80, 'best_for_chips', 'product', 'شيبس أنسب لـ', 'وسوم أهداف سريعة من بيانات المنتج.'),
            $f(81, 'quick_facts_row', 'product', 'صف حقائق سريعة', 'وزن/سعر تقريبي، شكل، منشأ في سطر واحد فوق الـ CTA.'),
            $f(82, 'geo_answer_product', 'product', 'خلاصة قابلة للاقتباس', 'جملة واحدة تجاوب «إيه ده؟» لمحركات الإجابة.'),
            $f(83, 'howto_steps_visible', 'product', 'خطوات ظاهرة', 'How-to مقروء للبشر قبل ما يتفهرس للآلات.'),
            $f(84, 'faq_on_pdp', 'product', 'أسئلة على صفحة المنتج', 'إجابات جاهزة تقلل التردد قبل الطلب.'),
            $f(85, 'review_photo_friendly', 'product', 'تقييمات بصور', 'تشجيع رفع انطباع حقيقي مع المحافظة على المراجعة اليدوية.'),
            $f(86, 'compare_blurb_field', 'product', 'نبذة مقارنة', 'جملة جاهزة لصفحات المقارنة بين منتجين.'),
            $f(87, 'audience_dual_copy', 'product', 'نسخ رجالي/نسائي', 'وصف وفوائد متكيّفة مع بوابة الجمهور.'),
            $f(88, 'print_clean_card', 'product', 'بطاقة طباعة نظيفة', 'تطبع الاسم والطريقة والمنشأ بدون فوضى الواجهة.'),
            $f(89, 'share_ready_snippet', 'product', 'مقتطف مشاركة جاهز', 'نسخ اسم + خلاصة + رابط للسوشيال أو العيلة.'),
            $f(90, 'sticky_buy_mobile', 'product', 'شراء لاصق موبايل', 'شريط شراء ثابت مع السعر وواتساب على الشاشات الصغيرة.'),

            // —— discovery (91–105) dual taxonomy, quiz, filters
            $f(91, 'dual_taxonomy_goals', 'discovery', 'تصنيف مزدوج بالأهداف', 'تصفّح بالهدف (طاقة/هدوء) وبالشكل (جذور/مشروبات) زي أفضل UX أعشاب.'),
            $f(92, 'topic_skin_focus', 'discovery', 'محور بشرة وتركيز', 'مواضيع جديدة: بشرة، تركيز، بودر، هدايا.'),
            $f(93, 'guided_quiz', 'discovery', 'اختبار توجيهي', '٣–٥ أسئلة ترشّح منتج — نموذج Traditional Medicinals / Pukka picker.'),
            $f(94, 'compare_desk', 'discovery', 'مكتب المقارنة', 'قارن ٢–٣ منتجات جنب بعض قبل ما تقرّر.'),
            $f(95, 'goal_path_journeys', 'discovery', 'رحلات مسار الهدف', 'ترتيب استخدام مقترح لكل هدف.'),
            $f(96, 'smart_intent_search', 'discovery', 'بحث بالنيّة', 'اكتب بالعامية («عايز هدوء») ويظهر أقرب عشب.'),
            $f(97, 'facet_form_origin', 'discovery', 'تصفية شكل ومنشأ', 'فلاتر عملية: الشكل والمنشأ والقسم.'),
            $f(98, 'herb_library_lite', 'discovery', 'مكتبة أعشاب خفيفة', 'قاموس + معرفة + مواضيع كبديل Plant Library.'),
            $f(99, 'recipe_usage_bridge', 'discovery', 'جسر وصفات الاستخدام', 'طرق التحضير كـ «وصفات» قصيرة قابلة للتسوّق.'),
            $f(100, 'gift_finder_topic', 'discovery', 'موضوعة الهدايا', 'محور هدايا وأناقة لمنتجات الشكل الشيك.'),
            $f(101, 'bestsellers_anchor', 'discovery', 'مرساة الأكثر طلبًا', 'دخول سريع للأكثر مبيعًا من الهيرو.'),
            $f(102, 'offers_today_rail', 'discovery', 'سكة عروض النهارده', 'عروض يومية واضحة بدون إخفاء السعر الأصلي.'),
            $f(103, 'empty_search_goals', 'discovery', 'فراغ بحث هادف', 'لما مفيش نتيجة: شيبس أهداف بدل صفحة ميتة.'),
            $f(104, 'personalize_rail', 'discovery', 'شريط «ليك»', 'ترشيحات من تصفّحك السابق.'),
            $f(105, 'recent_continuity_bar', 'discovery', 'كمال من حيث وقفت', 'آخر منتجات اتفتحت في درج سريع.'),

            // —— commerce (106–118) conversion without dark patterns
            $f(106, 'cod_first_checkout', 'commerce', 'كاش أولًا', 'الدفع عند الاستلام كمسار افتراضي مصري موثوق.'),
            $f(107, 'whatsapp_order_lane', 'commerce', 'مسار طلب واتساب', 'طلب كامل أو استفسار سعر من غير عائق حساب.'),
            $f(108, 'quick_order_sheet', 'commerce', 'شيت طلب سريع', 'اسم وموبايل ومحافظة بخطوات قصيرة.'),
            $f(109, 'size_value_hint', 'commerce', 'تلميح قيمة الحجم', 'هل الكيس الأكبر أوفر ليك؟ تلميح توفير مهذّب.'),
            $f(110, 'cost_per_day_chip', 'commerce', 'تكلفة اليوم', 'حسبة تقريبية من الجرعة والسعر — شفافية تكلفة.'),
            $f(111, 'pack_size_advisor', 'commerce', 'مستشار حجم العبوة', 'يقترح حجم يكفيك عدد أيام.'),
            $f(112, 'gov_shipping_eta', 'commerce', 'ETA بالمحافظة', 'موعد تقريبي حسب محافظة مصر.'),
            $f(113, 'cart_offer_match', 'commerce', 'عروض على السلة', 'مطابقة عروض نشطة لمحتوى السلة.'),
            $f(114, 'soft_bundle_nudge', 'commerce', 'تجميع ناعم', 'اقتراح إضافة مكمّلة من غير بوب-أب عدواني.'),
            $f(115, 'sample_mindset_sizes', 'commerce', 'أحجام للتجربة', 'تشجيع البدء بحجم مناسب قبل الالتزام بكيس كبير.'),
            $f(116, 'gift_message_wa', 'commerce', 'رسالة إهداء واتساب', 'نص جاهز لو الطلب هدية لحد.'),
            $f(117, 'reorder_window_hint', 'commerce', 'نافذة إعادة الطلب', 'تذكير لطيف قبل ما الكمية تخلص حسب جدول الاستخدام.'),
            $f(118, 'transparent_fees_note', 'commerce', 'ملاحظة رسوم واضحة', 'الشحن أو أي إضافة تظهر قبل التأكيد — بدون مفاآت.'),

            // —— care after purchase (119–130)
            $f(119, 'unbox_checklist', 'care', 'قائمة عند الفتح', 'اتأكد من الاسم والوزن والرائحة قبل الاستخدام.'),
            $f(120, 'first_brew_guide', 'care', 'دليل أول تحضير', 'خطوات أول غلي/نقع مع المؤقت الذكي.'),
            $f(121, 'routine_morning_night', 'care', 'روتين صباح/مساء', 'مقترح توقيت بسيط من بيانات الجرعة.'),
            $f(122, 'rest_days_reminder', 'care', 'تذكير أيام الراحة', 'لو المنتج له أيام راحة، بنوضّحها بوضوح.'),
            $f(123, 'storage_after_open', 'care', 'الحفظ بعد الفتح', 'إرشادات مخصّصة للبودر والجذور في جو مصر.'),
            $f(124, 'usage_progress_tracker', 'care', 'متتبّع أيام الاستخدام', 'عدّاد خفيف لأيام الأخذ والراحة على الجهاز.'),
            $f(125, 'wa_followup_friendly', 'care', 'متابعة واتساب ودودة', 'مسار سؤال بعد الاستلام من غير سبام.'),
            $f(126, 'reorder_one_tap_context', 'care', 'إعادة طلب بسياق', 'رسالة واتساب فيها اسم المنتج والحجم السابق.'),
            $f(127, 'educate_then_sell', 'care', 'تثقيف ثم بيع', 'مقالات وأدلة مربوطة بالمنتج بعد الشراء كمان.'),
            $f(128, 'seasonal_repurchase_tip', 'care', 'تلميح إعادة شراء موسمي', 'نصيحة تتغيّر مع الشتاء/الصيف لإعادة التخزين.'),
            $f(129, 'community_review_invite', 'care', 'دعوة تقييم صادقة', 'طلب رأي بعد الاستخدام الفعلي — مش بعد الطلب مباشرة فقط.'),
            $f(130, 'care_disclaimer_footer', 'care', 'تنويه عناية دائم', 'تذكير ثابت: المحتوى للتعريف بالمنتج — مش تشخيص أو علاج.'),
        ];
    }
}
