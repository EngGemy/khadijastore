<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Second-wave storefront experience pack (UX + content + SEO/GEO).
 * Distinct from SmartFeatureCatalog's commerce/admin AI tools.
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
        ];
    }
}
