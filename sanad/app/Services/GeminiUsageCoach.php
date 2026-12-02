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
                $fromOffer = Arr::get($item, 'from_offer');
                $gift = Arr::get($item, 'is_gift') ? ' [هدية]' : '';
                $line = ($i + 1).") {$name} — {$grams} جرام".$gift;
                if ($variant) {
                    $line .= " ({$variant})";
                }
                if ($fromOffer) {
                    $line .= " · من العرض: {$fromOffer}";
                }

                return $line;
            })
            ->implode("\n");

        $offersText = collect($intake['items'] ?? [])
            ->filter(fn ($item) => filled(Arr::get($item, 'from_offer')))
            ->groupBy(fn ($item) => (string) Arr::get($item, 'from_offer'))
            ->map(function ($group, $offer) {
                $note = (string) Arr::get($group->first(), 'offer_note', '');
                $parts = $group->map(function ($item) {
                    $gift = Arr::get($item, 'is_gift') ? ' (هدية)' : '';

                    return Arr::get($item, 'grams').'ج '.Arr::get($item, 'name').$gift;
                })->implode(' + ');

                return "- عرض «{$offer}»: {$parts}".($note !== '' ? "\n  ملاحظة العرض الأصلية: {$note}" : '');
            })
            ->implode("\n");

        $meds = CustomerIntakeQuestions::labels('medication', $intake['medications'] ?? null);
        $goals = is_array($intake['goals'] ?? null)
            ? CustomerIntakeQuestions::labels('goal', $intake['goals'])
            : CustomerIntakeQuestions::label('goal', $intake['goal'] ?? null);

        $prompt = <<<PROMPT
أنت عطّار خبير في الطب البديل والأعشاب الجنسية لدى محل «سند» في مصر.
مهمتك: من إجابات العميل والمنتجات اللي اشتراها، تطلع خطة قوية وجذّابة: جرعات + خلطات + أكتر من 5 طرق تحضير لكل منتج + فوايد جنسية ظاهرة + جدول زمني للإحساس المتوقع.

اكتب بالعربية المصرية الراقية، حماسية لكن محترمة، واضحة وعملية.
اللهجة التسويقية قوية حول: الصلابة، ثبات الانتصاب، القوة الجنسية، الرغبة، الثقة في العلاقة، التحمل.
ممنوع ألفاظ طبية قاطعة: علاج / يشفي / يقضي على المرض / ضمان 100%.
استخدم: دعم، تعزيز الإحساس، تنظيم، يوم استخدام / يوم راحة.
لو فيه أدوية (ضغط/سكر/قلب/سيولة/فياجرا): حط تحذير واضح إن لازم يراجع صيدلي/طبيب، وخفّف الجرعات.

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

مكونات الطلب بعد تفكيك العروض/البوكسات (مهم جدًا — دي اللي هتبني عليها الجرعات والخلطات):
{$this->text($itemsText)}

تفاصيل العروض المفكوكة:
{$this->text($offersText !== '' ? $offersText : 'مفيش عروض مركبة — أصناف مفردة')}

ارجع JSON فقط:
{
  "headline": "عنوان شخصي قوي وجذّاب",
  "goal_summary": "تحليل مختصر: ليه الخطة دي مناسبة لصلابته وقوته (٢–٣ جمل حماسية)",
  "sexual_benefits": [
    "فايدة جنسية قوية ومحددة (صلابة / انتصاب / رغبة / تحمّل / ثقة)"
  ],
  "expected_effects": [
    {"phase": "الأيام ١–٣", "effect": "إيه اللي ممكن يحس به"},
    {"phase": "بعد أسبوع", "effect": "التطور المتوقع"},
    {"phase": "بعد أسبوعين+", "effect": "الثبات والقوة مع الانتظام"}
  ],
  "warnings": ["تحذير لو فيه أدوية أو موانع"],
  "competitor_reply": "رد مهذب لو جرب عند منافس",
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
      "purpose": "هدف الخلطة للصلابة/الانتصاب",
      "ingredients": ["جينسنج ٢ج", "تونكات ١ج"],
      "how": "طريقة التحضير والاستخدام",
      "when": "ميعاد الاستخدام"
    }
  ],
  "preparation_by_product": [
    {
      "product": "اسم المنتج",
      "methods": [
        {"title": "اسم الطريقة", "body": "شرح عملي جذاب للتحضير"}
      ]
    }
  ],
  "usage_methods": [
    {"title": "طريقة عامة مختصرة", "body": "شرح"}
  ],
  "dose_grams": 2,
  "take_days": 5,
  "rest_days": 2,
  "timing": "مساءً",
  "tips": ["نصيحة عملية تدعم النتيجة"],
  "encouragement": "جملة ختامية قوية تشجّع على الانتظام"
}

