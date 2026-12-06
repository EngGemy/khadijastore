<?php

namespace Database\Seeders;

use App\Models\Comparison;
use App\Models\HerbGuide;
use App\Models\Product;
use App\Models\QuizQuestion;
use Illuminate\Database\Seeder;

class WellnessCommerceSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedProductEffects();
        $this->seedComparisons();
        $this->seedGuides();
        $this->seedQuiz();
    }

    protected function seedProductEffects(): void
    {
        $effects = [
            'ginseng-fresh' => [
                'effect_energy' => 9, 'effect_vitality' => 8, 'effect_focus' => 7,
                'effect_immunity' => 6, 'effect_libido' => 8, 'effect_calm' => 3,
                'origin_country' => 'كوريا', 'purity_note' => 'جذور كاملة · بدون إضافات',
                'form_type' => 'جذور كاملة', 'best_for' => ['طاقة الصباح', 'حيوية الرجالة', 'تحمل'],
                'compare_blurb' => 'أقوى اختيار يومي للطاقة والتحمل والدعم الجنسي العام.',
                'urgency_label' => 'الأكثر طلبًا هالأسبوع',
                'usage_methods' => [
                    ['title' => 'شاي الجذور', 'body' => 'قطّع شريحة رفيعة واغليها 5–10 دقايق في كوباية مية، واشربها دافية.'],
                    ['title' => 'مضغ بطيء', 'body' => 'امضغ شريحة صغيرة على مهلك بعد الأكل.'],
                    ['title' => 'مع العسل', 'body' => 'لو مطحون: نص معلقة صغيرة مع معلقة عسل مساءً.'],
                ],
                'pairs_slug' => ['tongkat-pebbles'],
            ],
            'ginseng-dry' => [
                'effect_energy' => 8, 'effect_vitality' => 8, 'effect_focus' => 6,
                'effect_immunity' => 6, 'effect_libido' => 7, 'effect_calm' => 3,
                'origin_country' => 'كوريا', 'form_type' => 'جذور كاملة',
                'best_for' => ['طاقة الصباح', 'حيوية الرجالة'],
                'compare_blurb' => 'قريب من الفريش وأنسب للتخزين والطحن.',
            ],
            'ginseng-powder' => [
                'effect_energy' => 8, 'effect_vitality' => 7, 'effect_focus' => 7,
                'effect_immunity' => 5, 'effect_libido' => 7, 'effect_calm' => 3,
                'form_type' => 'بودر', 'best_for' => ['طاقة الصباح', 'سهولة الاستخدام'],
                'compare_blurb' => 'جينسنج بأسهل جرعة يومية في المشروب.',
            ],
            'tongkat-pebbles' => [
                'effect_energy' => 6, 'effect_vitality' => 8, 'effect_focus' => 5,
                'effect_immunity' => 4, 'effect_libido' => 9, 'effect_calm' => 2,
                'origin_country' => 'ماليزيا', 'purity_note' => 'شرائح جذر أصلي',
                'form_type' => 'شرائح', 'best_for' => ['حيوية الرجالة', 'دعم الانتصاب', 'هدية عريس'],
                'compare_blurb' => 'أوضح في جانب القدرة والحيوية الرجالية، وبيتكمل مع الجينسنج.',
                'pairs_slug' => ['ginseng-fresh'],
            ],
            'tongkat-powder' => [
                'effect_energy' => 6, 'effect_vitality' => 8, 'effect_focus' => 5,
                'effect_immunity' => 4, 'effect_libido' => 9, 'effect_calm' => 2,
                'form_type' => 'بودر', 'best_for' => ['حيوية الرجالة', 'دعم الانتصاب'],
                'compare_blurb' => 'تونكات أسهل في الجرعة من الشرايح.',
            ],
            'goat-weed-leaf' => [
                'effect_energy' => 5, 'effect_vitality' => 7, 'effect_focus' => 4,
                'effect_immunity' => 4, 'effect_libido' => 8, 'effect_calm' => 3,
                'form_type' => 'شاي / زهور', 'best_for' => ['حيوية الرجالة', 'الرغبة'],
                'compare_blurb' => 'عشبة تقليدية بتتعمل شاي، بتكمل مسار القدرة.',
            ],
            'goat-weed-powder' => [
                'effect_energy' => 5, 'effect_vitality' => 7, 'effect_focus' => 4,
                'effect_immunity' => 4, 'effect_libido' => 8, 'effect_calm' => 3,
                'form_type' => 'بودر', 'best_for' => ['حيوية الرجالة'],
                'compare_blurb' => 'نفس العشبة بجرعة أسهل.',
            ],
            'maca' => [
                'effect_energy' => 7, 'effect_vitality' => 7, 'effect_focus' => 5,
                'effect_immunity' => 5, 'effect_libido' => 6, 'effect_calm' => 4,
                'origin_country' => 'بيرو', 'form_type' => 'بودر',
                'best_for' => ['طاقة يومية', 'للستات', 'مبتدئين'],
                'compare_blurb' => 'سوبر فود ألطف، مناسب رجالة وستات للروتين الطويل.',
            ],
            'matcha-premium' => [
                'effect_energy' => 7, 'effect_vitality' => 5, 'effect_focus' => 8,
                'effect_immunity' => 5, 'effect_libido' => 2, 'effect_calm' => 6,
                'origin_country' => 'اليابان', 'form_type' => 'بودر',
                'best_for' => ['تركيز الشغل', 'طقس التأمل'],
                'compare_blurb' => 'طاقة أنضف مع صفاء ذهني.',
            ],
            'blue-tea' => [
                'effect_energy' => 2, 'effect_vitality' => 3, 'effect_focus' => 4,
                'effect_immunity' => 4, 'effect_libido' => 1, 'effect_calm' => 8,
                'form_type' => 'شاي / زهور', 'best_for' => ['هدوء قبل النوم', 'طقس التأمل'],
                'compare_blurb' => 'هدوء وتجربة حسية — مش بديل للجينسنج في الطاقة.',
            ],
            'damask-rose' => [
                'effect_energy' => 2, 'effect_vitality' => 3, 'effect_focus' => 3,
                'effect_immunity' => 3, 'effect_libido' => 1, 'effect_calm' => 9,
                'form_type' => 'شاي / زهور', 'best_for' => ['هدوء قبل النوم', 'طقس التأمل'],
                'compare_blurb' => 'روتين مساء هادي مع التأمل الخفيف.',
            ],
            'hell-stone-red' => [
                'effect_energy' => 7, 'effect_vitality' => 9, 'effect_focus' => 6,
                'effect_immunity' => 7, 'effect_libido' => 7, 'effect_calm' => 3,
                'form_type' => 'راتنج', 'best_for' => ['حيوية الرجالة', 'تحمل'],
                'compare_blurb' => 'كثافة عالية — غالبًا بعد تجربة الجذور.',
            ],
            'hell-stone-brown' => [
                'effect_energy' => 6, 'effect_vitality' => 8, 'effect_focus' => 5,
                'effect_immunity' => 6, 'effect_libido' => 6, 'effect_calm' => 3,
                'form_type' => 'راتنج', 'best_for' => ['حيوية الرجالة'],
                'compare_blurb' => 'بديل ألطف شوية من الأحمر حسب التوفر.',
            ],
            'barberry' => [
                'effect_energy' => 3, 'effect_vitality' => 4, 'effect_focus' => 3,
                'effect_immunity' => 6, 'effect_libido' => 2, 'effect_calm' => 4,
                'form_type' => 'جذور كاملة', 'best_for' => ['مناعة الموسم'],
                'compare_blurb' => 'اختيار تقليدي أقرب للمناعة من القدرة.',
            ],
        ];

        foreach ($effects as $slug => $data) {
            $product = Product::where('slug', $slug)->first();
            if (! $product) {
                continue;
            }
            $pairs = [];
            foreach ($data['pairs_slug'] ?? [] as $ps) {
                if ($id = Product::where('slug', $ps)->value('id')) {
                    $pairs[] = $id;
                }
            }
            unset($data['pairs_slug']);
            $data['pairs_with'] = $pairs ?: null;
            $data['show_dose_calculator'] = true;
            $product->update($data);
        }
    }

    protected function seedComparisons(): void
    {
        $bySlug = Product::query()->pluck('id', 'slug');

        Comparison::query()->updateOrCreate(['slug' => 'ginseng-vs-tongkat'], [
            'title' => 'جينسنج ولا تونكات؟',
            'subtitle' => 'طاقة يومية مقابل حيوية رجالية',
            'intro' => 'الجينسنج أنسب للطاقة والتحمل، والتونكات أوضح في جانب القدرة — وكثير بيتجمعوا في عرض واحد.',
            'product_ids' => array_values(array_filter([$bySlug['ginseng-fresh'] ?? null, $bySlug['tongkat-pebbles'] ?? null])),
            'highlight_rows' => [
                ['label' => 'الهدف الأشهر', 'values' => ['طاقة + تحمل', 'قدرة + حيوية']],
            ],
            'verdict' => 'عايز نشاط عام؟ الجينسنج. هدف أوضح في القدرة؟ التونكات أو العرض المجمع.',
            'is_active' => true, 'is_featured' => true, 'sort' => 1,
        ]);

        Comparison::query()->updateOrCreate(['slug' => 'energy-vs-calm'], [
            'title' => 'طاقة الجينسنج ولا هدوء التأمل؟',
            'subtitle' => 'ماتشا وشاي أزرق مقابل الجينسنج',
            'intro' => 'شحن صباحي قوي بالجينسنج، أو صفاء وهدوء بالماتشا/الشاي الأزرق.',
            'product_ids' => array_values(array_filter([
                $bySlug['ginseng-fresh'] ?? null,
                $bySlug['matcha-premium'] ?? null,
                $bySlug['blue-tea'] ?? null,
            ])),
            'highlight_rows' => [
                ['label' => 'وقت مناسب', 'values' => ['صباح', 'تركيز نهاري', 'مساء']],
            ],
            'verdict' => 'ممكن جينسنج للصباح ومشروب هادي للمساء.',
            'is_active' => true, 'is_featured' => true, 'sort' => 2,
        ]);
    }

    protected function seedGuides(): void
    {
        $bySlug = Product::query()->pluck('id', 'slug');

        HerbGuide::query()->updateOrCreate(['slug' => 'ginseng-vs-meditation-routine'], [
            'title' => 'روتين بسيط: جينسنج الصباح + هدوء المساء',
            'excerpt' => 'اربط طاقة الجذور بطقس تأمل خفيف من غير وعود طبية.',
            'body' => "الصباح: شريحة جينسنج في شاي دافي.\n\nالضهر: ماتشا للتركيز.\n\nالمساء: شاي أزرق أو ورد + تنفس بطيء 5 دقايق.",
            'topic' => 'calm',
            'product_ids' => array_values(array_filter([
                $bySlug['ginseng-fresh'] ?? null, $bySlug['matcha-premium'] ?? null, $bySlug['blue-tea'] ?? null,
            ])),
            'cta_label' => 'قارن الخيارات', 'cta_url' => '/compare/energy-vs-calm',
            'is_active' => true, 'is_featured' => true, 'sort' => 1,
        ]);

        HerbGuide::query()->updateOrCreate(['slug' => 'how-to-use-ginseng'], [
            'title' => 'إزاي تستخدم الجينسنج صح في البيت',
            'excerpt' => 'شاي، مضغ، ومع العسل — مع تنبيه الجرعة.',
            'body' => "ابدأ بكمية صغيرة.\n\n1) شاي 5–10 دقايق.\n2) مضغ بعد الأكل.\n3) مع عسل لو مطحون.\n\nلو مش متأكد اسألنا واتساب.",
            'topic' => 'usage',
            'product_ids' => array_values(array_filter([$bySlug['ginseng-fresh'] ?? null, $bySlug['ginseng-powder'] ?? null])),
            'cta_label' => 'اطلب الجينسنج', 'cta_url' => '/p/ginseng-fresh',
            'is_active' => true, 'is_featured' => true, 'sort' => 2,
        ]);

        HerbGuide::query()->updateOrCreate(['slug' => 'power-stack'], [
            'title' => 'ليه ناس كتير بتجمع جينسنج + تونكات؟',
            'excerpt' => 'فكرة التجميع في عروض القوة بدون كلام طبي مبالغ.',
            'body' => "الجينسنج للطاقة والتحمل.\nالتونكات أوضح عند ناس كتير في الحيوية الرجالية.\n\nالتجميع اختيار عملي لو هدفك أوسع من عشبة واحدة.",
            'topic' => 'stack',
            'product_ids' => array_values(array_filter([$bySlug['ginseng-fresh'] ?? null, $bySlug['tongkat-pebbles'] ?? null])),
            'cta_label' => 'شوف العروض', 'cta_url' => '/offers',
            'is_active' => true, 'is_featured' => true, 'sort' => 3,
        ]);
    }

    protected function seedQuiz(): void
    {
        QuizQuestion::query()->delete();

        $rows = [
            [
                'key' => 'gender',
                'question' => 'أنت راجل ولا ست؟',
                'show_if' => null,
                'sort' => 1,
                'options' => [
                    ['label' => 'راجل', 'value' => 'male', 'scores' => ['libido' => 1, 'vitality' => 1], 'product_slugs' => ['ginseng-fresh']],
                    ['label' => 'ست', 'value' => 'female', 'scores' => ['calm' => 1, 'immunity' => 1, 'energy' => 1], 'product_slugs' => ['maca', 'matcha-premium']],
                    ['label' => 'أفضل مش أحدد', 'value' => 'unspecified', 'scores' => ['energy' => 1], 'product_slugs' => ['ginseng-powder', 'maca']],
                ],
            ],
            [
                'key' => 'age',
                'question' => 'سنّك تقريبًا؟',
                'show_if' => null,
                'sort' => 2,
                'options' => [
                    ['label' => 'أقل من 25', 'value' => 'under_25', 'scores' => ['energy' => 1], 'product_slugs' => ['maca', 'matcha-premium']],
                    ['label' => '25–35', 'value' => '25_35', 'scores' => ['energy' => 1, 'libido' => 1], 'product_slugs' => ['ginseng-fresh']],
                    ['label' => '35–45', 'value' => '35_45', 'scores' => ['vitality' => 2, 'libido' => 1], 'product_slugs' => ['ginseng-fresh', 'tongkat-pebbles']],
                    ['label' => '45–55', 'value' => '45_55', 'scores' => ['vitality' => 2, 'immunity' => 1], 'product_slugs' => ['ginseng-dry', 'maca']],
                    ['label' => 'أكبر من 55', 'value' => 'over_55', 'scores' => ['immunity' => 2, 'vitality' => 1], 'product_slugs' => ['maca', 'ginseng-powder']],
                ],
            ],
            [
                'key' => 'goal',
                'question' => 'إيه أقرب هدف ليك دلوقتي؟',
                'show_if' => null,
                'sort' => 3,
                'options' => [
                    ['label' => 'دعم الانتصاب والصلابة', 'value' => 'erection', 'for_gender' => 'male', 'scores' => ['libido' => 4, 'vitality' => 2], 'product_slugs' => ['tongkat-pebbles', 'ginseng-fresh']],
                    ['label' => 'الرغبة والنشاط الجنسي', 'value' => 'libido', 'for_gender' => 'male', 'scores' => ['libido' => 3, 'energy' => 1], 'product_slugs' => ['goat-weed-leaf', 'tongkat-pebbles', 'ginseng-fresh']],
                    ['label' => 'التحمل وطول العلاقة', 'value' => 'stamina', 'for_gender' => 'male', 'scores' => ['vitality' => 3, 'libido' => 2, 'energy' => 1], 'product_slugs' => ['ginseng-fresh', 'tongkat-pebbles']],
                    ['label' => 'طاقة وحيوية يومية', 'value' => 'energy', 'scores' => ['energy' => 3, 'vitality' => 2], 'product_slugs' => ['ginseng-fresh', 'maca']],
                    ['label' => 'تركيز ومزاج أحسن', 'value' => 'focus', 'scores' => ['focus' => 3, 'energy' => 1], 'product_slugs' => ['matcha-premium', 'ginseng-powder']],
                    ['label' => 'هدوء / روتين زي التأمل', 'value' => 'calm', 'scores' => ['calm' => 4, 'focus' => 1], 'product_slugs' => ['blue-tea', 'damask-rose', 'matcha-premium']],
                    ['label' => 'طاقة ومناعة ومزاج (مناسب أكتر للستات)', 'value' => 'women_vitality', 'for_gender' => 'female', 'scores' => ['energy' => 2, 'immunity' => 2, 'calm' => 1], 'product_slugs' => ['maca', 'matcha-premium', 'blue-tea']],
                ],
            ],
            [
                'key' => 'erection',
                'question' => 'بالنسبة للانتصاب، الوضع إيه؟',
                'show_if' => ['gender' => ['male'], 'goal' => ['erection', 'libido', 'stamina']],
                'sort' => 4,
                'options' => [
                    ['label' => 'مفيش مشكلة واضحة… عايز تعزيز بس', 'value' => 'none', 'scores' => ['libido' => 1, 'vitality' => 1], 'product_slugs' => ['ginseng-fresh']],
                    ['label' => 'أحيانًا ضعيف', 'value' => 'sometimes', 'scores' => ['libido' => 3, 'vitality' => 2], 'product_slugs' => ['ginseng-fresh', 'tongkat-pebbles']],
                    ['label' => 'غالبًا ضعيف / مش ثابت', 'value' => 'often', 'scores' => ['libido' => 4, 'vitality' => 3], 'product_slugs' => ['tongkat-pebbles', 'ginseng-fresh', 'hell-stone-red']],
                    ['label' => 'مش حابب أفصّل', 'value' => 'prefer_not', 'scores' => ['vitality' => 1], 'product_slugs' => ['ginseng-fresh', 'tongkat-powder']],
                ],
            ],
            [
                'key' => 'activity',
                'question' => 'نشاطك الجنسي تقريبًا؟',
                'show_if' => ['gender' => ['male'], 'goal' => ['erection', 'libido', 'stamina']],
                'sort' => 5,
                'options' => [
                    ['label' => 'نادر', 'value' => 'rare', 'scores' => ['libido' => 2], 'product_slugs' => ['tongkat-pebbles']],
                    ['label' => 'مرة في الأسبوع تقريبًا', 'value' => 'weekly', 'scores' => ['libido' => 2, 'vitality' => 1], 'product_slugs' => ['ginseng-fresh', 'tongkat-pebbles']],
                    ['label' => '2–3 مرات أسبوعيًا', 'value' => 'few_weekly', 'scores' => ['vitality' => 2, 'energy' => 1], 'product_slugs' => ['ginseng-fresh']],
                    ['label' => 'أكتر من كده', 'value' => 'high', 'scores' => ['energy' => 2, 'vitality' => 2], 'product_slugs' => ['ginseng-fresh', 'maca']],
                ],
            ],
            [
                'key' => 'women_focus',
                'question' => 'إيه اللي محتاجاه أكتر الفترة دي؟',
                'show_if' => ['gender' => ['female']],
                'sort' => 4,
                'options' => [
                    ['label' => 'طاقة من غير توتر', 'value' => 'soft_energy', 'scores' => ['energy' => 2, 'calm' => 1], 'product_slugs' => ['maca', 'matcha-premium']],
                    ['label' => 'مزاج وهدوء', 'value' => 'mood', 'scores' => ['calm' => 3], 'product_slugs' => ['damask-rose', 'blue-tea']],
                    ['label' => 'مناعة وروتين يومي', 'value' => 'immunity', 'scores' => ['immunity' => 3, 'vitality' => 1], 'product_slugs' => ['maca', 'barberry']],
                    ['label' => 'تركيز في الشغل/المذاكرة', 'value' => 'focus', 'scores' => ['focus' => 3], 'product_slugs' => ['matcha-premium']],
                ],
            ],
            [
                'key' => 'medication',
                'question' => 'بتاخد أدوية مزمنة أو منشطات؟',
                'show_if' => null,
                'sort' => 6,
                'options' => [
                    ['label' => 'لا', 'value' => 'none', 'scores' => ['vitality' => 1], 'product_slugs' => []],
                    ['label' => 'ضغط / سكر / قلب / سيولة', 'value' => 'pressure', 'scores' => ['immunity' => 1], 'product_slugs' => ['maca', 'matcha-premium']],
                    ['label' => 'فياجرا / سياليس / منشطات', 'value' => 'ed_pills', 'scores' => ['libido' => 1], 'product_slugs' => ['ginseng-powder', 'maca']],
                    ['label' => 'أدوية تانية / مش حابب أقول', 'value' => 'other', 'scores' => [], 'product_slugs' => ['maca']],
                ],
            ],
            [
                'key' => 'form',
                'question' => 'تحب المنتج يكون إيه؟',
                'show_if' => null,
                'sort' => 7,
                'options' => [
                    ['label' => 'جذور / شرائح (تجربة تقليدية)', 'value' => 'roots', 'scores' => ['energy' => 1], 'product_slugs' => ['ginseng-fresh', 'tongkat-pebbles']],
                    ['label' => 'بودر سهل في المشروب', 'value' => 'powder', 'scores' => ['focus' => 1], 'product_slugs' => ['ginseng-powder', 'maca', 'tongkat-powder']],
                    ['label' => 'شاي / زهور خفيفة', 'value' => 'tea', 'scores' => ['calm' => 2], 'product_slugs' => ['blue-tea', 'damask-rose', 'goat-weed-leaf']],
                    ['label' => 'عرض متجمع جاهز', 'value' => 'bundle', 'scores' => ['libido' => 1, 'energy' => 1, 'vitality' => 1], 'product_slugs' => ['ginseng-fresh', 'tongkat-pebbles']],
                ],
            ],
            [
                'key' => 'timing',
                'question' => 'هتستخدمه امتى غالبًا؟',
                'show_if' => null,
                'sort' => 8,
                'options' => [
                    ['label' => 'الصباح', 'value' => 'morning', 'scores' => ['energy' => 2], 'product_slugs' => ['ginseng-fresh', 'matcha-premium']],
                    ['label' => 'قبل العلاقة / المساء', 'value' => 'evening_sex', 'for_gender' => 'male', 'scores' => ['libido' => 2, 'vitality' => 1], 'product_slugs' => ['tongkat-pebbles', 'ginseng-fresh']],
                    ['label' => 'روتين ثابت كل يوم', 'value' => 'daily', 'scores' => ['vitality' => 2], 'product_slugs' => ['maca', 'ginseng-powder']],
                    ['label' => 'قبل النوم للهدوء', 'value' => 'bedtime', 'scores' => ['calm' => 3], 'product_slugs' => ['blue-tea', 'damask-rose']],
                ],
            ],
        ];

        foreach ($rows as $row) {
            QuizQuestion::create([
                'key' => $row['key'],
                'question' => $row['question'],
                'options' => $row['options'],
                'show_if' => $row['show_if'],
                'is_active' => true,
                'sort' => $row['sort'],
            ]);
        }
    }
}
