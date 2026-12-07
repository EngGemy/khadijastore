<?php

namespace App\Services;

use App\Models\Product;
use App\Support\Audience;
use App\Support\FemaleProductBenefits;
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
     * @param  'male'|'female'  $audience
     * @return array{description: string, benefits: list<string>, how_to_use: string, usage_methods: list<array{title: string, body: string}>, source: string, audience: string}
     */
    public function writeFor(Product $product, bool $persist = true, string $audience = 'male'): array
    {
        $audience = Audience::normalize($audience) ?? Audience::MALE;
        $payload = $this->compose($product, $audience);

        if ($persist) {
            if ($audience === Audience::FEMALE) {
                $product->update([
                    'description_female' => $payload['description'],
                    'benefits_female' => $payload['benefits'],
                    'how_to_use_female' => $payload['how_to_use'],
                    'usage_methods_female' => $payload['usage_methods'],
                ]);
            } else {
                $product->update([
                    'description' => $payload['description'],
                    'benefits' => $payload['benefits'],
                    'how_to_use' => $payload['how_to_use'],
                    'usage_methods' => $payload['usage_methods'],
                    'meta_description' => Str::limit(strip_tags($payload['description']), 155, ''),
                ]);
            }
        }

        $payload['audience'] = $audience;

        return $payload;
    }

    /**
     * @param  'male'|'female'  $audience
     * @return array{description: string, benefits: list<string>, how_to_use: string, usage_methods: list<array{title: string, body: string}>, source: string}
     */
    public function compose(Product $product, string $audience = 'male'): array
    {
        $audience = Audience::normalize($audience) ?? Audience::MALE;

        if ($this->enabled()) {
            try {
                $data = $this->fromGemini($product, $audience);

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
                    'audience' => $audience,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return $this->fallback($product, $audience);
    }

    /**
     * @param  'male'|'female'  $audience
     * @return array{description: string, benefits: list<string>, how_to_use: string, usage_methods: list<array{title: string, body: string}>}
     */
    protected function fromGemini(Product $product, string $audience = 'male'): array
    {
        $key = (string) config('services.gemini.api_key');
        $model = (string) config('services.gemini.model', 'gemini-flash-lite-latest');
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
        $store = setting('store_name') ?: 'سند';
        $brief = $this->productBrief($product);
        $research = $this->researchHints($product->slug, $audience);
        $usageHint = json_encode(ProductUsage::forSlug($product->slug, $audience), JSON_UNESCAPED_UNICODE);
        $prompt = $audience === Audience::FEMALE
            ? $this->femalePrompt($store, $research, $usageHint, $brief)
            : $this->malePrompt($store, $research, $usageHint, $brief);

        $response = null;
        $lastError = '';
        for ($attempt = 1; $attempt <= 4; $attempt++) {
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

            if ($response->successful()) {
                break;
            }

            $lastError = 'Gemini HTTP '.$response->status().': '.$response->body();
            // Retry transient overload / rate limits.
            if (! in_array($response->status(), [429, 500, 503], true) || $attempt === 4) {
                throw new RuntimeException($lastError);
            }
            usleep(800_000 * $attempt);
        }

        if (! $response || ! $response->successful()) {
            throw new RuntimeException($lastError ?: 'Gemini request failed.');
        }

        $text = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
        $decoded = json_decode($this->extractJson($text), true);
        if (! is_array($decoded)) {
            throw new RuntimeException('Gemini returned invalid benefits JSON.');
        }

        if ($audience === Audience::FEMALE) {
            return $this->normalizeFemalePayload($decoded, $product);
        }

        return $this->normalizeMalePayload($decoded, $product);
    }

    protected function malePrompt(string $store, string $research, string $usageHint, string $brief): string
    {
        return <<<PROMPT
أنت كاتب محتوى وخبير أعشاب رجالية لدى متجر «{$store}» في مصر.
المهمة: اكتب وصف تسويقي قوي + فوايد مفصّلة + طرق استخدام عملية، مع تركيز أساسي على الصحة الجنسية للراجل والطاقة والحيوية.
لو الوصف الحالي ناقص أو ضعيف: أعد كتابته كاملًا بقوة ووضوح.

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
    {"title": "اسم الطريقة", "body": "شرح عملي 1-3 جمل بالجرعة التقريبية والوقت"}
  ]
}

قيود:
- sexual_benefits: 20 عنصر فريد مخصّص لهذا المنتج.
- usage_methods: 8 طرق عملية مختلفة بالتفصيل.
- كل فايدة جملة واحدة قصيرة (أقل من 95 حرف).
- اربط الفايدة بشكل المنتج (جذور/بودر/شاي/راتنج) لما ينفع.
PROMPT;
    }

    protected function femalePrompt(string $store, string $research, string $usageHint, string $brief): string
    {
        return <<<PROMPT
أنت كاتبة محتوى وخبيرة أعشاب وعافية نسائية لدى متجر «{$store}» في مصر.
المهمة: اصنعي وصف تسويقي للستات + فوايد مفصّلة + 8 طرق تحضير واستخدام، مبنية على الاستخدام التقليدي والأبحاث المتاحة بدون اختراع دراسات.

محاور الفوايد الإلزامية:
1) صحة جنسية أنثوية: رغبة، راحة حميمية، ثقة، إحساس بالأنوثة (من غير إسفاف).
2) بشرة وصحة الجلد: نضارة، توهج، عناية من جوّا.
3) صحة نفسية ومزاج: هدوء، نوم، صفاء، تقليل إحساس التوتر.
4) طاقة وصحة يومية.
5) مناعة وعافية عامة.
6) جودة الخامة والاستخدام.

