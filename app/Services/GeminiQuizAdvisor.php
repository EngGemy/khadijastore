<?php

namespace App\Services;

use App\Models\HerbGuide;
use App\Models\Product;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class GeminiQuizAdvisor
{
    public function enabled(): bool
    {
        return filled(config('services.gemini.api_key'));
    }

    /**
     * @param  array<string, mixed>  $profile  normalized quiz profile
     * @param  Collection<int, Product>  $catalog
     * @param  Collection<int, Product>  $fallbackProducts
     * @return array{
     *   summary: string,
     *   reason: string,
     *   caution: string|null,
     *   product_slugs: list<string>,
     *   guide_slug: string|null,
     *   offer_hint: string|null,
     *   source: string
     * }
     */
    public function advise(array $profile, Collection $catalog, Collection $fallbackProducts): array
    {
        if ($this->enabled()) {
            try {
                return $this->fromGemini($profile, $catalog);
            } catch (Throwable $e) {
                Log::warning('Gemini quiz advisor failed, using fallback.', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return $this->fallback($profile, $fallbackProducts);
    }

    /**
     * @param  array<string, mixed>  $profile
     * @param  Collection<int, Product>  $catalog
     */
    protected function fromGemini(array $profile, Collection $catalog): array
    {
        $key = (string) config('services.gemini.api_key');
        $model = (string) config('services.gemini.model', 'gemini-flash-lite-latest');
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $catalogText = $catalog->map(function (Product $p) {
            $effects = collect([
                'طاقة' => $p->effect_energy,
                'حيوية' => $p->effect_vitality,
                'تركيز' => $p->effect_focus,
                'مناعة' => $p->effect_immunity,
                'قدرة' => $p->effect_libido,
                'هدوء' => $p->effect_calm,
            ])->filter(fn ($v) => $v !== null)->map(fn ($v, $k) => "{$k}:{$v}")->implode(', ');

            $best = collect($p->best_for ?: [])->implode('، ');
            $price = $p->defaultVariant?->price;

            return "- slug=`{$p->slug}` | {$p->name} | شكل: ".($p->form_type ?: '—')
                .' | منشأ: '.($p->origin_country ?: '—')
                .' | سعر تقريبي: '.($price !== null ? $price.'ج' : 'اسأل')
                .' | تأثير: '.($effects ?: '—')
                .' | أفضل لـ: '.($best ?: '—')
                .' | ملاحظة: '.($p->compare_blurb ?: ($p->subtitle ?: ''));
        })->implode("\n");

        $guides = HerbGuide::active()->get(['slug', 'title', 'topic', 'excerpt']);
        $guidesText = $guides->map(fn (HerbGuide $g) => "- {$g->slug} | {$g->title} ({$g->topic}) — {$g->excerpt}")->implode("\n");

        $answersText = collect($profile['answers'] ?? [])
            ->map(fn ($row) => '- '.Arr::get($row, 'question').': '.Arr::get($row, 'answer'))
            ->implode("\n");

        $gender = Arr::get($profile, 'gender', 'unknown');
        $goal = Arr::get($profile, 'goal', 'unknown');

        $prompt = <<<PROMPT
أنت عطّار ذكي في متجر «سند» المصري للأعشاب والجذور الطبيعية.
المهمة: من إجابات العميل اختار أنسب 2 أو 3 منتجات من الكتالوج فقط، واشرح ليه باختصار باللهجة المصرية الراقية.

قواعد صارمة:
- ممنوع تشخيص طبي أو وعود علاج/شفاء/ضمان.
- لو فيه أدوية ضغط/سكر/قلب/سيولة/فياجرا: حط caution واضح يراجع صيدلي/طبيب، وفضّل خيارات ألطف أو كميات أقل.
- لو الجنس ست: ركّز على الطاقة/المزاج/المناعة/الهدوء أو الماكا حسب الهدف، ومترشّحش منتجات «طاقة الرجالة» كهدف جنسي رجالي.
- لو الجنس راجل والهدف انتصاب/قدرة/تحمل: فضّل جينسنج، تونكات، عروض التجميع، حجر جهنم بحذر.
- لو هدوء/تأمل: شاي أزرق / ورد / ماتشا.
- اختار product_slugs من الكتالوج فقط (نفس الـ slug حرفياً).
- guide_slug اختياري من قائمة الأدلة أو null.

بيانات العميل:
- الجنس: {$gender}
- الهدف الرئيسي: {$goal}
الإجابات:
{$answersText}

كتالوج المنتجات المتاح:
{$catalogText}

أدلة متاحة:
{$guidesText}

رجّع JSON فقط بهذا الشكل:
{
  "summary": "جملة قصيرة جذابة للنتيجة",
  "reason": "فقرة قصيرة ليه الترشيح مناسب (من غير وعود طبية)",
  "caution": "تحذير لو لزم أو null",
  "product_slugs": ["slug1", "slug2"],
  "guide_slug": "slug-or-null",
  "offer_hint": "لو ينفع عرض تجميع اكتبه جملة قصيرة أو null"
}
PROMPT;

        $response = Http::timeout(45)
            ->acceptJson()
            ->asJson()
            ->post($endpoint.'?key='.urlencode($key), [
                'contents' => [[
                    'role' => 'user',
                    'parts' => [['text' => $prompt]],
                ]],
                'generationConfig' => [
                    'temperature' => 0.55,
                    'responseMimeType' => 'application/json',
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Gemini HTTP '.$response->status().': '.$response->body());
        }

        $text = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
        $decoded = json_decode($this->extractJson($text), true);
        if (! is_array($decoded)) {
            throw new RuntimeException('Gemini returned non-JSON content.');
        }

        $allowed = $catalog->pluck('slug')->all();
        $slugs = collect(Arr::get($decoded, 'product_slugs', []))
            ->map(fn ($s) => (string) $s)
            ->filter(fn ($s) => in_array($s, $allowed, true))
            ->unique()
            ->take(3)
            ->values()
            ->all();

        if ($slugs === []) {
            throw new RuntimeException('Gemini returned no valid product slugs.');
        }

        $guideSlug = Arr::get($decoded, 'guide_slug');
        if ($guideSlug && ! $guides->contains(fn (HerbGuide $g) => $g->slug === $guideSlug)) {
            $guideSlug = null;
        }

        return [
            'summary' => (string) (Arr::get($decoded, 'summary') ?: 'ترشيح مناسب حسب إجاباتك'),
            'reason' => (string) (Arr::get($decoded, 'reason') ?: ''),
            'caution' => Arr::get($decoded, 'caution') ? (string) Arr::get($decoded, 'caution') : null,
            'product_slugs' => $slugs,
            'guide_slug' => $guideSlug ? (string) $guideSlug : null,
            'offer_hint' => Arr::get($decoded, 'offer_hint') ? (string) Arr::get($decoded, 'offer_hint') : null,
            'source' => 'gemini',
        ];
    }

    /**
     * @param  array<string, mixed>  $profile
     * @param  Collection<int, Product>  $fallbackProducts
     */
    protected function fallback(array $profile, Collection $fallbackProducts): array
    {
        $gender = Arr::get($profile, 'gender');
        $goal = Arr::get($profile, 'goal');
        $meds = Arr::get($profile, 'medication');

        $summary = match ($goal) {
            'erection', 'libido', 'stamina' => 'ترشيح لقوة وحيوية الرجالة حسب إجاباتك',
            'energy' => 'ترشيح للطاقة اليومية',
            'focus' => 'ترشيح للتركيز والصفاء',
            'calm' => 'ترشيح للهدوء وروتين المساء',
            'women_vitality', 'immunity' => 'ترشيح لطاقة ومناعة ألطف',
            default => 'ترشيح مرتب حسب إجاباتك',
        };

        $reason = 'رتّبنا المنتجات حسب هدفك';
        if ($gender === 'male' && in_array($goal, ['erection', 'libido', 'stamina'], true)) {
            $reason = 'هدف رجالي واضح (قدرة/انتصاب/تحمل) — بدأنا بالجينسنج والتونكات أو التجميع.';
        } elseif ($gender === 'female') {
            $reason = 'اخترنا خيارات أنسب للطاقة والمزاج والمناعة من غير تركيز على منتجات الرجالة الجنسية.';
        } elseif ($goal === 'calm') {
            $reason = 'هدفك هدوء/تأمل — ركّزنا على المشروبات الخفيفة لروتين المساء.';
        }

        $caution = null;
        if (in_array($meds, ['pressure', 'diabetes', 'heart', 'blood_thinners', 'ed_pills'], true)) {
            $caution = 'بما إن فيه أدوية أو منشطات: راجع صيدلي/طبيب قبل الاستخدام، وابدأ بجرعة خفيفة.';
        }

        $guideSlug = match (true) {
            in_array($goal, ['erection', 'libido', 'stamina'], true) => 'power-stack',
            $goal === 'calm' => 'ginseng-vs-meditation-routine',
            default => 'how-to-use-ginseng',
        };

        $offerHint = in_array($goal, ['erection', 'libido', 'stamina'], true)
            ? 'لو هدفك أقوى: شوف عروض تجميع الجينسنج + التونكات'
            : null;

        return [
            'summary' => $summary,
            'reason' => $reason,
            'caution' => $caution,
            'product_slugs' => $fallbackProducts->pluck('slug')->take(3)->values()->all(),
            'guide_slug' => HerbGuide::where('slug', $guideSlug)->where('is_active', true)->exists() ? $guideSlug : null,
            'offer_hint' => $offerHint,
            'source' => 'rules',
        ];
    }

    protected function extractJson(string $text): string
    {
        $text = trim($text);
        if (str_starts_with($text, '{')) {
            return $text;
        }
        if (preg_match('/\{.*\}/s', $text, $m)) {
            return $m[0];
        }

        return $text;
    }
}
