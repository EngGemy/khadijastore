<?php

namespace App\Services\Smart;

use App\Models\FeatureEvent;
use App\Models\Product;
use App\Models\SmartFeatureStat;
use App\Support\GeminiClient;
use App\Support\ProductUsage;

class InstantQaService
{
    public const FEATURE = 'instant_qa';

    public function __construct(protected GeminiClient $gemini) {}

    /**
     * @return array{answer:string,source:string}
     */
    public function ask(Product $product, string $question): array
    {
        SmartFeatureStat::bump(self::FEATURE, 'impressions');
        FeatureEvent::track('smart_instant_qa', ['product_id' => $product->id]);

        $usage = ProductUsage::forSlug($product->slug);
        $prompt = <<<PROMPT
منتج: {$product->name}
وصف: {$product->subtitle}
شكل: {$product->form_type}
جرعة افتراضية: {$product->dose_grams} جرام، أيام استخدام: {$product->take_days}
طريقة: {$usage['how_to_use']}

سؤال العميل (عامية مصرية): {$question}

أجب بجملتين كحد أقصى، من غير ادعاء علاجي. JSON: {"answer":"..."}
PROMPT;

        $ai = $this->gemini->generateJson($prompt);
        if ($ai && filled($ai['answer'] ?? null)) {
            SmartFeatureStat::bump(self::FEATURE, 'completions');

            return ['answer' => (string) $ai['answer'], 'source' => 'gemini'];
        }

        SmartFeatureStat::bump(self::FEATURE, 'completions');

        return [
            'answer' => $this->fallback($product, $question, $usage['how_to_use']),
            'source' => 'heuristic',
        ];
    }

    /**
     * @param  array<string, mixed>  $usageHow
     */
    protected function fallback(Product $product, string $question, string $how): string
    {
        $q = mb_strtolower($question);
        if (str_contains($q, 'جرع') || str_contains($q, 'كم')) {
            $d = $product->dose_grams;
            if ($d) {
                return "البداية الآمنة غالبًا حوالي {$d} جرام يوميًا حسب نوع الخامة — ابدأ أقل لو أول مرة، وراجع صيدلي لو عندك أدوية.";
            }

            return 'ابدأ بجرعة صغيرة يوميًا (ربع معلقة بودر أو شريحة رفيعة جذر) أسبوعين قبل ما تزود.';
        }
        if (str_contains($q, 'وقت') || str_contains($q, 'امتى')) {
            return $product->dose_timing
                ? "الوقت المقترح: {$product->dose_timing} — والأهم الالتزام بنفس الوقت يوميًا."
                : 'الصبح على الريق أو بعد الغدا مناسب للمنشطات؛ المساء للهدوء.';
        }

        return mb_substr($how, 0, 220).' لو محتاج تفصيل أكتر، ابعت لنا واتساب.';
    }
}