قواعد اللغة:
- عربية مصرية راقية موجّهة للست (ابدئي/اشربي/احفظي/تختاري).
- ممنوع: علاج / يشفي / يقضي على / ضمان 100% / تشخيص / بديل للدواء / ادعاء هرموني قاطع.
- استخدم: يدعم، يعزّز الإحساس، يساعد مع الاستمرار، روتين، استخدام تقليدي، دراسات أولية/محدودة بدون أرقام مختلقة.
- ممنوع مخاطبة الرجالة أو كلمات: انتصاب/رجولة/عريس رجالي/صلابة رجالية.

بحث/سياق (وظّفيه بذكاء):
{$research}

مرجع طرق (طوّريه لـ 8 طرق أوضح، متتنسخيش حرفي):
{$usageHint}

بيانات المنتج:
{$brief}

JSON فقط:
{
  "description": "فقرة 4-6 جمل للست: الأصل، الشكل، ليه يناسب روتينها (جنسي أنثوي/بشرة/مزاج/طاقة)، نبرة دافئة بدون وعود طبية",
  "sexual_benefits": ["10+ فوايد صحة جنسية أنثوية فريدة"],
  "skin_benefits": ["8+ فوايد بشرة/جمال/توهج"],
  "mental_benefits": ["8+ فوايد مزاج/هدوء/نفسية"],
  "energy_benefits": ["6+ فوايد طاقة يومية"],
  "immunity_benefits": ["6+ فوايد مناعة/عافية"],
  "quality_benefits": ["4-6 فوايد جودة/خامة"],
  "how_to_use": "ملخص استخدام جملتين بصيغة أنثوية",
  "usage_methods": [
    {"title": "اسم الطريقة", "body": "تفاصيل عملية: الكمية التقريبية، الوقت، التحضير، ونصيحة صغيرة"}
  ]
}

