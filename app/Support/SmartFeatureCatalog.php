<?php

namespace App\Support;

class SmartFeatureCatalog
{
    /** @var list<array{id:int,key:string,title_ar:string,side:string,concept:string,description_ar:string}>|null */
    protected static ?array $items = null;

    /** @return list<array{id:int,key:string,title_ar:string,side:string,concept:string,description_ar:string}> */
    public static function all(): array
    {
        return self::$items ??= self::definitions();
    }

    /** @return list<array{id:int,key:string,title_ar:string,side:string,concept:string,description_ar:string}> */
    public static function storefront(): array
    {
        return array_values(array_filter(self::all(), fn ($f) => $f['side'] === 'store'));
    }

    /** @return list<array{id:int,key:string,title_ar:string,side:string,concept:string,description_ar:string}> */
    public static function admin(): array
    {
        return array_values(array_filter(self::all(), fn ($f) => $f['side'] === 'admin'));
    }

    /** @return array{id:int,key:string,title_ar:string,side:string,concept:string,description_ar:string}|null */
    public static function byKey(string $key): ?array
    {
        foreach (self::all() as $f) {
            if ($f['key'] === $key) {
                return $f;
            }
        }

        return null;
    }

    public static function count(): int
    {
        return count(self::all());
    }

    /** @return list<array{id:int,key:string,title_ar:string,side:string,concept:string,description_ar:string}> */
    protected static function definitions(): array
    {
        return [
            self::f(1, 'concierge_chat', 'كونسيرج سند الذكي', 'store', 'Multi-turn assistant for goals, products, and orders.', 'اسأل بالعامية المصرية عن الهدف، المنتج، أو الطلب — يرشحلك ويوضّح الخطوة الجاية.'),
            self::f(2, 'instant_qa', 'إجابة فورية', 'store', 'One-shot product Q&A with citations from catalog fields.', 'سؤال واحد وإجابة سريعة عن الجرعة، الشكل، أو التوافق — من بيانات المنتج عندنا.'),
            self::f(3, 'cost_per_day', 'تكلفة اليوم', 'store', 'Daily cost from variant price and dose schedule.', 'يعرفك تقريبًا كام بيدفع جسمك في اليوم من الكيس أو العبوة.'),
            self::f(4, 'dose_advisor', 'مستشار الجرعة', 'store', 'Weight/goal-aware dose hints from product defaults.', 'ترشيح جرعة بداية آمنة حسب وزنك وهدفك مع تذكير بمراجعتها مع دكتور.'),
            self::f(5, 'brew_timer', 'مؤقت الغلي', 'store', 'Steep/boil steps for teas and roots.', 'خطوات غلي أو نقع بالتوقيت المناسب لكل نوع عشب.'),
            self::f(6, 'pack_optimizer', 'أحسن عبوة', 'store', 'Pick variant size for target days and budget.', 'يقترح الحجم اللي يكفيك عدد أيام معين من غير ما تضيع فلوس.'),
            self::f(7, 'goal_paths', 'مسارات الأهداف', 'store', 'Curated journeys per wellness goal.', 'مسار جاهز: منتجات + ترتيب استخدام لكل هدف زي طاقة أو هدوء.'),
            self::f(8, 'stack_builder', 'بناء ستاك', 'store', 'Synergy-aware product stacks.', 'يجمع منتجات تكمّل بعض لتحقيق هدف أوضح.'),
            self::f(9, 'caution_checker', 'فحص التحذيرات', 'store', 'Med/condition interaction flags.', 'لو فيه أدوية أو حالة صحية — يطلع تنبيه واضح قبل ما تشتري.'),
            self::f(10, 'smart_search', 'بحث ذكي', 'store', 'Intent + synonym search over catalog.', 'اكتب بالعامية — يفهم الهدف ويعرض أقرب منتجات.'),
            self::f(11, 'personalized_rail', 'شريط ليك', 'store', 'Affinity-based product rail.', 'منتجات متوقعة تعجبك حسب اللي شوفتَه واشتريته.'),
            self::f(12, 'recent_continuity', 'كمل من حيث وقفت', 'store', 'Resume last viewed products.', 'يرجّعك لآخر منتجات فتحتها بسرعة.'),
            self::f(13, 'wishlist_insights', 'رؤى المفضلة', 'store', 'Wishlist timing and bundle hints.', 'يقولك لو في عرض أو حجم أحسن على اللي في المفضلة.'),
            self::f(14, 'review_summary', 'ملخص المراجعات', 'store', 'AI/heuristic digest of approved reviews.', 'خلاصة صادقة من آراء العملاء من غير ما تقرأ كل التعليقات.'),
            self::f(15, 'demand_signal', 'إشارة الطلب', 'store', 'Popularity and scarcity hints.', 'يعرفك المنتج ده عليه طلب قد إيه دلوقتي.'),
            self::f(16, 'shipping_eta', 'موعد التوصيل', 'store', 'Governorate-aware delivery estimate.', 'توقيت توصيل تقريبي حسب المحافظة ومحتوى السلة.'),
            self::f(17, 'reorder_planner', 'مخطط إعادة الطلب', 'store', 'Reorder window from usage schedule.', 'فاكرك تعيد الطلب قبل ما الكيس يخلص.'),
            self::f(18, 'routine_planner', 'مخطط الروتين', 'store', 'Morning/evening routine from products.', 'جدول بسيط: امتى تاخد إيه في اليوم.'),
            self::f(19, 'cart_offer_matcher', 'عروض تناسب السلة', 'store', 'Match active offers to cart lines.', 'يقترح عرض أو تجميع يوفر مع اللي في السلة.'),
            self::f(20, 'wa_composer', 'رسالة واتساب جاهزة', 'store', 'Pre-filled WhatsApp inquiry/order text.', 'يجهّزلك رسالة واتساب بالأسئلة أو الطلب.'),
            self::f(21, 'authenticity_strip', 'شريط الأصالة', 'store', 'Origin/purity trust copy per product.', 'يوضّح المنشأ وملاحظات النقاوة بشكل مختصر.'),
            self::f(22, 'compare_verdict', 'حكم المقارنة', 'store', 'Pick winner among compared products.', 'بعد ما تقارن — يقولك مين أنسب لهدفك.'),
            self::f(23, 'symptom_matcher', 'مطابقة الأعراض', 'store', 'Map symptoms to gentle herb suggestions.', 'توصيف خفيف لأعراضك مع منتجات محتملة — مش تشخيص طبي.'),
            self::f(24, 'savings_hint', 'تلميح التوفير', 'store', 'Upsize/offer savings nudges.', 'يقولك لو تكبر العبوة أو تاخد عرض هتوفر كام.'),
            self::f(25, 'preference_memory', 'ذاكرة التفضيلات', 'store', 'Persist visitor goals and forms.', 'يفتكر هدفك وشكل المنتج اللي بتحبه في الزيارة الجاية.'),
            self::f(26, 'faq_ranker', 'ترتيب الأسئلة', 'store', 'Rank FAQs/questions by relevance.', 'يعرض أهم الأسئلة عن المنتج الأول.'),
            self::f(27, 'voice_search_ui', 'بحث صوتي', 'store', 'Voice-oriented search UX hook.', 'واجهة بحث مناسبة للإدخال الصوتي مع نفس محرك البحث الذكي.'),
            self::f(28, 'usage_progress', 'تقدّم الاستخدام', 'store', 'Track days on/rest off schedule.', 'يتابع معاك أيام الاستخدام وأيام الراحة.'),
            self::f(29, 'goal_bundles', 'حزم الأهداف', 'store', 'Themed bundles per goal.', 'باقات جاهزة بسعر أو تركيبة أوضح لهدف معيّن.'),
            self::f(30, 'smart_empty_states', 'فراغات ذكية', 'store', 'Contextual empty cart/search copy.', 'رسائل مفيدة لما السلة فاضية أو مفيش نتايج بحث.'),

            self::f(31, 'copy_rewriter', 'إعادة صياغة النصوص', 'admin', 'Rewrite product/store copy in Egyptian Arabic.', 'يحسّن الوصف والعناوين بلهجة مصرية مناسبة للمتجر.'),
            self::f(32, 'meta_seo_ai', 'ميتا SEO ذكي', 'admin', 'Generate meta title/description.', 'يكتب عنوان ووصف لمحركات البحث لكل منتج أو صفحة.'),
            self::f(33, 'faq_generator', 'مولّد الأسئلة', 'admin', 'Draft FAQs from product data.', 'يقترح أسئلة شائعة وإجابات من بيانات المنتج.'),
            self::f(34, 'review_reply_drafts', 'مسودات رد المراجعات', 'admin', 'Polite reply drafts for reviews.', 'مسودات ردود محترمة على تعليقات العملاء.'),
            self::f(35, 'review_sentiment', 'مشاعر المراجعات', 'admin', 'Sentiment tags on reviews.', 'يصنّف المراجعات إيجابي/سلبي/محايد لسرعة المتابعة.'),
            self::f(36, 'demand_forecast', 'توقع الطلب', 'admin', 'Forecast SKU demand from orders.', 'تقدير طلب الأسبوع الجاي من سجل الطلبات.'),
            self::f(37, 'reorder_suggestions', 'اقتراح إعادة التوريد', 'admin', 'Restock suggestions from velocity.', 'يقولك إيه اللي هيخلص قريب وتحتاج تعيد توريده.'),
            self::f(38, 'ltv_scoring', 'تقييم قيمة العميل', 'admin', 'Simple LTV tiers from order history.', 'تصنيف خفيف لقيمة العملاء من تكرار الشراء.'),
            self::f(39, 'churn_risk', 'خطر التسرب', 'admin', 'Flag customers likely to lapse.', 'عملاء ما طلبوش من فترة — محتاجين متابعة.'),
            self::f(40, 'abandoned_intent', 'نية مهجورة', 'admin', 'High-intent sessions without checkout.', 'إشارات زيارات قوية من غير ما تتحول لطلب.'),
            self::f(41, 'wa_followup_drafts', 'متابعة واتساب', 'admin', 'Draft follow-up WA messages.', 'رسائل متابعة جاهزة لواتساب للطلبات أو الاستفسارات.'),
            self::f(42, 'order_upsells', 'بيع إضافي للطلب', 'admin', 'Post-order upsell ideas.', 'اقتراح منتج إضافي مناسب بعد تأكيد الطلب.'),
            self::f(43, 'content_gaps', 'فجوات المحتوى', 'admin', 'Missing SEO/guide/compare content.', 'صفحات أو أدلة ناقصة مقارنة بالمنتجات النشطة.'),
            self::f(44, 'auto_effect_tags', 'وسوم التأثير', 'admin', 'Suggest effect scores from copy.', 'يقترح درجات التأثير من وصف المنتج.'),
            self::f(45, 'seo_ai_scores', 'درجات SEO', 'admin', 'Score product pages for SEO.', 'درجة سريعة لجودة SEO لكل منتج.'),
            self::f(46, 'campaign_copy', 'نص الحملات', 'admin', 'Short ad/social copy variants.', 'نسخ إعلانية قصيرة للسوشيال أو السي ماس.'),
            self::f(47, 'daily_ops_briefing', 'ملخص التشغيل اليومي', 'admin', 'Morning ops digest.', 'ملخص صباحي: طلبات، مخزون، مراجعات محتاجة رد.'),
            self::f(48, 'inquiry_categorizer', 'تصنيف الاستفسارات', 'admin', 'Bucket sales/inquiries by topic.', 'يرتّب استفسارات العملاء حسب الموضوع.'),
            self::f(49, 'risk_phone_hints', 'تلميحات أرقام مشبوهة', 'admin', 'Flag odd phone patterns on orders.', 'تنبيه خفيف لأرقام أو تكرار غريب في الطلبات.'),
            self::f(50, 'pricing_advisor', 'مستشار التسعير', 'admin', 'Margin-aware price nudges.', 'اقتراح تعديل سعر بناءً على التكلفة والطلب.'),
            self::f(51, 'bundle_creator', 'منشئ الحزم', 'admin', 'Draft bundle offers from affinities.', 'يقترح عروض تجميع من منتجات بتتباع مع بعض.'),
            self::f(52, 'blog_topics', 'مواضيع المدونة', 'admin', 'Blog topic ideas from catalog gaps.', 'أفكار مقالات مرتبطة بمنتجات واهتمامات العملاء.'),
            self::f(53, 'question_clusters', 'تجميع الأسئلة', 'admin', 'Cluster product questions.', 'يجمع أسئلة العملاء المتشابهة لتسهيل الإجابة.'),
            self::f(54, 'gov_demand_heat', 'حرارة الطلب بالمحافظات', 'admin', 'Orders heatmap by governorate.', 'أين الطلب أقوى جغرافيًا آخر فترة.'),
            self::f(55, 'feature_adoption', 'تبنّي الميزات', 'admin', 'Usage stats for smart features.', 'مين من ميزات الذكاء بتتستخدم أكتر.'),
            self::f(56, 'conversion_dropoffs', 'نقاط التسرب', 'admin', 'Funnel drop-off from feature events.', 'أين الزوار بيقعوا قبل ما يشتروا.'),
            self::f(57, 'spam_review_flags', 'إشارات سبام المراجعات', 'admin', 'Heuristic spam review flags.', 'يرفع مراجعات مشبوهة للمراجعة اليدوية.'),
            self::f(58, 'next_best_actions', 'أفضل خطوة تالية', 'admin', 'Prioritized admin to-do list.', 'قائمة مهام مقترحة لليوم في لوحة التحكم.'),
            self::f(59, 'smart_stock_alerts', 'تنبيهات المخزون الذكية', 'admin', 'Stock risk with demand context.', 'تنبيه مخزون مع سياق الطلب الأخير.'),
            self::f(60, 'compare_page_builder', 'منشئ صفحات مقارنة', 'admin', 'Draft comparison pages from products.', 'يساعد يبني صفحة مقارنة جاهزة بين منتجات.'),
        ];
    }

    /**
     * @return array{id:int,key:string,title_ar:string,side:string,concept:string,description_ar:string}
     */
    protected static function f(int $id, string $key, string $titleAr, string $side, string $concept, string $descriptionAr): array
    {
        return [
            'id' => $id,
            'key' => $key,
            'title_ar' => $titleAr,
            'side' => $side,
            'concept' => $concept,
            'description_ar' => $descriptionAr,
        ];
    }
}