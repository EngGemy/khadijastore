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
        $effects = [
            'ginseng-fresh' => [
                'effect_energy' => 9, 'effect_vitality' => 8, 'effect_focus' => 7,
                'effect_immunity' => 6, 'effect_libido' => 7, 'effect_calm' => 3,
                'origin_country' => 'كوريا', 'purity_note' => 'جذور كاملة · بدون إضافات',
                'form_type' => 'جذور كاملة', 'best_for' => ['طاقة الصباح', 'روتين الجيم', 'حيوية الرجالة'],
                'compare_blurb' => 'أقوى اختيار يومي للطاقة والتحمل، أنسب من التونكات لو هدفك نشاط عام.',
                'urgency_label' => 'الأكثر طلبًا هالأسبوع',
                'usage_methods' => [
                    ['title' => 'شاي الجذور', 'body' => 'قطّع شريحة رفيعة واغليها 5–10 دقايق في كوباية مية، واشربها دافية.'],
                    ['title' => 'مضغ بطيء', 'body' => 'امضغ شريحة صغيرة على مهلك بعد الأكل — طعم أقوى وإحساس أوضح.'],
                    ['title' => 'مع العسل', 'body' => 'لو البودر أو المطحون: نص معلقة صغيرة مع معلقة عسل مساءً.'],
                ],
                'pairs_slug' => ['tongkat-pebbles'],
            ],
            'ginseng-dry' => [
                'effect_energy' => 8, 'effect_vitality' => 8, 'effect_focus' => 6,
                'effect_immunity' => 6, 'effect_libido' => 6, 'effect_calm' => 3,
                'origin_country' => 'كوريا', 'form_type' => 'جذور كاملة',
                'best_for' => ['طاقة الصباح', 'مبتدئين'],
                'compare_blurb' => 'قريب من الفريش بس أنسب للتخزين والطحن حسب الطلب.',
            ],
            'ginseng-powder' => [
                'effect_energy' => 8, 'effect_vitality' => 7, 'effect_focus' => 7,
                'effect_immunity' => 5, 'effect_libido' => 6, 'effect_calm' => 3,
                'form_type' => 'بودر', 'best_for' => ['طاقة الصباح', 'تركيز الشغل'],
                'compare_blurb' => 'نفس عائلة الجينسنج بأسهل طريقة استخدام في المشروب.',
            ],
            'tongkat-pebbles' => [
                'effect_energy' => 6, 'effect_vitality' => 8, 'effect_focus' => 5,
                'effect_immunity' => 4, 'effect_libido' => 9, 'effect_calm' => 2,
                'origin_country' => 'ماليزيا', 'purity_note' => 'شرائح جذر أصلي',
                'form_type' => 'شرائح', 'best_for' => ['حيوية الرجالة', 'هدية عريس'],
                'compare_blurb' => 'أقوى في جانب القدرة والحيوية الرجالية، وبيتكمل حلو مع الجينسنج في العروض.',
                'pairs_slug' => ['ginseng-fresh'],
            ],
            'tongkat-powder' => [
                'effect_energy' => 6, 'effect_vitality' => 8, 'effect_focus' => 5,
                'effect_immunity' => 4, 'effect_libido' => 9, 'effect_calm' => 2,
                'form_type' => 'بودر', 'best_for' => ['حيوية الرجالة'],
                'compare_blurb' => 'تونكات أسهل في الجرعة اليومية من الشرايح.',
            ],
            'maca' => [
                'effect_energy' => 7, 'effect_vitality' => 7, 'effect_focus' => 5,
                'effect_immunity' => 5, 'effect_libido' => 6, 'effect_calm' => 4,
                'origin_country' => 'بيرو', 'form_type' => 'بودر',
                'best_for' => ['طاقة الصباح', 'مبتدئين'],
                'compare_blurb' => 'سوبر فود يومي ألطف من الجينسنج، مناسب للروتين الطويل.',
            ],
            'matcha-premium' => [
                'effect_energy' => 7, 'effect_vitality' => 5, 'effect_focus' => 8,
                'effect_immunity' => 5, 'effect_libido' => 2, 'effect_calm' => 6,
                'origin_country' => 'اليابان', 'form_type' => 'بودر',
                'best_for' => ['تركيز الشغل', 'طقس التأمل'],
                'compare_blurb' => 'طاقة أنضف مع صفاء ذهني — أقرب لطقس التركيز/التأمل من جذور الرجالة.',
            ],
            'blue-tea' => [
                'effect_energy' => 2, 'effect_vitality' => 3, 'effect_focus' => 4,
                'effect_immunity' => 4, 'effect_libido' => 1, 'effect_calm' => 8,
                'form_type' => 'شاي / زهور', 'best_for' => ['هدوء قبل النوم', 'طقس التأمل', 'شاي المساء'],
                'compare_blurb' => 'اختيار هدوء ولون وتجربة حسية — مش بديل للجينسنج في الطاقة.',
            ],
            'hell-stone-red' => [
                'effect_energy' => 7, 'effect_vitality' => 9, 'effect_focus' => 6,
                'effect_immunity' => 7, 'effect_libido' => 6, 'effect_calm' => 3,
                'form_type' => 'راتنج', 'best_for' => ['حيوية الرجالة'],
                'compare_blurb' => 'كثافة عالية للحيوية — غالبًا للناس اللي جربوا جذور قبل كده.',
            ],
            'damask-rose' => [
                'effect_energy' => 2, 'effect_vitality' => 3, 'effect_focus' => 3,
                'effect_immunity' => 3, 'effect_libido' => 1, 'effect_calm' => 9,
                'form_type' => 'شاي / زهور', 'best_for' => ['هدوء قبل النوم', 'طقس التأمل', 'شاي المساء'],
                'compare_blurb' => 'تجربة حسية وهدوء — ممتازة لروتين المساء مع التأمل الخفيف.',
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

        $bySlug = Product::query()->pluck('id', 'slug');

        Comparison::query()->updateOrCreate(['slug' => 'ginseng-vs-tongkat'], [
            'title' => 'جينسنج ولا تونكات؟',
            'subtitle' => 'طاقة يومية مقابل حيوية رجالية',
            'intro' => 'الاتنين جذور قوية، بس الهدف مختلف. الجينسنج أنسب للطاقة والتحمل اليومي، والتونكات أوضح في جانب القدرة والحيوية الرجالية — وكثير يطلبوهم مع بعض في عرض القوة.',
            'product_ids' => array_values(array_filter([$bySlug['ginseng-fresh'] ?? null, $bySlug['tongkat-pebbles'] ?? null])),
            'highlight_rows' => [
                ['label' => 'طريقة شائعة', 'values' => ['شاي أو مضغ', 'غلي الشرايح']],
                ['label' => 'ينفع مع', 'values' => ['روتين يومي', 'تجميع مع الجينسنج']],
            ],
            'verdict' => 'عايز نشاط طول اليوم؟ ابدأ بالجينسنج. هدفك أوضح في القدرة؟ التونكات أو العرض اللي بيجمع الاتنين.',
            'is_active' => true,
            'is_featured' => true,
            'sort' => 1,
        ]);

        Comparison::query()->updateOrCreate(['slug' => 'energy-vs-calm'], [
            'title' => 'طاقة الجينسنج ولا هدوء التأمل؟',
            'subtitle' => 'ماتشا وشاي أزرق مقابل الجينسنج',
            'intro' => 'مش كل الأعشاب لنفس اللحظة. لو عايز شحن صباحي قوي: الجينسنج. لو عايز صفاء وطقس هادي زي التأمل: الماتشا أو الشاي الأزرق.',
            'product_ids' => array_values(array_filter([
                $bySlug['ginseng-fresh'] ?? null,
                $bySlug['matcha-premium'] ?? null,
                $bySlug['blue-tea'] ?? null,
            ])),
            'highlight_rows' => [
                ['label' => 'وقت مناسب', 'values' => ['صباح / قبل الشغل', 'تركيز نهاري', 'مساء وهدوء']],
            ],
            'verdict' => 'ممكن تستخدم الجينسنج للصباح، والمشروبات الهادية للمساء — مش لازم تختار واحد بس.',
            'is_active' => true,
            'is_featured' => true,
            'sort' => 2,
        ]);

        HerbGuide::query()->updateOrCreate(['slug' => 'ginseng-vs-meditation-routine'], [
            'title' => 'روتين بسيط: جينسنج الصباح + هدوء المساء',
            'excerpt' => 'ازاي تربط طاقة الجذور بطقس تأمل خفيف من غير مبالغة أو وعود طبية.',
            'body' => "الصباح: شريحة جينسنج رفيعة في شاي دافي، أو مضغ بطيء بعد الفطار.\n\nالضهر: ماتشا لو محتاج تركيز شغل هادي.\n\nالمساء: شاي أزرق أو ورد + 5 دقايق تنفس بطيء (تأمل خفيف) بعيد عن الموبايل.\n\nالفكرة مش إن العشبة «تعالج»، لكن إن الروتين يخلي الاستخدام أوضح وأسهل تلتزم بيه — وده بيزوّد رضاك ويخليك ترجع تطلب.",
            'topic' => 'calm',
            'product_ids' => array_values(array_filter([
                $bySlug['ginseng-fresh'] ?? null,
                $bySlug['matcha-premium'] ?? null,
                $bySlug['blue-tea'] ?? null,
            ])),
            'cta_label' => 'قارن الخيارات',
            'cta_url' => '/compare/energy-vs-calm',
            'is_active' => true,
            'is_featured' => true,
            'sort' => 1,
        ]);

        HerbGuide::query()->updateOrCreate(['slug' => 'how-to-use-ginseng'], [
            'title' => 'إزاي تستخدم الجينسنج صح في البيت',
            'excerpt' => 'ثلاث طرق عملية: شاي، مضغ، ومع العسل — مع تنبيه الجرعة التقريبية.',
            'body' => "ابدأ بكمية صغيرة واتفرج على جسمك.\n\n1) الشاي: شريحة رفيعة + غلي 5–10 دقايق.\n2) المضغ: شريحة صغيرة بعد الأكل.\n3) مع العسل: لو عندك مطحون.\n\nلو مش متأكد من الكمية، استخدم حاسبة الجرعة في صفحة المنتج أو اسألنا واتساب.",
            'topic' => 'usage',
            'product_ids' => array_values(array_filter([$bySlug['ginseng-fresh'] ?? null, $bySlug['ginseng-powder'] ?? null])),
            'cta_label' => 'اطلب الجينسنج',
            'cta_url' => '/p/ginseng-fresh',
            'is_active' => true,
            'is_featured' => true,
            'sort' => 2,
        ]);

        HerbGuide::query()->updateOrCreate(['slug' => 'power-stack'], [
            'title' => 'ليه ناس كتير بتجمع جينسنج + تونكات؟',
            'excerpt' => 'فكرة التجميع في «عرض القوة» بدون كلام طبي مبالغ.',
            'body' => "الجينسنج غالبًا للطاقة والتحمل.\nالتونكات أوضح عند ناس كتير في جانب الحيوية الرجالية.\n\nالتجميع مش سحر — هو اختيار عملي لو هدفك أوسع من عشبة واحدة، وده نفس منطق العروض الجاهزة في سند.",
            'topic' => 'stack',
            'product_ids' => array_values(array_filter([$bySlug['ginseng-fresh'] ?? null, $bySlug['tongkat-pebbles'] ?? null])),
            'cta_label' => 'شوف العروض',
            'cta_url' => '/offers',
            'is_active' => true,
            'is_featured' => false,
            'sort' => 3,
        ]);

        QuizQuestion::query()->delete();
        QuizQuestion::insert([
            [
                'question' => 'إيه أقرب هدف ليك دلوقتي؟',
                'options' => json_encode([
                    ['label' => 'طاقة ونشاط طول اليوم', 'scores' => ['energy' => 3, 'vitality' => 2], 'product_slugs' => ['ginseng-fresh', 'ginseng-powder']],
                    ['label' => 'حيوية وقدرة رجالية', 'scores' => ['libido' => 3, 'vitality' => 2], 'product_slugs' => ['tongkat-pebbles', 'ginseng-fresh']],
                    ['label' => 'تركيز وشغل', 'scores' => ['focus' => 3, 'energy' => 1], 'product_slugs' => ['matcha-premium', 'ginseng-fresh']],
                    ['label' => 'هدوء وطقس زي التأمل', 'scores' => ['calm' => 3, 'focus' => 1], 'product_slugs' => ['blue-tea', 'damask-rose', 'matcha-premium']],
                ], JSON_UNESCAPED_UNICODE),
                'is_active' => true,
                'sort' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'question' => 'إمتى هتستخدم؟',
                'options' => json_encode([
                    ['label' => 'الصباح قبل اليوم', 'scores' => ['energy' => 2, 'focus' => 1], 'product_slugs' => ['ginseng-fresh', 'matcha-premium']],
                    ['label' => 'بعد التمرين / الجيم', 'scores' => ['vitality' => 2, 'energy' => 2], 'product_slugs' => ['ginseng-fresh', 'maca']],
                    ['label' => 'المساء للهدوء', 'scores' => ['calm' => 3], 'product_slugs' => ['blue-tea', 'damask-rose']],
                    ['label' => 'روتين ثابت كل يوم', 'scores' => ['vitality' => 2, 'immunity' => 1], 'product_slugs' => ['maca', 'ginseng-powder']],
                ], JSON_UNESCAPED_UNICODE),
                'is_active' => true,
                'sort' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'question' => 'تحب المنتج يكون إيه؟',
                'options' => json_encode([
                    ['label' => 'جذور كاملة (تجربة تقليدية)', 'scores' => ['energy' => 1], 'product_slugs' => ['ginseng-fresh', 'tongkat-pebbles']],
                    ['label' => 'بودر سهل في المشروب', 'scores' => ['focus' => 1], 'product_slugs' => ['matcha-premium', 'maca', 'ginseng-powder']],
                    ['label' => 'شاي / زهور خفيفة', 'scores' => ['calm' => 2], 'product_slugs' => ['blue-tea', 'damask-rose']],
                    ['label' => 'عرض متجمع جاهز', 'scores' => ['libido' => 1, 'energy' => 1, 'vitality' => 1], 'product_slugs' => ['ginseng-fresh', 'tongkat-pebbles']],
                ], JSON_UNESCAPED_UNICODE),
                'is_active' => true,
                'sort' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
