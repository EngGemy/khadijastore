<?php

namespace App\Services\Smart;

use App\Models\Product;
use App\Models\SmartFeatureStat;
use App\Support\GeminiClient;

class AdminCopyStudio
{
    public function __construct(protected GeminiClient $gemini) {}

    /** @return array<string, mixed> */
    public function rewriteProductCopy(Product $product): array
    {
        SmartFeatureStat::bump('copy_rewriter', 'impressions');
        $ai = $this->gemini->generateJson(<<<PROMPT
أعد صياغة وصف منتج أعشاب بعامية مصرية مهذبة:
الاسم: {$product->name}
الوصف الحالي: {$product->subtitle}
JSON: {"subtitle":"...","compare_blurb":"..."}
PROMPT);
        if ($ai) {
            SmartFeatureStat::bump('copy_rewriter', 'completions');

            return ['copy' => $ai, 'source' => 'gemini'];
        }

        return [
            'copy' => [
                'subtitle' => $product->subtitle ?: 'خامة مختارة لروتين يومي ثابت.',
                'compare_blurb' => $product->compare_blurb ?: 'مناسب لمين بيلتزم بجرعة خفيفة أسبوعين.',
            ],
            'source' => 'heuristic',
        ];
    }

    /** @return array<string, mixed> */
    public function metaSeo(Product $product): array
    {
        SmartFeatureStat::bump('meta_seo_ai', 'impressions');

        // Prefer the dedicated SEO fixer (stronger prompt + length/truncation guards).
        $fixed = app(\App\Services\GeminiSeoFixer::class)->fixMeta($product, save: false, force: true);
        if (($fixed['meta_title'] ?? '') !== '' && ($fixed['meta_description'] ?? '') !== '') {
            if ($fixed['source'] === 'gemini') {
                SmartFeatureStat::bump('meta_seo_ai', 'completions');
            }

            return [
                'meta' => [
                    'meta_title' => $fixed['meta_title'],
                    'meta_description' => $fixed['meta_description'],
                ],
                'source' => $fixed['source'],
            ];
        }

        $title = "{$product->name} | سند — أعشاب أصيلة";
        $desc = mb_substr(strip_tags($product->subtitle ?: $product->name), 0, 150);

        return ['meta' => ['meta_title' => $title, 'meta_description' => $desc], 'source' => 'heuristic'];
    }

    /** @return array<string, mixed> */
    public function faqGenerator(Product $product): array
    {
        SmartFeatureStat::bump('faq_generator', 'impressions');
        $ai = $this->gemini->generateJson("3 أسئلة شائعة عن {$product->name} مع إجابات قصيرة. JSON: {\"faqs\":[{\"q\":\"\",\"a\":\"\"}]}");
        if ($ai && is_array($ai['faqs'] ?? null)) {
            SmartFeatureStat::bump('faq_generator', 'completions');

            return ['faqs' => $ai['faqs'], 'source' => 'gemini'];
        }

        return [
            'faqs' => [
                ['q' => 'إزاي أبدأ؟', 'a' => 'جرعة خفيفة يوميًا أسبوعين قبل ما تزود.'],
                ['q' => 'ينفع مع أدوية؟', 'a' => 'لو عندك أمراض مزمنة اسأل طبيبك الأول.'],
            ],
            'source' => 'heuristic',
        ];
    }

    /** @return array<string, mixed> */
    public function reviewReplyDraft(string $reviewBody, int $rating): array
    {
        SmartFeatureStat::bump('review_reply_drafts', 'impressions');
        $ai = $this->gemini->generateText("رد محترم قصير على مراجعة {$rating}/5: {$reviewBody}");
        if ($ai) {
            SmartFeatureStat::bump('review_reply_drafts', 'completions');

            return ['draft' => $ai, 'source' => 'gemini'];
        }

        return [
            'draft' => $rating >= 4
                ? 'شكرًا لتجربتك — سعداء إن الروتين ناسبك. أي سؤال إحنا معاك.'
                : 'شكرًا لصراحتك — تواصل معانا واتساب ونحاول نساعدك في الاستخدام الصح.',
            'source' => 'heuristic',
        ];
    }

    /** @return array<string, mixed> */
    public function campaignCopy(Product $product, string $channel = 'social'): array
    {
        SmartFeatureStat::bump('campaign_copy', 'impressions');
        $ai = $this->gemini->generateJson("3 نسخ إعلان قصيرة {$channel} لـ {$product->name}. JSON:{\"variants\":[\"\"]}", 0.7);
        if ($ai && is_array($ai['variants'] ?? null)) {
            return ['variants' => $ai['variants'], 'source' => 'gemini'];
        }

        return [
            'variants' => [
                "{$product->name} — روتين بسيط يفرق مع الوقت.",
                'ابدأ بجرعة خفيفة من سند — جودة وأصل واضح.',
            ],
            'source' => 'heuristic',
        ];
    }

    /** @return array<string, mixed> */
    public function blogTopics(int $limit = 5): array
    {
        SmartFeatureStat::bump('blog_topics', 'impressions');
        $names = Product::active()->limit(10)->pluck('name')->implode('، ');
        $ai = $this->gemini->generateJson("{$limit} عناوين مقالات SEO عن: {$names}. JSON:{\"topics\":[\"\"]}");
        if ($ai && is_array($ai['topics'] ?? null)) {
            return ['topics' => array_slice($ai['topics'], 0, $limit), 'source' => 'gemini'];
        }

        return [
            'topics' => [
                'إزاي تبدأ روتين جينسنج من غير تعب',
                'فرق الشاي والبودر في الاستخدام اليومي',
            ],
            'source' => 'heuristic',
        ];
    }

    /** @return array<string, mixed> */
    public function comparePageDraft(array $productIds): array
    {
        SmartFeatureStat::bump('compare_page_builder', 'impressions');
        $products = Product::query()->whereIn('id', $productIds)->get();
        $ai = $this->gemini->generateJson('صفحة مقارنة بين: '.$products->pluck('name')->implode(' vs ').'. JSON:{\"title\":\"\",\"intro\":\"\",\"verdict\":\"\"}');
        if ($ai) {
            return ['page' => $ai, 'source' => 'gemini'];
        }

        return [
            'page' => [
                'title' => 'مقارنة '. $products->pluck('name')->implode(' و'),
                'intro' => 'اختار حسب هدفك والشكل اللي تقدر تلتزم بيه.',
                'verdict' => 'مفيش منتج «أحسن للكل» — فيه الأنسب ليك.',
            ],
            'source' => 'heuristic',
        ];
    }
}