قيود:
- usage_methods: بالظبط 8 طرق مختلفة ومفصلة.
- كل فايدة جملة قصيرة أقل من 95 حرف.
- اربطي الفايدة بشكل المنتج (جذور/بودر/زهور/راتنج).
PROMPT;
    }

    /**
     * @param  array<string, mixed>  $decoded
     * @return array{description: string, benefits: list<string>, how_to_use: string, usage_methods: list<array{title: string, body: string}>}
     */
    protected function normalizeMalePayload(array $decoded, Product $product): array
    {
        $sexual = $this->normalizeList(Arr::get($decoded, 'sexual_benefits'), 20);
        if (count($sexual) < 20) {
            throw new RuntimeException('Gemini returned fewer than 20 sexual benefits.');
        }

        $sexual = array_map(fn ($line) => $this->ensureSexualKeyword($line, Audience::MALE), $sexual);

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

        $usageFallback = ProductUsage::forSlug($product->slug, Audience::MALE);
        $how = trim((string) Arr::get($decoded, 'how_to_use', ''));
        if ($how === '') {
            $how = $usageFallback['how_to_use'];
        }

        $methods = $this->normalizeUsageMethods(Arr::get($decoded, 'usage_methods'));
        if (count($methods) < 8) {
            $methods = $this->padMethods($methods, $usageFallback['usage_methods'], 8);
        }

        return [
            'description' => Str::limit($description, 1400, ''),
            'benefits' => $benefits,
            'how_to_use' => Str::limit($how, 500, ''),
            'usage_methods' => array_slice($methods, 0, 8),
        ];
    }

    /**
     * @param  array<string, mixed>  $decoded
     * @return array{description: string, benefits: list<string>, how_to_use: string, usage_methods: list<array{title: string, body: string}>}
     */
    protected function normalizeFemalePayload(array $decoded, Product $product): array
    {
        $sexual = $this->normalizeList(Arr::get($decoded, 'sexual_benefits'), 8);
        $skin = $this->normalizeList(Arr::get($decoded, 'skin_benefits'), 6);
        $mental = $this->normalizeList(Arr::get($decoded, 'mental_benefits'), 6);
        if (count($sexual) < 8 || count($skin) < 6 || count($mental) < 6) {
            throw new RuntimeException('Gemini female payload missing required benefit groups.');
        }

        $benefits = $this->mergeLists([
            $sexual,
            $skin,
            $mental,
            $this->normalizeList(Arr::get($decoded, 'energy_benefits'), 5),
            $this->normalizeList(Arr::get($decoded, 'immunity_benefits'), 5),
            $this->normalizeList(Arr::get($decoded, 'quality_benefits'), 3),
        ]);

        $description = trim((string) Arr::get($decoded, 'description', ''));
        if ($description === '') {
            $description = (string) ($product->description_female ?: $product->description);
        }

        $usageFallback = ProductUsage::forSlug($product->slug, Audience::FEMALE);
        $how = trim((string) Arr::get($decoded, 'how_to_use', ''));
        if ($how === '') {
            $how = $usageFallback['how_to_use'];
        }

        $methods = $this->normalizeUsageMethods(Arr::get($decoded, 'usage_methods'));
        if (count($methods) < 8) {
            $methods = $this->padMethods($methods, $usageFallback['usage_methods'], 8);
        }

        return [
            'description' => Str::limit($description, 1400, ''),
            'benefits' => $benefits,
            'how_to_use' => Str::limit($how, 500, ''),
            'usage_methods' => array_slice($methods, 0, 8),
        ];
    }

    /**
     * Offline researched banks (no Gemini call).
     *
     * @return array{description: string, benefits: list<string>, how_to_use: string, usage_methods: list<array{title: string, body: string}>, source: string}
     */
    public function fallback(Product $product, string $audience = 'male'): array
    {
        $audience = Audience::normalize($audience) ?? Audience::MALE;

        if ($audience === Audience::FEMALE) {
            $usage = ProductUsage::forSlug($product->slug, Audience::FEMALE);

            return [
                'description' => (string) ($product->description_female ?: $product->description ?: $product->name),
                'benefits' => FemaleProductBenefits::forSlug($product->slug),
                'how_to_use' => $usage['how_to_use'],
                'usage_methods' => array_slice($usage['usage_methods'], 0, 8),
                'source' => 'fallback',
            ];
        }

        $map = ProductBenefits::bySlug();
        $benefits = $map[$product->slug] ?? ProductBenefits::pack([], $product->slug);

        $grouped = collect($benefits)->groupBy(fn ($b) => ProductBenefits::group($b));
        $sexual = $grouped->get('sexual', collect())->values()->all();
        if (count($sexual) < 20) {
            $sexual = $this->mergeLists([
                $sexual,
                array_map(fn ($line) => $this->ensureSexualKeyword($line, Audience::MALE), ProductBenefits::sexualBankExtended($product->slug)),
            ]);
            $sexual = array_slice($sexual, 0, max(20, count($sexual)));
        }

        $benefits = $this->mergeLists([
            $sexual,
            $grouped->get('energy', collect())->all(),
            $grouped->get('immunity', collect())->all(),
            $grouped->get('quality', collect())->all(),
        ]);

        $usage = ProductUsage::forSlug($product->slug, Audience::MALE);

        return [
            'description' => (string) ($product->description ?: $product->name),
            'benefits' => $benefits,
            'how_to_use' => $usage['how_to_use'],
            'usage_methods' => array_slice($this->padMethods($usage['usage_methods'], [], 8), 0, 8),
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

    protected function researchHints(string $slug, string $audience = 'male'): string
    {
        if ($audience === Audience::FEMALE) {
            return $this->femaleResearchHints($slug);
        }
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
            'ashwagandha' => <<<'TXT'
أشواغاندا (Withania somnifera): أدابتوجين أيورفيدي. مراجعات تشير لدعم تقليل إحساس التوتر والقلق مع الاستخدام المنتظم. دراسات صغيرة على الوظيفة الجنسية للرجال/النساء أولية. ركّز على الحيوية والطاقة والتحمل مع الاستمرار.
TXT,
            'ginseng-12-year' => <<<'TXT'
جينسنج أحمر ناضج (عمر أطول تقليديًا): نفس عائلة Panax ginseng بتركيز أعلى في الاستخدام التقليدي. جرعة أصغر، روتين فاخر للحيوية والقدرة والطاقة.
TXT,
        ];

        return $hints[$slug] ?? 'منتج طبيعي من كتالوج سند؛ اكتب فوايد جنسية رجالية مرتبطة بالاستخدام التقليدي والخامة، بنبرة دعم مش علاج.';
    }

    protected function femaleResearchHints(string $slug): string
    {
        $hints = [
            'maca' => 'ماكا: دراسات صغيرة على المزاج وجودة الحياة؛ أدلة الرغبة عند الستات محدودة. زاوية: توازن، مزاج، طاقة، رغبة هادية مع الاستمرار.',
            'ginseng-fresh' => 'جينسنج أحمر: أبحاث محدودة حول الإرهاق وإثارة جنسية عند بعض الستات في سن اليأس. زاوية: طاقة أنظف، حيوية أنثوية، مزاج، من غير ادعاء علاجي.',
            'ginseng-dry' => 'نفس عائلة الجينسنج للستات: طاقة ومزاج وروتين يومي بعد الطحن/الغلي.',
            'ginseng-powder' => 'بودر جينسنج: جرعة سهلة لطاقة وتركيز وبشرة ضمن روتين أنثوي.',
            'ginseng-12-year' => 'جينسنج ناضج: روتين فاخر بجرعة أخف للحيوية الأنثوية والصفاء.',
            'ashwagandha' => 'أشواغاندا: أقوى دليل نسبيًا على التوتر والقلق؛ دراسات صغيرة على الإثارة/الترطيب/الرضا الجنسي عند بعض الستات بدون زيادة واضحة في الرغبة دائمًا. زاوية: هدوء، نوم، راحة حميمية، بشرة أحسن لما الجسم يهدى.',
            'damask-rose' => 'ورد محمدي: استرخاء، رائحة، طقس أنثوي؛ دعم مظهر البشرة والمزاج تقليديًا.',
            'jasmine-balls' => 'ياسمين: تجربة حسية رومانسية تهدّي الأعصاب وتفتح جو حميمي هادي.',
            'blue-tea' => 'شاي أزرق: أنثوسيانين، بدون كافيين؛ طقس هدوء ومزاج ولون جميل.',
            'barberry' => 'توت جوجي: مضادات أكسدة تقليديًا للعافية وإشراقة البشرة والطاقة الخفيفة.',
            'matcha-premium' => 'ماتشا: طاقة + ثيانين لتركيز هادي؛ زاوية بشرة ومزاج يومي أنظف من القهوة الثقيلة.',
            'tongkat-pebbles' => 'تونكات: أدلة نسائية ضعيفة؛ اكتبي بحذر كطاقة عامة مع جرعة خفيفة واستشارة لو حالة هرمونية.',
            'tongkat-powder' => 'تونكات بودر: نفس الحذر — طاقة عامة وروتين ثابت بجرعة صغيرة للستات.',
            'goat-weed-leaf' => 'عشبة العنزة: تقليديًا للحيوية؛ أدلة بشرية محدودة. زاوية مزاج/رغبة هادية كشاي مساء.',
            'goat-weed-powder' => 'بودر عشبة العنزة: روتين يومي خفيف للمزاج والنشاط الأنثوي.',
            'hell-stone-red' => 'شيلاجيت: أدلة نسائية محدودة؛ كثافة عالية — توجيه بالقطعة وزاوية عافية عامة بحذر.',
            'hell-stone-brown' => 'شيلاجيت بني: نفس مبدأ الحذر والتوجيه بالقطعة لعافية الست.',
        ];

        return $hints[$slug] ?? 'منتج طبيعي من سند؛ اكتبي فوايد للست: صحة جنسية أنثوية، بشرة، مزاج، طاقة، مناعة — بنبرة دعم مش علاج.';
    }

    protected function ensureSexualKeyword(string $line, string $audience = 'male'): string
    {
        $line = trim($line);
        if ($audience === Audience::FEMALE) {
            if (FemaleProductBenefits::group($line) === 'sexual') {
                return $line;
            }

            return rtrim($line, ' .،').' — دعم للحيوية الأنثوية';
        }

        if (ProductBenefits::group($line) === 'sexual') {
            return $line;
        }

        return rtrim($line, ' .،').' — دعم رجالي للصحة الجنسية';
    }

    /**
     * @param  list<array{title: string, body: string}>  $methods
     * @param  list<array{title: string, body: string}>  $fallback
     * @return list<array{title: string, body: string}>
     */
    protected function padMethods(array $methods, array $fallback, int $need): array
    {
        foreach ($fallback as $row) {
            if (count($methods) >= $need) {
                break;
            }
            $title = trim((string) ($row['title'] ?? ''));
            $exists = collect($methods)->contains(fn ($m) => ($m['title'] ?? '') === $title);
            if ($title !== '' && ! $exists) {
                $methods[] = [
                    'title' => Str::limit($title, 80, ''),
                    'body' => Str::limit((string) ($row['body'] ?? ''), 500, ''),
                ];
            }
        }

        $i = count($methods) + 1;
        while (count($methods) < $need) {
            $methods[] = [
                'title' => 'روتين إضافي '.$i,
                'body' => 'التزمي بنفس الجرعة اليومية في ميعاد ثابت، وقيّمي إحساسك بعد أسبوعين على الأقل.',
            ];
            $i++;
        }

        return $methods;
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
