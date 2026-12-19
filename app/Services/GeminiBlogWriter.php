<?php

namespace App\Services;

use App\Models\BlogPost;
use App\Models\Product;
use App\Support\BlogTaxonomy;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class GeminiBlogWriter
{
    public function enabled(): bool
    {
        return filled(config('services.gemini.api_key'));
    }

    /**
     * Generate and publish N blog posts (default 2).
     *
     * @return list<BlogPost>
     */
    public function generateDaily(int $count = 2): array
    {
        if (! $this->enabled()) {
            throw new RuntimeException('GEMINI_API_KEY غير مضبوط.');
        }

        $products = $this->pickProducts($count);
        if ($products->isEmpty()) {
            throw new RuntimeException('مفيش منتجات نشطة لكتابة مقالات عنها.');
        }

        $created = [];
        foreach ($products as $product) {
            try {
                $created[] = $this->writeForProduct($product);
            } catch (Throwable $e) {
                Log::warning('Gemini blog write failed for product.', [
                    'product' => $product->slug,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        if ($created === []) {
            throw new RuntimeException('فشل توليد كل المقالات اليوم.');
        }

        return $created;
    }

    public function writeForProduct(Product $product, ?Product $pair = null): BlogPost
    {
        $payload = $this->fromGemini($product, $pair);
        $cover = $this->storeCoverFromProduct($product);

        $sections = collect(Arr::get($payload, 'sections', []))
            ->map(fn ($s) => [
                'heading' => trim((string) Arr::get($s, 'heading', '')),
                'body' => trim((string) Arr::get($s, 'body', '')),
            ])
            ->filter(fn ($s) => $s['heading'] !== '' || $s['body'] !== '')
            ->values()
            ->all();

        $body = collect($sections)
            ->map(fn ($s) => ($s['heading'] ? $s['heading']."\n\n" : '').$s['body'])
            ->implode("\n\n");

        $faqs = collect(Arr::get($payload, 'faqs', []))
            ->map(fn ($f) => [
                'q' => trim((string) Arr::get($f, 'q', '')),
                'a' => trim((string) Arr::get($f, 'a', '')),
            ])
            ->filter(fn ($f) => $f['q'] !== '' && $f['a'] !== '')
            ->take(6)
            ->values()
            ->all();

        $productIds = [$product->id];
        if ($pair) {
            $productIds[] = $pair->id;
        }

        $slugBase = (string) (Arr::get($payload, 'slug') ?: $product->slug.'-benefits');
        $facts = collect(Arr::get($payload, 'key_facts', []))
            ->map(fn ($fact) => BlogTaxonomy::arabicCopy(trim((string) $fact)))
            ->filter()
            ->take(4)
            ->values()
            ->all();
        $category = (string) Arr::get($payload, 'category', '');
        if (! BlogTaxonomy::categoryLabel($category)) {
            $category = $this->categoryFor($product);
        }
        $tags = collect(Arr::get($payload, 'tags', []))
            ->map(fn ($tag) => (string) $tag)
            ->filter(fn ($tag) => BlogTaxonomy::tagLabel($tag))
            ->unique()
            ->take(5)
            ->values()
            ->all();

        return BlogPost::create([
            'title' => BlogTaxonomy::arabicCopy((string) Arr::get($payload, 'title')),
            'slug' => BlogPost::uniqueSlug($slugBase),
            'excerpt' => Str::limit(BlogTaxonomy::arabicCopy((string) Arr::get($payload, 'excerpt', '')), 300),
            'body' => BlogTaxonomy::arabicCopy($body),
            'sections' => BlogTaxonomy::arabicTree($sections),
            'faqs' => BlogTaxonomy::arabicTree($faqs),
            'cover' => $cover,
            'focus_keyword' => Str::limit(BlogTaxonomy::arabicCopy((string) Arr::get($payload, 'focus_keyword', $product->name)), 120, ''),
            'geo_answer' => Str::limit(BlogTaxonomy::arabicCopy((string) Arr::get($payload, 'geo_answer', '')), 500, ''),
            'key_facts' => $facts,
            'category' => $category,
            'tags' => $tags ?: ['routine', 'egypt'],
            'product_ids' => $productIds,
            'cta_label' => BlogTaxonomy::arabicCopy((string) (Arr::get($payload, 'cta_label') ?: 'اطلب '.$product->name)),
            'cta_url' => '/p/'.$product->slug,
            'meta_title' => Str::limit(BlogTaxonomy::arabicCopy((string) (Arr::get($payload, 'meta_title') ?: Arr::get($payload, 'title'))), 60, ''),
            'meta_description' => Str::limit(BlogTaxonomy::arabicCopy((string) (Arr::get($payload, 'meta_description') ?: Arr::get($payload, 'excerpt'))), 160, ''),
            'source' => 'gemini',
            'is_active' => true,
            'is_featured' => true,
            'published_at' => now(),
        ]);
    }

    /**
     * Prefer products with fewest recent blog mentions.
     *
     * @return Collection<int, Product>
     */
    protected function pickProducts(int $count): Collection
    {
        $catalog = Product::active()->with(['images', 'activeVariants', 'category'])->get();
        if ($catalog->isEmpty()) {
            return collect();
        }

        $recentIds = BlogPost::query()
            ->where('published_at', '>=', now()->subDays(21))
            ->pluck('product_ids')
            ->flatten()
            ->filter()
            ->countBy()
            ->all();

        return $catalog
            ->sortBy(fn (Product $p) => [(int) ($recentIds[$p->id] ?? 0), $p->id])
            ->take($count)
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    protected function fromGemini(Product $product, ?Product $pair = null): array
    {
        $key = (string) config('services.gemini.api_key');
        $model = (string) config('services.gemini.model', 'gemini-flash-lite-latest');
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $productBlock = $this->productBrief($product);
        $pairBlock = $pair ? "\nمنتج ثانوي للمقارنة/التجميع:\n".$this->productBrief($pair) : '';
        $store = setting('store_name') ?: 'سند';
        $existingTitles = BlogPost::query()->latest('id')->take(12)->pluck('title')->implode(' | ');

        $prompt = <<<PROMPT
أنت كاتب محتوى تجاري محترف لمتجر «{$store}» المصري للأعشاب والجذور الطبيعية.
اكتب مقالاً واحداً قوياً باللهجة المصرية الراقية (فصحى قريبة من العامية الراقية)، موجّه للبحث ولمحركات الإجابة.
اكتب النص الظاهر للقارئ بالعربية فقط. الأسماء العلمية والاختصارات تُكتب بالحروف العربية. ممنوع كلمات إنجليزية داخل العنوان أو الفقرات أو الأسئلة.

SEO:
- عنوان جذّاب فيه الكلمة المفتاحية + نية بحث واضحة (فوائد / استخدام / فرق / أفضل).
- meta_title ≤ 60 حرف، meta_description ≤ 155 حرف وفيها CTA خفيف.
- focus_keyword عربي طبيعي (مش حشو كلمات).
- slug إنجليزي قصير بـ kebab-case فقط (حروف وأرقام وشرطات).
- H2 واضحة داخل sections (4 إلى 6 أقسام).
- اذكر مصر / التوصيل / الدفع عند الاستلام بشكل طبيعي مرة واحدة على الأقل.

GEO (ظهور في إجابات الذكاء الاصطناعي):
- geo_answer: إجابة مباشرة مختصرة (جملتين أو ثلاث) تصلح اقتباس محركات الإجابة.
- faqs: 4 أسئلة شائعة بإجابات قصيرة دقيقة.
- key_facts: 3 حقائق قصيرة قابلة للاقتباس.
- category: واحد من ginseng, tongkat, goat-weed, maca, shilajit, routines, safety, care.
- tags: من energy, desire, stamina, men, women, tea, powder, routine, safety, offers, egypt.
- اكتب حقائق قابلة للاقتباس، قوائم واضحة، وتجنّب الحشو.
- اربط المنتج بسياق استخدام يومي حقيقي (طاقة، قدرة، هدوء، مناعة...) حسب بيانات المنتج.

قواعد صارمة:
- ممنوع تشخيص طبي أو وعود علاج/شفاء/ضمان نتيجة.
- ممنوع اختراع شهادات أو دراسات وهمية.
- ممنوع تكرار عناوين قريبة من: {$existingTitles}
- المحتوى يبيع بلُطف عبر الفائدة والاستخدام، مش ضغط بيعي رخيص.
- اذكر اسم المتجر «{$store}» مرة أو مرتين بشكل طبيعي.

بيانات المنتج الأساسي:
{$productBlock}
{$pairBlock}

رجّع JSON فقط بهذا الشكل:
{
  "title": "عنوان قوي بالعربية",
  "slug": "english-kebab-slug",
  "excerpt": "مقتطف تسويقي 1-2 جملة",
  "meta_title": "...",
  "meta_description": "...",
  "focus_keyword": "...",
  "geo_answer": "...",
  "key_facts": ["حقيقة 1", "حقيقة 2", "حقيقة 3"],
  "category": "ginseng",
  "tags": ["energy", "men"],
  "cta_label": "نص زر قصير",
  "sections": [
    {"heading": "عنوان فرعي", "body": "فقرة أو فقرتين مفصولتين بسطر فاضي"}
  ],
  "faqs": [
    {"q": "سؤال؟", "a": "إجابة قصيرة"}
  ]
}
PROMPT;

        $response = Http::timeout(90)
            ->acceptJson()
            ->asJson()
            ->post($endpoint.'?key='.urlencode($key), [
                'contents' => [[
                    'role' => 'user',
                    'parts' => [['text' => $prompt]],
                ]],
                'generationConfig' => [
                    'temperature' => 0.75,
                    'responseMimeType' => 'application/json',
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Gemini HTTP '.$response->status().': '.$response->body());
        }

        $text = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
        $decoded = json_decode($this->extractJson($text), true);
        if (! is_array($decoded) || blank(Arr::get($decoded, 'title'))) {
            throw new RuntimeException('Gemini returned invalid blog JSON.');
        }

        return $decoded;
    }

    protected function productBrief(Product $p): string
    {
        $effects = collect([
            'طاقة' => $p->effect_energy,
            'حيوية' => $p->effect_vitality,
            'تركيز' => $p->effect_focus,
            'مناعة' => $p->effect_immunity,
            'قدرة' => $p->effect_libido,
            'هدوء' => $p->effect_calm,
        ])->filter(fn ($v) => $v !== null)->map(fn ($v, $k) => "{$k}:{$v}")->implode(', ');

        $benefits = collect($p->benefits ?: [])->take(8)->implode('؛ ');
        $best = collect($p->best_for ?: [])->implode('، ');
        $price = $p->defaultVariant?->price;

        return "- الاسم: {$p->name}\n"
            .'- slug: '.$p->slug."\n"
            .'- الوصف: '.($p->subtitle ?: Str::limit((string) $p->description, 180))."\n"
            .'- الشكل: '.($p->form_type ?: '—')."\n"
            .'- المنشأ: '.($p->origin_country ?: '—')."\n"
            .'- السعر التقريبي: '.($price !== null ? $price.'ج' : 'اسأل')."\n"
            .'- التأثير: '.($effects ?: '—')."\n"
            .'- أفضل لـ: '.($best ?: '—')."\n"
            .'- الفوايد: '.($benefits ?: ($p->compare_blurb ?: '—'));
    }

    protected function storeCoverFromProduct(Product $product): ?string
    {
        $img = $product->relationLoaded('images')
            ? $product->images->first()
            : $product->images()->first();

        if (! $img?->path) {
            return null;
        }

        $source = $img->path;
        $disk = Storage::disk('public');

        // Absolute/media paths already on public disk
        if ($disk->exists($source)) {
            $ext = pathinfo($source, PATHINFO_EXTENSION) ?: 'jpg';
            $dest = 'blog/'.now()->format('Y/m').'/'.$product->slug.'-'.Str::lower(Str::random(6)).'.'.$ext;
            $disk->copy($source, $dest);

            return $dest;
        }

        // Fallback: keep original relative path so media_url still resolves
        return $source;
    }

    protected function categoryFor(Product $product): string
    {
        return match (true) {
            str_contains($product->slug, 'ginseng') => 'ginseng',
            str_contains($product->slug, 'tongkat') => 'tongkat',
            str_contains($product->slug, 'goat') => 'goat-weed',
            str_contains($product->slug, 'maca') => 'maca',
            str_contains($product->slug, 'hell') || str_contains($product->slug, 'shilajit') => 'shilajit',
            str_contains($product->slug, 'reetha') => 'care',
            default => 'routines',
        };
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
