<?php

namespace App\Services;

use App\Support\CustomerIntakeQuestions;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class GeminiUsageCoach
{
    public function enabled(): bool
    {
        return filled(config('services.gemini.api_key'));
    }

    /**
     * @param  array<string, mixed>  $intake
     * @return array<string, mixed>
     */
    public function compose(array $intake): array
    {
        if ($this->enabled()) {
            try {
                return $this->fromGemini($intake);
            } catch (Throwable $e) {
                Log::warning('Gemini usage coach failed, using fallback.', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return $this->fallback($intake);
    }

    /**
     * @param  array<string, mixed>  $intake
     * @return array<string, mixed>
     */
    protected function fromGemini(array $intake): array
    {
        $key = (string) config('services.gemini.api_key');
        $model = (string) config('services.gemini.model', 'gemini-flash-lite-latest');
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $itemsText = collect($intake['items'] ?? [])
            ->map(function ($item, $i) {
                $name = Arr::get($item, 'name', 'منتج');
                $grams = Arr::get($item, 'grams', '?');
                $variant = Arr::get($item, 'variant', '');

                return ($i + 1).") {$name} — {$grams} جرام".($variant ? " ({$variant})" : '');
            })
            ->implode("\n");

        $meds = CustomerIntakeQuestions::labels('medication', $intake['medications'] ?? null);
        $goals = is_array($intake['goals'] ?? null)
            ? CustomerIntakeQuestions::labels('goal', $intake['goals'])
            : CustomerIntakeQuestions::label('goal', $intake['goal'] ?? null);

        $prompt = <<<PROMPT
أنت عطّار خبير في الطب البديل والأعشاب الجنسية لدى محل «سند» في مصر.
مهمتك: من إجابات العميل والمنتجات اللي اشتراها، تطلع خطة سريعة: جرعات دقيقة + خلطات فعّالة + جدول استخدام/راحة.

اكتب بالعربية المصرية الراقية، واضحة وعملية.
ممنوع: وعود طبية قاطعة، كلمة علاج/يشفي/يقضي على المرض، لفظ «أخذ» و«وقف».
استخدم: يوم استخدام / يوم راحة، دعم، تنظيم، حيوية، نشاط، ثقة.
لو فيه أدوية (ضغط/سكر/قلب/سيولة/فياجرا): حط تحذير واضح إن لازم يراجع صيدلي/طبيب، وخفّف الجرعات وما تقترحش خلطات قوية زيادة.

بيانات العميل:
- الاسم: {$this->text($intake['customer_name'] ?? null)}
- الأهداف: {$goals}
- الانتصاب: {$this->qlabel('erection', $intake['erection'] ?? null)}
- النشاط الجنسي: {$this->qlabel('activity', $intake['activity'] ?? null)}
- العمر: {$this->qlabel('age_range', $intake['age_range'] ?? null)}
- أدوية/حالات: {$meds}
- تفاصيل أدوية: {$this->text($intake['medication_notes'] ?? null)}
- النوم: {$this->qlabel('sleep', $intake['sleep'] ?? null)}
- التدخين: {$this->qlabel('smoking', $intake['smoking'] ?? null)}
- تجربة مع أماكن تانية: {$this->qlabel('competitor', $intake['competitor'] ?? null)}
- تفاصيل المنافس/التجربة: {$this->text($intake['competitor_notes'] ?? null)}
- تفضيل الطعم: {$this->qlabel('taste', $intake['taste'] ?? null)}
- ملاحظات إضافية: {$this->text($intake['notes'] ?? null)}
- تاريخ البداية: {$this->text($intake['start'] ?? null)}

منتجات الطلب وكمياتها:
{$this->text($itemsText)}

ارجع JSON فقط:
{
  "headline": "عنوان شخصي قصير باسم روح المحل",
  "goal_summary": "تحليل مختصر: ليه الخطة دي مناسبة له (٢–٣ جمل)",
  "warnings": ["تحذير لو فيه أدوية أو موانع"],
  "competitor_reply": "رد مهذب لو جرب عند منافس — نفرّق بجودة المتابعة وتنظيم الجرعة من غير هجوم",
  "product_doses": [
    {
      "name": "اسم المنتج كما في الطلب",
      "grams_total": 50,
      "dose_grams": 2,
      "timing": "مساءً",
      "take_days": 5,
      "rest_days": 2,
      "note": "ملاحظة قصيرة للجرعة"
    }
  ],
  "blends": [
    {
      "title": "اسم الخلطة",
      "purpose": "هدف الخلطة باختصار",
      "ingredients": ["جينسنج ٢ج", "تونكات ١ج"],
      "how": "طريقة التحضير والاستخدام",
      "when": "ميعاد الاستخدام"
    }
  ],
  "usage_methods": [
    {"title": "طريقة", "body": "شرح"}
  ],
  "dose_grams": 2,
  "take_days": 5,
  "rest_days": 2,
  "timing": "مساءً",
  "tips": ["نصيحة عملية"],
  "encouragement": "جملة ختامية مشجّعة"
}

قواعد الجرعات والخلطات:
- product_doses لازم تغطي كل منتجات الطلب الظاهرة فوق، والجرعة تناسب الكمية الكلية (متخلصش الكمية في يومين ولا تتمط أكثر من اللازم).
- dose_grams للمنتج الواحد غالبًا بين 0.5 و5 حسب نوع العشب والهدف والعمر والأدوية.
- لو أكتر من منتج: اعمل خلطة واحدة أو خلطةين عمليتين من المنتجات الموجودة فقط (متخترعش منتج مش في الطلب).
- dose_grams / take_days / rest_days / timing في الجذر = إيقاع الجدول الرئيسي (غالبًا للمنتج الأساسي أو الخلطة الأساسية).
- لو الأهداف فيها مناعة + جنسي: وزّع الصباح للمناعة/الطاقة والمساء للدعم الجنسي لو مناسب.
- خلطات فعّالة وبسيطة: عسل، ماء دافئ، لبن، منقوع — حسب تفضيل الطعم.
- لو تجربة منافس سيئة: competitor_reply يطمْن ويركّز على المتابعة والجرعة المنظمة عند سند.
PROMPT;

        $response = Http::timeout(60)
            ->acceptJson()
            ->asJson()
            ->post($endpoint.'?key='.urlencode($key), [
                'contents' => [[
                    'role' => 'user',
                    'parts' => [['text' => $prompt]],
                ]],
                'generationConfig' => [
                    'temperature' => 0.8,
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

        return $this->normalize($decoded, $intake, 'gemini');
    }

    /**
     * @param  array<string, mixed>  $intake
     * @return array<string, mixed>
     */
    protected function fallback(array $intake): array
    {
        $items = collect($intake['items'] ?? []);
        $goal = is_array($intake['goals'] ?? null)
            ? (($intake['goals'][0] ?? null) ?: 'sexual_power')
            : ($intake['goal'] ?? 'sexual_power');

        $productDoses = $items->map(function ($item) use ($goal) {
            $grams = (float) Arr::get($item, 'grams', 50);
            $dose = $this->defaultDoseForName((string) Arr::get($item, 'name', ''), $goal);
            $take = 5;
            $rest = 2;

            return [
                'name' => (string) Arr::get($item, 'name', 'منتج'),
                'grams_total' => $grams,
                'dose_grams' => $dose,
                'timing' => str_contains(mb_strtolower((string) Arr::get($item, 'name', '')), 'شاي')
                    || str_contains((string) Arr::get($item, 'name', ''), 'ماتشا')
                    || str_contains((string) Arr::get($item, 'name', ''), 'ورد')
                        ? 'صباحًا'
                        : 'مساءً',
                'take_days' => $take,
                'rest_days' => $rest,
                'note' => 'جرعة منظمة حسب الكمية والهدف.',
            ];
        })->values()->all();

        $primary = $productDoses[0] ?? [
            'dose_grams' => 2,
            'take_days' => 5,
            'rest_days' => 2,
            'timing' => 'مساءً',
            'name' => 'المنتج',
            'grams_total' => 50,
        ];

        $blends = $this->fallbackBlends($productDoses, $goal, $intake['taste'] ?? 'any');
        $methods = [[
            'title' => 'الروتين الأساسي',
            'body' => 'ثبّت ميعاد الجرعة يوميًا، وامزج مع ماء دافئ أو عسل حسب تفضيلك.',
        ]];

        if (($intake['taste'] ?? null) === 'honey' || ($intake['taste'] ?? null) === 'no_bitter') {
            $methods[] = [
                'title' => 'مع عسل لكسر المرارة',
                'body' => 'امزج الجرعة مع معلقة عسل طبيعي واشربها بهدوء.',
            ];
        }

        $warnings = [];
        $meds = $intake['medications'] ?? [];
        if (is_array($meds) && array_intersect($meds, ['pressure', 'diabetes', 'heart', 'blood_thinners', 'ed_pills', 'hormones'])) {
            $warnings[] = 'بما إن في أدوية أو حالات صحية مذكورة، راجع صيدلي/طبيب قبل الالتزام بالجرعات، وابدأ بالحد الأدنى.';
        }

        $competitorReply = match ($intake['competitor'] ?? null) {
            'tried_bad' => 'التجربة السابقة ممكن تكون كانت من غير تنظيم جرعات. هنا هنمشي بجدول واضح ومتابعة، والفرق بيظهر في الانتظام مش في العجلة.',
            'using_now' => 'لو لسه بتكمل من مكان تاني، الأفضل ما تلخبطش الروتين. نقدر نرتب جدول سند بحيث يبقى واضح وبسيط جنب أو بعد ما تخلّص اللي معاك.',
            'tried_ok' => 'حلو إنك جرّبت قبل كده. هنركّز على ضبط الجرعة والخلطة عشان الإحساس يبقى أثبت.',
            default => '',
        };

        return $this->normalize([
            'headline' => 'خطتك من عطارة سند',
            'goal_summary' => 'رتّبنا لك جرعات وخلطات من الأصناف اللي معاك بما يناسب هدفك، مع أيام راحة عشان الدورة تفضل مريحة.',
            'warnings' => $warnings,
            'competitor_reply' => $competitorReply,
            'product_doses' => $productDoses,
            'blends' => $blends,
            'usage_methods' => $methods,
            'dose_grams' => $primary['dose_grams'],
            'take_days' => $primary['take_days'],
            'rest_days' => $primary['rest_days'],
            'timing' => $primary['timing'],
            'tips' => [
                'الانتظام أهم من تكبير الجرعة.',
                'اشرب مية كويس ونام بدري قدر الإمكان.',
                'لو حاسس إن الجرعة ثقيلة، قلّلها وكلّمنا نعدّل الجدول.',
            ],
            'encouragement' => 'إحنا معاك — أي استفسار عن الخلطة أو الجرعة، واتساب سند مفتوح.',
        ], $intake, 'fallback');
    }

    /**
     * @param  array<string, mixed>  $raw
     * @param  array<string, mixed>  $intake
     * @return array<string, mixed>
     */
    protected function normalize(array $raw, array $intake, string $source): array
    {
        $items = collect($intake['items'] ?? []);
        $productDoses = collect(Arr::get($raw, 'product_doses', []))
            ->map(function ($row) {
                return [
                    'name' => trim((string) Arr::get($row, 'name', 'منتج')),
                    'grams_total' => max(0.1, (float) Arr::get($row, 'grams_total', 0)),
                    'dose_grams' => max(0.25, min(10, (float) Arr::get($row, 'dose_grams', 2))),
                    'timing' => trim((string) Arr::get($row, 'timing', 'مساءً')) ?: 'مساءً',
                    'take_days' => max(1, min(14, (int) Arr::get($row, 'take_days', 5))),
                    'rest_days' => max(0, min(7, (int) Arr::get($row, 'rest_days', 2))),
                    'note' => trim((string) Arr::get($row, 'note', '')),
                ];
            })
            ->filter(fn ($r) => $r['name'] !== '')
            ->values()
            ->all();

        if ($productDoses === [] && $items->isNotEmpty()) {
            $productDoses = $items->map(fn ($item) => [
                'name' => (string) Arr::get($item, 'name', 'منتج'),
                'grams_total' => (float) Arr::get($item, 'grams', 50),
                'dose_grams' => 2.0,
                'timing' => 'مساءً',
                'take_days' => 5,
                'rest_days' => 2,
                'note' => '',
            ])->all();
        }

        $blends = collect(Arr::get($raw, 'blends', []))
            ->map(fn ($b) => [
                'title' => trim((string) Arr::get($b, 'title', 'خلطة')),
                'purpose' => trim((string) Arr::get($b, 'purpose', '')),
                'ingredients' => array_values(array_filter(array_map('strval', Arr::get($b, 'ingredients', []) ?: []))),
                'how' => trim((string) Arr::get($b, 'how', '')),
                'when' => trim((string) Arr::get($b, 'when', '')),
            ])
            ->filter(fn ($b) => $b['title'] !== '')
            ->values()
            ->all();

        $methods = collect(Arr::get($raw, 'usage_methods', []))
            ->map(fn ($m) => [
                'title' => trim((string) Arr::get($m, 'title', 'طريقة')),
                'body' => trim((string) Arr::get($m, 'body', '')),
            ])
            ->filter(fn ($m) => $m['title'] !== '' || $m['body'] !== '')
            ->values()
            ->all();

        $primary = $productDoses[0] ?? null;

        return [
            'source' => $source,
            'headline' => trim((string) Arr::get($raw, 'headline', 'خطتك من عطارة سند')),
            'goal_summary' => trim((string) Arr::get($raw, 'goal_summary', 'خطة جرعات وخلطات حسب طلبك.')),
            'warnings' => collect(Arr::get($raw, 'warnings', []))->map(fn ($w) => trim((string) $w))->filter()->values()->all(),
            'competitor_reply' => trim((string) Arr::get($raw, 'competitor_reply', '')),
            'product_doses' => $productDoses,
            'blends' => $blends,
            'usage_methods' => $methods,
            'dose_grams' => max(0.25, (float) Arr::get($raw, 'dose_grams', $primary['dose_grams'] ?? 2)),
            'take_days' => max(1, min(14, (int) Arr::get($raw, 'take_days', $primary['take_days'] ?? 5))),
            'rest_days' => max(0, min(7, (int) Arr::get($raw, 'rest_days', $primary['rest_days'] ?? 2))),
            'timing' => trim((string) Arr::get($raw, 'timing', $primary['timing'] ?? 'مساءً')) ?: 'مساءً',
            'tips' => collect(Arr::get($raw, 'tips', []))->map(fn ($t) => trim((string) $t))->filter()->values()->all(),
            'encouragement' => trim((string) Arr::get($raw, 'encouragement', 'بالتوفيق مع سند.')),
        ];
    }

    /** @param  list<array<string, mixed>>  $doses */
    protected function fallbackBlends(array $doses, string $goal, ?string $taste): array
    {
        if (count($doses) < 2) {
            $one = $doses[0] ?? null;
            if (! $one) {
                return [];
            }
            $mix = ($taste === 'honey' || $taste === 'no_bitter') ? 'مع معلقة عسل' : 'في ماء دافئ';

            return [[
                'title' => 'جرعة '.$one['name'].' الأساسية',
                'purpose' => 'تنظيم يومي بسيط',
                'ingredients' => [($one['dose_grams']).'ج '.$one['name']],
                'how' => "حرّك الجرعة {$mix} واشربها بهدوء.",
                'when' => $one['timing'],
            ]];
        }

        $a = $doses[0];
        $b = $doses[1];
        $mix = ($taste === 'milk') ? 'لبن دافئ' : (($taste === 'honey' || $taste === 'no_bitter') ? 'ماء دافئ + عسل' : 'ماء دافئ');

        return [[
            'title' => 'خلطة القوة من طلبك',
            'purpose' => match ($goal) {
                'immunity' => 'دعم المناعة والحيوية',
                'erection_support', 'hardness', 'sexual_power' => 'دعم النشاط والصلابة',
                default => 'دعم الطاقة والتوازن',
            },
            'ingredients' => [
                $a['dose_grams'].'ج '.$a['name'],
                max(0.5, round($b['dose_grams'] * 0.75, 2)).'ج '.$b['name'],
            ],
            'how' => "امزج المكونات في {$mix} وقلّب كويس. متزودش عن الجرعة المكتوبة.",
            'when' => $a['timing'] ?: 'مساءً',
        ]];
    }

    protected function defaultDoseForName(string $name, string $goal): float
    {
        $n = mb_strtolower($name);
        if (str_contains($n, 'جينسنج') || str_contains($name, 'جينسنج')) {
            return in_array($goal, ['erection_support', 'hardness', 'sexual_power'], true) ? 2.0 : 1.5;
        }
        if (str_contains($name, 'تونكات')) {
            return 1.0;
        }
        if (str_contains($name, 'ماكا')) {
            return 2.0;
        }
        if (str_contains($name, 'عنزة')) {
            return 1.5;
        }
        if (str_contains($name, 'حجر') || str_contains($name, 'شيلاجيت')) {
            return 0.5;
        }
        if (str_contains($name, 'شاي') || str_contains($name, 'ماتشا') || str_contains($name, 'ورد')) {
            return 1.0;
        }

        return 1.5;
    }

    protected function qlabel(string $group, ?string $value): string
    {
        return CustomerIntakeQuestions::label($group, $value);
    }

    protected function extractJson(string $text): string
    {
        $text = trim($text);
        if (str_starts_with($text, '```')) {
            $text = preg_replace('/^```(?:json)?\s*/i', '', $text) ?? $text;
            $text = preg_replace('/\s*```$/', '', $text) ?? $text;
        }

        return trim($text);
    }

    protected function text(mixed $value): string
    {
        $v = trim((string) $value);

        return $v !== '' ? $v : 'غير متوفر';
    }
}
