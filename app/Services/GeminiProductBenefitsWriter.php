<?php

namespace App\Services;

use App\Models\Product;
use App\Support\ProductBenefits;
use App\Support\ProductUsage;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class GeminiProductBenefitsWriter
{
    public function enabled(): bool
    {
        return filled(config('services.gemini.api_key'));
    }

    /**
     * Generate + persist description + benefits + usage for one product.
     *
     * @return array{description: string, benefits: list<string>, how_to_use: string, usage_methods: list<array{title: string, body: string}>, source: string}
     */
    public function writeFor(Product $product, bool $persist = true): array
    {
        $payload = $this->compose($product);

        if ($persist) {
            $product->update([
                'description' => $payload['description'],
                'benefits' => $payload['benefits'],
                'how_to_use' => $payload['how_to_use'],
                'usage_methods' => $payload['usage_methods'],
                'meta_description' => Str::limit(strip_tags($payload['description']), 155, ''),
            ]);
        }

        return $payload;
    }

    /**
     * @return array{description: string, benefits: list<string>, how_to_use: string, usage_methods: list<array{title: string, body: string}>, source: string}
     */
    public function compose(Product $product): array
    {
        if ($this->enabled()) {
            try {
                $data = $this->fromGemini($product);

                return [
                    'description' => $data['description'],
                    'benefits' => $data['benefits'],
                    'how_to_use' => $data['how_to_use'],
                    'usage_methods' => $data['usage_methods'],
                    'source' => 'gemini',
                ];
            } catch (Throwable $e) {
                Log::warning('Gemini product benefits failed, using researched fallback.', [
                    'slug' => $product->slug,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return $this->fallback($product);
    }

    /**
     * @return array{description: string, benefits: list<string>, how_to_use: string, usage_methods: list<array{title: string, body: string}>}
     */
    protected function fromGemini(Product $product): array
    {
        $key = (string) config('services.gemini.api_key');
        $model = (string) config('services.gemini.model', 'gemini-flash-lite-latest');
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
        $store = setting('store_name') ?: 'سند';
        $brief = $this->productBrief($product);
        $research = $this->researchHints($product->slug);
        $usageHint = json_encode(ProductUsage::forSlug($product->slug), JSON_UNESCAPED_UNICODE);

        $prompt = <<<PROMPT
أنت كاتب محتوى وخبير أعشاب رجالية لدى متجر «{$store}» في مصر.
المهمة: اكتب وصف تسويقي قوي + فوايد مفصّلة + طرق استخدام عملية، مع تركيز أساسي على الصحة الجنسية للراجل والطاقة والحيوية.

قواعد اللغة:
- عربية مصرية راقية، واضحة، جذّابة، بدون إسفاف.
- لهجة بيع قوية حول: الصلابة، ثبات الانتصاب، الرغبة، القدرة، التحمل، الثقة في العلاقة، الرجولة، الطاقة اليومية.
- ممنوع: علاج / يشفي / يقضي على / ضمان 100% / تشخيص مرض / بديل للدواء.
- استخدم: يدعم، يعزّز الإحساس، يساعد مع الاستمرار، روتين، استخدام تقليدي، دراسات أولية/محدودة بدون اختراع أرقام وهمية.

بحث/سياق علمي وتقليدي (استخدمه بذكاء، متخترعش دراسات وهمية ولا نسب مئوية مختلقة):
{$research}

مرجع طرق استخدام محلي (طوّره واجعله أقوى وأوضح، متتنسخهش حرفي لو تقدر تحسّنه):
{$usageHint}

بيانات المنتج الحالية:
{$brief}

المطلوب JSON فقط:
{
  "description": "فقرة 3-5 جمل باللهجة المصرية: الأصل، الشكل، ليه الرجالة بتطلبه (جنسي/حيوية/طاقة)، ونبرة ثقة بدون وعود طبية قاطعة",
  "sexual_benefits": ["20 فايدة فريدة على الأقل — قصيرة وقوية، فيها كلمات: رجالي/رجالة/قدرة/رغبة/انتصاب/علاقة/حيوية جنسية/تحمل حميمي/ثقة كراجل/صلابة"],
  "energy_benefits": ["8 فوايد طاقة/تحمل/نشاط على الأقل"],
  "immunity_benefits": ["6 فوايد مناعة/عافية على الأقل"],
  "quality_benefits": ["4-6 فوايد جودة/خامة/استخدام"],
  "how_to_use": "ملخص استخدام في جملتين واضحتين",
  "usage_methods": [
    {"title": "اسم الطريقة", "body": "شرح عملي 1-3 جمل بالجرعة التقريبية والوقت"},
    {"title": "...", "body": "..."}
  ]
}

قيود:
- sexual_benefits: 20 عنصر فريد مخصّص لهذا المنتج.
- usage_methods: 3 إلى 5 طرق عملية مختلفة.
- كل فايدة جملة واحدة قصيرة (أقل من 95 حرف).
- اربط الفايدة بشكل المنتج (جذور/بودر/شاي/راتنج) لما ينفع.
PROMPT;

        $response = Http::timeout(120)
            ->acceptJson()
            ->asJson()
            ->post($endpoint.'?key='.urlencode($key), [
                'contents' => [[
                    'role' => 'user',
                    'parts' => [['text' => $prompt]],
                ]],
                'generationConfig' => [
                    'temperature' => 0.85,
                    'responseMimeType' => 'application/json',
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Gemini HTTP '.$response->status().': '.$response->body());
        }

        $text = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
        $decoded = json_decode($this->extractJson($text), true);
        if (! is_array($decoded)) {
            throw new RuntimeException('Gemini returned invalid benefits JSON.');
        }

        $sexual = $this->normalizeList(Arr::get($decoded, 'sexual_benefits'), 20);
        if (count($sexual) < 20) {
            throw new RuntimeException('Gemini returned fewer than 20 sexual benefits.');
        }

        $sexual = array_map(fn ($line) => $this->ensureSexualKeyword($line), $sexual);

        $benefits = $this->mergeLists([
            $sexual,
            $this->normalizeList(Arr::get($decoded, 'energy_benefits'), 6),
            $this->normalizeList(Arr::get($decoded, 'immunity_benefits'), 6),
            $this->normalizeList(Arr::get($decoded, 'quality_benefits'), 3),
        ]);

        $description = trim((string) Arr::get($decoded, 'description', ''));
        if ($description === '') {
            $description = (string) $product->description;
        }

        $usageFallback = ProductUsage::forSlug($product->slug);
        $how = trim((string) Arr::get($decoded, 'how_to_use', ''));
        if ($how === '') {
            $how = $usageFallback['how_to_use'];
        }

        $methods = $this->normalizeUsageMethods(Arr::get($decoded, 'usage_methods'));
        if (count($methods) < 2) {
            $methods = $usageFallback['usage_methods'];
        }

        return [
            'description' => Str::limit($description, 1400, ''),
            'benefits' => $benefits,
            'how_to_use' => Str::limit($how, 500, ''),
            'usage_methods' => $methods,
        ];
    }

    /**
     * @return array{description: string, benefits: list<string>, how_to_use: string, usage_methods: list<array{title: string, body: string}>, source: string}
     */
    protected function fallback(Product $product): array
    {
        $map = ProductBenefits::bySlug();
        $benefits = $map[$product->slug] ?? ProductBenefits::pack([], $product->slug);

        $grouped = collect($benefits)->groupBy(fn ($b) => ProductBenefits::group($b));
        $sexual = $grouped->get('sexual', collect())->values()->all();
        if (count($sexual) < 20) {
            $sexual = $this->mergeLists([
                $sexual,
                array_map(fn ($line) => $this->ensureSexualKeyword($line), ProductBenefits::sexualBankExtended($product->slug)),
            ]);
            $sexual = array_slice($sexual, 0, max(20, count($sexual)));
        }

        $benefits = $this->mergeLists([
            $sexual,
            $grouped->get('energy', collect())->all(),
            $grouped->get('immunity', collect())->all(),
            $grouped->get('quality', collect())->all(),
        ]);

        $usage = ProductUsage::forSlug($product->slug);

        return [
            'description' => (string) ($product->description ?: $product->name),
            'benefits' => $benefits,
            'how_to_use' => $usage['how_to_use'],
            'usage_methods' => $usage['usage_methods'],
            'source' => 'fallback',
        ];
    }

    protected function productBrief(Product $p): string
    {
        $effects = collect([
            'طاقة' => $p->effect_energy,
            'حيوية' => $p->effect_vitality,
            'قدرة' => $p->effect_libido,
            'مناعة' => $p->effect_immunity,
        ])->filter(fn ($v) => $v !== null)->map(fn ($v, $k) => "{$k}:{$v}")->implode(', ');

        return "- الاسم: {$p->name}\n"
            ."- slug: {$p->slug}\n"
            .'- القسم: '.($p->category?->name ?: '—')."\n"
            .'- العنوان الفرعي: '.($p->subtitle ?: '—')."\n"
            .'- الوصف الحالي: '.Str::limit((string) $p->description, 400)."\n"
            .'- الشكل: '.($p->form_type ?: '—')."\n"
            .'- المنشأ: '.($p->origin_country ?: '—')."\n"
            .'- التأثير: '.($effects ?: '—')."\n"
            .'- طريقة الاستخدام: '.Str::limit((string) $p->how_to_use, 220);
    }

    protected function researchHints(string $slug): string
    {
        $hints = [
            'ginseng-fresh' => <<<'TXT'
جينسنج أحمر كوري (Panax ginseng — Korean red ginseng):
- تقليديًا منشط رجالي ومقوّي حيوية في الطب الكوري/الصيني.
- مراجعات سريرية (منها Cochrane) تشير لتأثير محدود/خفيف على مقاييس وظيفة الانتصاب عند بعض الرجال مع استخدام منتظم أسابيع؛ الأدلة ليست بديلًا لعلاج طبي.
- تجارب استخدمت جرعات مستخلصات تقريبًا 1.8–2.7 جرام/يوم لأسابيع — عندنا الخامة جذور كاملة تُغلى أو تُمضغ كروتين يومي.
- الجنسنوزيدات مرتبطة تقليديًا بالطاقة والتحمل والإحساس بالصلابة مع الاستمرار.
- الجذور الكاملة (فريش) تعطي ثقة بصرية في الخامة مقابل بودر مجهول المصدر.
TXT,
            'ginseng-dry' => <<<'TXT'
جينسنج ناشف للطحن: نفس عائلة الجينسنج الأحمر بتخزين أطول. الطحن على قد الاستخدام يحافظ على الطزاجة. نفس زاوية القدرة/الطاقة مع روتين يومي بعد الطحن أو الغلي.
TXT,
            'ginseng-powder' => <<<'TXT'
جينسنج بودر بيور: أسهل جرعة يومية (حوالي 1–2 جرام) لدعم الرغبة والنشاط الرجالي والطاقة قبل الشغل/العلاقة/الجيم بدون غلي. نفس عائلة البحث التقليدي حول الحيوية الجنسية.
TXT,
            'tongkat-pebbles' => <<<'TXT'
تونكات علي (Eurycoma longifolia — الجينسنج الماليزي):
- الاستخدام التقليدي: مغلي جذور لدعم الرغبة والقدرة والطاقة الرجالية في ماليزيا وإندونيسيا.
- دراسات على مستخلصات مائية موحّدة (مثل ~100–300 مجم مستخلص/يوم لأسابيع) ربطت بين تحسن مؤشرات جودة الحياة الجنسية، الرغبة، وفي بعض التجارب التستوستيرون الكلي عند رجال أكبر سنًا بانخفاض هرموني — النتائج أولية ومحدودة وليست علاجًا مضمونًا.
- الحصى/الشرائح تناسب الغلي التقليدي كشاي مرّ؛ محور باقات العريس.
TXT,
            'tongkat-powder' => <<<'TXT'
تونكات بودر: نفس هدف Eurycoma longifolia بجرعة أدق يوميًا بدون غلي. زاوية البيع: صلابة، رغبة، تحمل حميمي، طاقة مع الالتزام أسابيع.
TXT,
            'goat-weed-leaf' => <<<'TXT'
عشبة العنزة / Epimedium (Horny Goat Weed):
- في الطب الصيني التقليدي تُستخدم للنشاط الجنسي وما يُوصف بـ«طاقة الكلى».
- المركب الأشهر icariin له نشاط يشبه مثبطات PDE5 في المعامل ودراسات حيوانية؛ الأدلة البشرية القوية على تحسين الانتصاب ما زالت محدودة.
- التسويق: روتين شاي أوراق للرغبة والحيوية، بنبرة تقليدية مش ادعاء دوائي.
TXT,
            'goat-weed-powder' => <<<'TXT'
عشبة العنزة بودر: نفس Epimedium بشكل أسهل في المشروب/السموزي. دعم الرغبة والأداء الرجالي كروتين يومي مكمل للجذور.
TXT,
            'maca' => <<<'TXT'
ماكا (Lepidium meyenii) من جبال الأنديز/بيرو:
- سوبر فود تقليدي للخصوبة والطاقة والرغبة.
- دراسات صغيرة على رجال أظهرت زيادة ذاتية في الرغبة الجنسية مع ~1.5–3 جرام/يوم لأسابيع، غالبًا بدون تغيّر كبير في هرمونات الدم.
- مناسبة لروتين صباحي لطيف للرجالة والستات؛ طاقة وتحمل عام ينعكسان على الجانب الحميمي.
TXT,
            'hell-stone-red' => <<<'TXT'
حجر جهنم أحمر / شيلاجيت (Shilajit / Mumijo):
- راتنج جبلي في الطب الأيورفيدي يُربط بالحيوية والكثافة الرجالية.
- دراسة مزدوجة التعمية: شيلاجيت منقّى ~250 مجم مرتين يوميًا 90 يوم ارتبط بارتفاع التستوستيرون الكلي/الحر مقابل بلاسيبو في رجال 45–55 (عينة محدودة).
- دراسة أخرى على رجال بقلة نطاف (بدون ذراع بلاسيبو قوي) أشارت لتحسن مؤشرات سائل منوي — الأدلة أولية.
- يُباع بالقطعة؛ الجرعة حسب الحجم — لازم توجيه واتساب، ومن غير مبالغة.
TXT,
            'hell-stone-brown' => <<<'TXT'
حجر جهنم بني: نفس عائلة الشيلاجيت لدعم العافية والحيوية الرجالية حسب القطعة. كثافة عالية — جرعة صغيرة ثابتة بعد تأكيد القطعة.
TXT,
            'barberry' => <<<'TXT'
توت جوجي (Lycium / Goji):
- تقليديًا للعافية، مضادات الأكسدة، العين، وتقليل الإحساس بالإرهاق.
- دراسات غذائية تشير لدعم ملامح أيضية/أكسدة وجودة حياة؛ مش عشبة قدرة مباشرة.
- اربط بلطف: عافية ومزاج وطاقة عامة تساعد الثقة والنشاط الحميمي بشكل غير مباشر + سناك عملي.
TXT,
            'blue-tea' => <<<'TXT'
شاي أزرق (Butterfly pea / Clitoria ternatea): زهور بألوان أنثوسيانين، كافيين صفر. طقس استرخاء ومزاج؛ اربطه بتحسين الجو قبل العلاقة والثقة الحسية بدون ادعاء طبي على الانتصاب.
TXT,
            'jasmine-balls' => <<<'TXT'
ياسمين كورة: تجربة حسية ورائحة؛ دعم الأجواء الرومانسية بجانب روتين القدرة (جينسنج/تونكات). هدية شيك.
TXT,
            'damask-rose' => <<<'TXT'
ورد محمدي (Damask rose): استرخاء وحواس ورائحة قوية. تهيئة مزاجية للعلاقة وتهدئة بعد مشروبات الجذور النشيطة.
TXT,
            'matcha-premium' => <<<'TXT'
ماتشا بريميوم: شاي أخضر مطحون غني بالكافيين + L-theanine — طاقة صافية وتركيز أوضح من قهوة ثقيلة عند كثير من الناس.
- زاوية رجالية: حماس ونشاط قبل الشغل أو اللقاء، صفاء ذهني يدعم الثقة؛ مش بديل لجذور القدرة لكنه مكمل طاقة يومية ممتاز.
TXT,
        ];

        return $hints[$slug] ?? 'منتج طبيعي من كتالوج سند؛ اكتب فوايد جنسية رجالية مرتبطة بالاستخدام التقليدي والخامة، بنبرة دعم مش علاج.';
    }

    protected function ensureSexualKeyword(string $line): string
    {
        $line = trim($line);
        if (ProductBenefits::group($line) === 'sexual') {
            return $line;
        }

        return rtrim($line, ' .،').' — دعم رجالي للصحة الجنسية';
    }

    /** @param  mixed  $value
     *  @return list<string> */
    protected function normalizeList(mixed $value, int $min): array
    {
        return collect(is_array($value) ? $value : [])
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  mixed  $value
     * @return list<array{title: string, body: string}>
     */
    protected function normalizeUsageMethods(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $out = [];
        foreach ($value as $row) {
            if (! is_array($row)) {
                continue;
            }
            $title = trim((string) ($row['title'] ?? ''));
            $body = trim((string) ($row['body'] ?? ''));
            if ($title === '' || $body === '') {
                continue;
            }
            $out[] = [
                'title' => Str::limit($title, 80, ''),
                'body' => Str::limit($body, 500, ''),
            ];
        }

        return $out;
    }

    /** @param  list<list<string>>  $groups
     *  @return list<string> */
    protected function mergeLists(array $groups): array
    {
        $out = [];
        foreach ($groups as $group) {
            foreach ($group as $line) {
                $line = trim((string) $line);
                if ($line !== '' && ! in_array($line, $out, true)) {
                    $out[] = $line;
                }
            }
        }

        return $out;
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
