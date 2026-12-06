<?php

namespace App\Services;

use App\Models\Product;
use App\Support\ProductBenefits;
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
     * Generate + persist description + benefits for one product.
     *
     * @return array{description: string, benefits: list<string>, source: string}
     */
    public function writeFor(Product $product, bool $persist = true): array
    {
        $payload = $this->compose($product);

        if ($persist) {
            $product->update([
                'description' => $payload['description'],
                'benefits' => $payload['benefits'],
            ]);
        }

        return $payload;
    }

    /**
     * @return array{description: string, benefits: list<string>, source: string}
     */
    public function compose(Product $product): array
    {
        if ($this->enabled()) {
            try {
                $data = $this->fromGemini($product);

                return [
                    'description' => $data['description'],
                    'benefits' => $data['benefits'],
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
     * @return array{description: string, benefits: list<string>}
     */
    protected function fromGemini(Product $product): array
    {
        $key = (string) config('services.gemini.api_key');
        $model = (string) config('services.gemini.model', 'gemini-flash-lite-latest');
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
        $store = setting('store_name') ?: 'سند';
        $brief = $this->productBrief($product);
        $research = $this->researchHints($product->slug);

        $prompt = <<<PROMPT
أنت كاتب محتوى وخبير أعشاب رجالية لدى متجر «{$store}» في مصر.
المهمة: اكتب وصف تسويقي قوي للمنتج + فوايد مفصّلة، مع تركيز أساسي على الصحة الجنسية للراجل.

قواعد اللغة:
- عربية مصرية راقية، واضحة، جذّابة، بدون إسفاف.
- لهجة بيع قوية حول: الصلابة، ثبات الانتصاب، الرغبة، القدرة، التحمل، الثقة في العلاقة، الرجولة.
- ممنوع: علاج / يشفي / يقضي على / ضمان 100% / تشخيص مرض.
- استخدم: يدعم، يعزّز الإحساس، يساعد مع الاستمرار، روتين، استخدام تقليدي.

بحث/سياق المنتج (استخدمه بذكاء، متخترعش دراسات وهمية):
{$research}

بيانات المنتج الحالية:
{$brief}

المطلوب JSON فقط:
{
  "description": "فقرة وصف 2-4 جمل باللهجة المصرية، تشرح المنتج وأصله وشكله وليه الرجالة بتطلبه (خصوصًا الجانب الجنسي/الحيوية) من غير وعود طبية قاطعة",
  "sexual_benefits": ["20 فايدة على الأقل — كل سطر قصير وقوي عن الصحة الجنسية للراجل، لازم يظهر فيها كلمات زي: رجالي/رجالة/قدرة/رغبة/انتصاب/علاقة/حيوية جنسية/تحمل حميمي/ثقة كراجل"],
  "energy_benefits": ["6 فوايد طاقة على الأقل"],
  "immunity_benefits": ["6 فوايد مناعة/عافية على الأقل"],
  "quality_benefits": ["3-6 فوايد جودة/استخدام/خامة"]
}

قيود:
- sexual_benefits لازم تكون 20 عنصر فريد على الأقل، مخصّصة لهذا المنتج مش عامة مكررة.
- كل فايدة جملة واحدة قصيرة (أقل من 90 حرف تقريبًا).
- اربط الفايدة بطبيعة المنتج (جذور/بودر/شاي/راتنج…) لما ينفع.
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

        // Ensure classifier keeps them in sexual section.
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

        return [
            'description' => Str::limit($description, 1200, ''),
            'benefits' => $benefits,
        ];
    }

    /**
     * @return array{description: string, benefits: list<string>, source: string}
     */
    protected function fallback(Product $product): array
    {
        $map = ProductBenefits::bySlug();
        $benefits = $map[$product->slug] ?? ProductBenefits::pack();

        // Pad sexual to 20 from researched bank if needed.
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

        return [
            'description' => (string) ($product->description ?: $product->name),
            'benefits' => $benefits,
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
            'ginseng-fresh' => 'جينسنج أحمر كوري: استخدام تقليدي آسيوي كمنشط رجالي ومقوّي للرغبة والأداء؛ يرتبط في الأدبيات بمركبات الجنسنوزيدات ودعم الإحساس بالحيوية الجنسية مع الاستمرار. الجذور الكاملة تعطي ثقة في الخامة.',
            'ginseng-dry' => 'جينسنج ناشف للطحن: نفس عائلة الجينسنج الأحمر بتركيز أعلى للتخزين؛ مناسب لروتين قدرة يومي بعد الطحن.',
            'ginseng-powder' => 'جينسنج بودر: أسهل جرعة يومية لدعم الرغبة والنشاط الرجالي والطاقة قبل العلاقة أو الجيم.',
            'tongkat-pebbles' => 'تونكات علي (Eurycoma longifolia): مشهور تقليديًا في جنوب شرق آسيا كعشبة رجالية قوية للرغبة والقدرة؛ يُغلى كشاي. محور أساسي في باقات العريس.',
            'tongkat-powder' => 'تونكات بودر: نفس هدف التونكات بجرعة أدق؛ دعم الإحساس بالصلابة والتحمل الحميمي مع الالتزام.',
            'goat-weed-leaf' => 'عشبة العنزة (Epimedium): في الطب الصيني التقليدي ترتبط بـ«طاقة الكلى» والنشاط الجنسي؛ تُعمل شاي أوراق.',
            'goat-weed-powder' => 'عشبة العنزة بودر: استخدام عملي لدعم الرغبة والأداء الرجالي في مشروب يومي.',
            'maca' => 'ماكا بيرو: سوبر فود تقليدي؛ دراسات/استخدام شائع حول زيادة الرغبة الجنسية والتحمل العام للرجالة والستات، بنبرة دعم مش علاج.',
            'hell-stone-red' => 'حجر جهنم/شيلاجيت أحمر: راتنج جبلي تقليدي يُربط بالحيوية والكثافة الرجالية؛ يُباع بالقطعة.',
            'hell-stone-brown' => 'حجر جهنم بني: نفس عائلة الشيلاجيت لدعم العافية والحيوية الرجالية حسب القطعة.',
            'barberry' => 'توت جوجي: مضادات أكسدة تقليدية ودعم عافية؛ اربطه بلُطف بحيوية عامة تساعد المزاج والنشاط الحميمي بشكل غير مباشر.',
            'blue-tea' => 'شاي أزرق: هدوء ومزاج؛ اربطه بتحسين الاسترخاء قبل العلاقة ودعم الثقة/الجو الحميمي بدون ادعاء طبي.',
            'jasmine-balls' => 'ياسمين: طقس حسي ورائحة؛ دعم الأجواء والرومانسية بجانب روتين القدرة.',
            'damask-rose' => 'ورد محمدي: استرخاء وحواس؛ تهيئة مزاجية للعلاقة مع روتين الأعشاب الرجالية.',
            'matcha-premium' => 'ماتشا: طاقة صافية وتركيز؛ دعم الحماس والنشاط قبل اللقاء من غير قلق القهوة.',
        ];

        return $hints[$slug] ?? 'منتج طبيعي من كتالوج سند؛ اكتب فوايد جنسية رجالية مرتبطة بالاستخدام التقليدي والخامة.';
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
        $items = collect(is_array($value) ? $value : [])
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $items;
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