قواعد إلزامية:
- لو في عرض/بوكس: اعتبر كل مكون سطر مستقل في product_doses وpreparation_by_product وblends. متتعاملش مع اسم البوكس كمنتج واحد.
- الهدايا (شاي/ورد…) اعملها جرعة خفيفة منفصلة وماتخلطهاش كأساس للخطة الجنسية إلا لو مناسبة.
- لكل مكون: preparation_by_product فيه 6 إلى 8 طرق تحضير مختلفة على الأقل. نوّع: ماء دافئ، عسل، لبن، منقوع، تمر، زنجبيل خفيف، قبل العلاقة بساعة، روتين مسائي…
- sexual_benefits: من 5 إلى 8 نقاط قوية وجذّابة عن الصلابة وثبات الانتصاب والقوة الجنسية والثقة (من غير وعود طبية قاطعة).
- expected_effects: 3 إلى 5 مراحل زمنية توضح الإحساس المتوقع مع الانتظام.
- product_doses تغطي كل المكونات المفكوكة، والجرعة تناسب كمية كل مكون.
- dose_grams للمكون الواحد غالبًا بين 0.5 و5 حسب العشب والهدف والعمر والأدوية.
- اعمل خلطة أو خلطةين من مكونات العرض الموجودة فقط (مثلاً جينسنج + تونكات + ماكا).
- لو مناعة + جنسي: صباح للمناعة/الطاقة ومساء للدعم الجنسي لو مناسب.
- لو تجربة منافس سيئة: competitor_reply يطمْن ويركّز على متابعة سند وتنظيم الجرعة.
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
        $preparation = collect($productDoses)->map(fn ($dose) => [
            'product' => $dose['name'],
            'methods' => $this->defaultPreparationMethods($dose['name'], (float) $dose['dose_grams'], (string) $dose['timing'], $intake['taste'] ?? 'any'),
        ])->values()->all();

        $flatMethods = collect($preparation)->flatMap(fn ($p) => $p['methods'])->take(8)->values()->all();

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
            'headline' => 'خطتك للصلابة والقوة من عطارة سند',
            'goal_summary' => 'رتّبنا لك جرعات وخلطات وطرق تحضير متعددة تدعم إحساس الصلابة والنشاط الجنسي، مع أيام راحة عشان الدورة تفضل قوية وثابتة.',
            'sexual_benefits' => [
                'دعم أوضح لإحساس الصلابة والثبات',
                'تعزيز الثقة قبل العلاقة ومعاها',
                'إيقاع منظم يساعد على نشاط أقوى مش عشوائي',
                'تحسين الإحساس بالانتصاب مع الانتظام',
                'رفع الطاقة الجنسية من غير استنزاف',
                'خلطات وطرق متعددة تناسب ذوقك وروتينك',
            ],
            'expected_effects' => [
                ['phase' => 'الأيام ١–٣', 'effect' => 'تدفئة ونشاط خفيف، والجسم بيبدأ يتعوّد على الإيقاع المسائي.'],
                ['phase' => 'بعد أسبوع', 'effect' => 'إحساس أوضح بالصلابة والرغبة مع ثبات الميعاد.'],
                ['phase' => 'بعد أسبوعين+', 'effect' => 'قوة وثقة أحسن في العلاقة لما التكملة منتظمة.'],
            ],
            'warnings' => $warnings,
            'competitor_reply' => $competitorReply,
            'product_doses' => $productDoses,
            'blends' => $blends,
            'preparation_by_product' => $preparation,
            'usage_methods' => $flatMethods,
            'dose_grams' => $primary['dose_grams'],
            'take_days' => $primary['take_days'],
            'rest_days' => $primary['rest_days'],
            'timing' => $primary['timing'],
            'tips' => [
                'الانتظام أهم من تكبير الجرعة.',
                'اشرب مية كويس ونام بدري قدر الإمكان.',
                'لو حاسس إن الجرعة ثقيلة، قلّلها وكلّمنا نعدّل الجدول.',
            ],
            'encouragement' => 'كمّل الجدول بثبات — الصلابة والقوة بتيجي مع الروتين الصح، وإحنا معاك على واتساب سند.',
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

        $preparation = collect(Arr::get($raw, 'preparation_by_product', []))
            ->map(function ($row) use ($intake) {
                $product = trim((string) Arr::get($row, 'product', 'منتج'));
                $methods = collect(Arr::get($row, 'methods', []))
                    ->map(fn ($m) => [
                        'title' => trim((string) Arr::get($m, 'title', 'طريقة')),
                        'body' => trim((string) Arr::get($m, 'body', '')),
                    ])
                    ->filter(fn ($m) => $m['title'] !== '' || $m['body'] !== '')
                    ->values()
                    ->all();

                if (count($methods) < 6) {
                    $methods = $this->defaultPreparationMethods(
                        $product,
                        2.0,
                        'مساءً',
                        $intake['taste'] ?? 'any',
                    );
                }

                return [
                    'product' => $product,
                    'methods' => array_slice($methods, 0, 8),
                ];
            })
            ->filter(fn ($row) => $row['product'] !== '')
            ->values()
            ->all();

        if ($preparation === [] && $productDoses !== []) {
            $preparation = collect($productDoses)->map(fn ($dose) => [
                'product' => $dose['name'],
                'methods' => $this->defaultPreparationMethods(
                    $dose['name'],
                    (float) $dose['dose_grams'],
                    (string) $dose['timing'],
                    $intake['taste'] ?? 'any',
                ),
            ])->all();
        }

        $methods = collect(Arr::get($raw, 'usage_methods', []))
            ->map(fn ($m) => [
                'title' => trim((string) Arr::get($m, 'title', 'طريقة')),
                'body' => trim((string) Arr::get($m, 'body', '')),
            ])
            ->filter(fn ($m) => $m['title'] !== '' || $m['body'] !== '')
            ->values()
            ->all();

        if ($methods === [] && $preparation !== []) {
            $methods = collect($preparation)->flatMap(fn ($p) => $p['methods'])->take(8)->values()->all();
        }

        $sexualBenefits = collect(Arr::get($raw, 'sexual_benefits', []))
            ->map(fn ($t) => trim((string) $t))
            ->filter()
            ->values()
            ->all();
        if (count($sexualBenefits) < 4) {
            $sexualBenefits = [
                'دعم أوضح لإحساس الصلابة والثبات',
                'تعزيز الثقة قبل وأثناء العلاقة',
                'تحسين الإحساس بثبات الانتصاب مع الانتظام',
                'رفع النشاط والقوة الجنسية بشكل منظم',
                'تحمل أحسن من غير استنزاف',
            ];
        }

        $expectedEffects = collect(Arr::get($raw, 'expected_effects', []))
            ->map(fn ($e) => [
                'phase' => trim((string) Arr::get($e, 'phase', '')),
                'effect' => trim((string) Arr::get($e, 'effect', '')),
            ])
            ->filter(fn ($e) => $e['phase'] !== '' || $e['effect'] !== '')
            ->values()
            ->all();
        if ($expectedEffects === []) {
            $expectedEffects = [
                ['phase' => 'الأيام ١–٣', 'effect' => 'تدفئة ونشاط خفيف مع بداية التعوّد على الروتين.'],
                ['phase' => 'بعد أسبوع', 'effect' => 'إحساس أوضح بالصلابة والرغبة.'],
                ['phase' => 'بعد أسبوعين+', 'effect' => 'ثبات وقوة أحسن مع استمرار الجدول.'],
            ];
        }

        $primary = $productDoses[0] ?? null;

        return [
            'source' => $source,
            'headline' => trim((string) Arr::get($raw, 'headline', 'خطتك من عطارة سند')),
            'goal_summary' => trim((string) Arr::get($raw, 'goal_summary', 'خطة جرعات وخلطات حسب طلبك.')),
            'sexual_benefits' => $sexualBenefits,
            'expected_effects' => $expectedEffects,
            'warnings' => collect(Arr::get($raw, 'warnings', []))->map(fn ($w) => trim((string) $w))->filter()->values()->all(),
            'competitor_reply' => trim((string) Arr::get($raw, 'competitor_reply', '')),
            'product_doses' => $productDoses,
            'blends' => $blends,
            'preparation_by_product' => $preparation,
            'usage_methods' => $methods,
            'dose_grams' => max(0.25, (float) Arr::get($raw, 'dose_grams', $primary['dose_grams'] ?? 2)),
            'take_days' => max(1, min(14, (int) Arr::get($raw, 'take_days', $primary['take_days'] ?? 5))),
            'rest_days' => max(0, min(7, (int) Arr::get($raw, 'rest_days', $primary['rest_days'] ?? 2))),
            'timing' => trim((string) Arr::get($raw, 'timing', $primary['timing'] ?? 'مساءً')) ?: 'مساءً',
            'tips' => collect(Arr::get($raw, 'tips', []))->map(fn ($t) => trim((string) $t))->filter()->values()->all(),
            'encouragement' => trim((string) Arr::get($raw, 'encouragement', 'بالتوفيق مع سند.')),
        ];
    }

    /** @return list<array{title: string, body: string}> */
    protected function defaultPreparationMethods(string $product, float $dose, string $timing, ?string $taste): array
    {
        $doseLabel = rtrim(rtrim(number_format($dose, 2, '.', ''), '0'), '.');
        $preferHoney = in_array($taste, ['honey', 'no_bitter'], true);
        $preferMilk = $taste === 'milk';

        return [
            [
                'title' => 'ماء دافئ مسائي',
                'body' => "حرّك {$doseLabel} جرام من {$product} في كوباية ماء دافئ {$timing}. هدوء بعد الجرعة بيدعم الإحساس بالصلابة.",
            ],
            [
                'title' => 'مع عسل نحل',
                'body' => ($preferHoney ? 'الأنسب لذوقك: ' : '')."امزج {$doseLabel} جرام مع معلقة عسل. العسل بيكسر المرارة وبيخلي الروتين ثابت.",
            ],
            [
                'title' => 'لبن دافئ',
                'body' => ($preferMilk ? 'حسب تفضيلك: ' : '')."قلّب الجرعة في لبن دافئ خفيف {$timing} — مناسب لليلة هادية قبل النوم.",
            ],
            [
                'title' => 'منقوع فاتر',
                'body' => "انقع {$doseLabel} جرام في ماء فاتر ٥–٧ دقايق، صفّي واشرب. طريقة ألطف للمعدة.",
            ],
            [
                'title' => 'مع قطعة تمر',
                'body' => 'خد الجرعة وبعدها تمرة أو اتنين. سكريات طبيعية بسيطة مع دعم النشاط الجنسي.',
            ],
            [
                'title' => 'قبل العلاقة بساعة',
                'body' => "لو ميعاد العلاقة معروف: حضّر {$doseLabel} جرام في ماء دافئ قبلها بحوالي ساعة، وارتاح شوية.",
            ],
            [
                'title' => 'روتين ثابت كل يوم',
                'body' => 'اربط الجرعة بعادة يومية (بعد العشا الخفيف مثلًا). الثبات هنا أهم من تغيير الطريقة كل شوية.',
            ],
            [
                'title' => 'مع زنجبيل خفيف',
                'body' => 'لو بتحب الدفا: نقطة زنجبيل مبشور خفيف مع الماء الدافئ والجرعة — تدفئة ونشاط من غير مبالغة.',
            ],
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
