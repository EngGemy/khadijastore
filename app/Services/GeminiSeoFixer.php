<?php

namespace App\Services;

use App\Models\Product;
use App\Support\GeminiClient;
use App\Support\Seo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class GeminiSeoFixer
{
    public function __construct(protected GeminiClient $gemini) {}

    public function enabled(): bool
    {
        return $this->gemini->enabled();
    }

    /**
     * Deep SEO audit for a product. Severity: critical|major|minor.
     *
     * @return array{issues: list<array{code:string,label:string,severity:string}>, score: int, needs_meta_fix: bool}
     */
    public function audit(Product $product): array
    {
        $issues = [];
        $title = trim((string) $product->meta_title);
        $desc = trim((string) $product->meta_description);
        $titleLen = mb_strlen($title);
        $descLen = mb_strlen($desc);

        if ($title === '') {
            $issues[] = $this->issue('missing_title', 'بدون عنوان SEO', 'critical');
        } elseif ($titleLen < 35) {
            $issues[] = $this->issue('short_title', "عنوان قصير ({$titleLen} حرف)", 'major');
        } elseif ($titleLen > 65) {
            $issues[] = $this->issue('long_title', "عنوان طويل ({$titleLen} حرف)", 'major');
        }

        if ($desc === '') {
            $issues[] = $this->issue('missing_desc', 'بدون وصف SEO', 'critical');
        } else {
            if ($descLen < 120) {
                $issues[] = $this->issue('short_desc', "وصف قصير ({$descLen} حرف)", 'major');
            } elseif ($descLen > 165) {
                $issues[] = $this->issue('long_desc', "وصف طويل ({$descLen} حرف)", 'minor');
            }
            if ($this->looksTruncated($desc)) {
                $issues[] = $this->issue('truncated_desc', 'الوصف مقطوع في النص', 'major');
            }
        }

        if ($product->relationLoaded('images') ? $product->images->isEmpty() : $product->images()->doesntExist()) {
            $issues[] = $this->issue('no_image', 'بدون صورة', 'critical');
        }

        $benefits = array_values(array_filter((array) ($product->benefits ?? [])));
        if ($benefits === []) {
            $issues[] = $this->issue('no_benefits', 'بدون فوائد', 'major');
        }

        if (blank($product->video)) {
            $issues[] = $this->issue('no_video', 'بدون فيديو', 'minor');
        }

        if (blank($product->subtitle) || str_contains((string) $product->subtitle, 'السعر لـ') || str_contains((string) $product->subtitle, 'السعر بالوحدة')) {
            $issues[] = $this->issue('weak_subtitle', 'وصف مختصر ضعيف للـ SEO', 'minor');
        }

        if (! $product->is_active) {
            $issues[] = $this->issue('inactive', 'غير نشط', 'critical');
        }

        $variants = $product->relationLoaded('variants') ? $product->variants : $product->variants()->get();
        if ($variants->whereNotNull('price')->whereNull('cost')->isNotEmpty() && $product->cost_per_gram === null) {
            $issues[] = $this->issue('no_cost', 'بدون تكلفة', 'minor');
        }

        $score = 100;
        foreach ($issues as $issue) {
            $score -= match ($issue['severity']) {
                'critical' => 22,
                'major' => 12,
                default => 5,
            };
        }
        $score = max(0, min(100, $score));

        $needsMetaFix = collect($issues)->contains(fn ($i) => in_array($i['code'], [
            'missing_title', 'short_title', 'long_title',
            'missing_desc', 'short_desc', 'long_desc', 'truncated_desc',
        ], true));

        return [
            'issues' => $issues,
            'score' => $score,
            'needs_meta_fix' => $needsMetaFix,
        ];
    }

    /**
     * Generate strong meta via Gemini (or heuristic fallback) and optionally save.
     *
     * @return array{meta_title: string, meta_description: string, source: string, changed: bool}
     */
    public function fixMeta(Product $product, bool $save = true, bool $force = false): array
    {
        $audit = $this->audit($product);
        if (! $force && ! $audit['needs_meta_fix']) {
            return [
                'meta_title' => (string) $product->meta_title,
                'meta_description' => (string) $product->meta_description,
                'source' => 'skip',
                'changed' => false,
            ];
        }

        try {
            $meta = $this->fromGemini($product);
            $source = 'gemini';
        } catch (Throwable $e) {
            Log::warning('GeminiSeoFixer failed, using heuristic.', [
                'product' => $product->id,
                'message' => $e->getMessage(),
            ]);
            $meta = $this->heuristic($product);
            $source = 'heuristic';
        }

        $meta = $this->normalizeMeta($meta, $product);
        $changed = $meta['meta_title'] !== (string) $product->meta_title
            || $meta['meta_description'] !== (string) $product->meta_description;

        if ($save && $changed) {
            $product->update([
                'meta_title' => $meta['meta_title'],
                'meta_description' => $meta['meta_description'],
            ]);
        }

        return [
            'meta_title' => $meta['meta_title'],
            'meta_description' => $meta['meta_description'],
            'source' => $source,
            'changed' => $changed,
        ];
    }

    /**
     * @param  Collection<int, Product>|null  $products
     * @return array{fixed: int, skipped: int, failed: int, rows: list<array<string, mixed>>}
     */
    public function fixMany(?Collection $products = null, bool $force = false, bool $save = true): array
    {
        $products ??= Product::query()->with(['images', 'variants', 'category'])->orderBy('name')->get();

        $fixed = 0;
        $skipped = 0;
        $failed = 0;
        $rows = [];

        foreach ($products as $product) {
            try {
                $result = $this->fixMeta($product, $save, $force);
                if ($result['source'] === 'skip' || ! $result['changed']) {
                    $skipped++;
                } else {
                    $fixed++;
                }
                $rows[] = [
                    'id' => $product->id,
                    'name' => $product->name,
                    'source' => $result['source'],
                    'changed' => $result['changed'],
                    'meta_title' => $result['meta_title'],
                ];
            } catch (Throwable $e) {
                $failed++;
                $rows[] = [
                    'id' => $product->id,
                    'name' => $product->name,
                    'source' => 'error',
                    'changed' => false,
                    'error' => $e->getMessage(),
                ];
                Log::warning('GeminiSeoFixer product failed', [
                    'product' => $product->id,
                    'message' => $e->getMessage(),
                ]);
            }

            // gentle pacing for Gemini free/rate tiers
            usleep(350_000);
        }

        return compact('fixed', 'skipped', 'failed', 'rows');
    }

    /**
     * @return array{meta_title: string, meta_description: string}
     */
    protected function fromGemini(Product $product): array
    {
        if (! $this->enabled()) {
            throw new RuntimeException('Gemini API key missing.');
        }

        $category = $product->category?->name ?? 'أعشاب طبيعية';
        $benefits = collect((array) ($product->benefits ?? []))->filter()->take(6)->implode('، ');
        $desc = Seo::plain($product->description ?: $product->subtitle, 280);
        $store = (string) (setting('store_name') ?: 'سند');

        $prompt = <<<PROMPT
أنت خبير SEO عربي لمتجر أعشاب مصرية اسمه «{$store}» (sanadnatural.com).
اكتب meta_title و meta_description بالعربي المصري المهذب والجذاب للبحث في جوجل.

المنتج: {$product->name}
القسم: {$category}
ملخص: {$desc}
فوائد مختصرة: {$benefits}

قواعد صارمة:
1) meta_title: بين 45 و 60 حرفًا (عدّ الحروف بعناية). لازم يشمل اسم المنتج + فائدة واضحة + اسم المتجر «سند». ممنوع الحشو أو علامات استفهام كتير.
2) meta_description: بين 140 و 155 حرفًا. جملة/جملتين مكتملتين (مش مقطوعة)، فيها كلمة مفتاحية طبيعية ودعوة خفيفة للطلب أو معرفة المزيد. ممنوع الوعود الطبية القاطعة.
3) ممنوع تكرار نفس الجملة مرتين. ممنوع إنجليزي إلا لو جزء من اسم المنتج.
4) رجّع JSON فقط بهذا الشكل:
{"meta_title":"...","meta_description":"..."}
PROMPT;

        $ai = $this->gemini->generateJson($prompt, 0.35);
        if (! is_array($ai) || blank($ai['meta_title'] ?? null) || blank($ai['meta_description'] ?? null)) {
            throw new RuntimeException('Gemini returned invalid SEO JSON.');
        }

        return [
            'meta_title' => (string) $ai['meta_title'],
            'meta_description' => (string) $ai['meta_description'],
        ];
    }

    /**
     * @return array{meta_title: string, meta_description: string}
     */
    protected function heuristic(Product $product): array
    {
        $name = trim((string) $product->name);
        $benefit = collect((array) ($product->benefits ?? []))->filter()->first()
            ?: 'أعشاب أصيلة وطاقة طبيعية';
        $benefit = $this->clipPlain((string) $benefit, 28);

        $title = $this->clipPlain("{$name} — {$benefit} | سند", 60);
        if (mb_strlen($title) < 35) {
            $title = $this->clipPlain("{$name} أصلي من سند — أعشاب طبيعية", 60);
        }

        $body = $this->clipPlain($product->description ?: $product->subtitle ?: $name, 105);
        $desc = $this->clipPlain("{$body} اطلب من سند — توصيل لكل مصر والدفع عند الاستلام.", 155);

        return [
            'meta_title' => $title,
            'meta_description' => $desc,
        ];
    }

    /** Word-boundary clip without ellipsis (meta tags shouldn't end with …). */
    protected function clipPlain(?string $text, int $limit): string
    {
        $text = Seo::plain((string) $text, $limit + 40);
        if (mb_strlen($text) <= $limit) {
            return $text;
        }
        $cut = mb_substr($text, 0, $limit);
        if (preg_match('/^(.+)\s+\S*$/u', $cut, $m)) {
            $cut = rtrim($m[1], " \t,،·\-–—");
        }

        return $cut;
    }

    /**
     * @param  array{meta_title?: string, meta_description?: string}  $meta
     * @return array{meta_title: string, meta_description: string}
     */
    protected function normalizeMeta(array $meta, Product $product): array
    {
        $title = $this->clipPlain((string) ($meta['meta_title'] ?? ''), 65);
        $desc = $this->clipPlain((string) ($meta['meta_description'] ?? ''), 160);

        if ($title === '' || mb_strlen($title) < 30) {
            $title = $this->heuristic($product)['meta_title'];
        } elseif (mb_strlen($title) < 35) {
            $padded = $this->clipPlain($title.' | أعشاب طبيعية من سند', 60);
            if (mb_strlen($padded) >= 35) {
                $title = $padded;
            } else {
                $title = $this->heuristic($product)['meta_title'];
            }
        }

        if ($desc === '' || mb_strlen($desc) < 120 || $this->looksTruncated($desc)) {
            $desc = $this->heuristic($product)['meta_description'];
        }

        // Prefer complete endings; if Gemini cut mid-word, fall back.
        if ($this->looksTruncated($desc)) {
            $desc = $this->heuristic($product)['meta_description'];
        }

        return [
            'meta_title' => $title,
            'meta_description' => $desc,
        ];
    }

    protected function looksTruncated(string $text): bool
    {
        $text = trim($text);
        if ($text === '') {
            return false;
        }

        // Complete if it ends with sentence punctuation.
        if (preg_match('/[.!?…»"\')\]]$/u', $text)) {
            return false;
        }

        // Soft CTA endings that are intentionally complete without a period.
        if (preg_match('/(الاستلام|مصر|سند|اطلب الآن|المزيد)$/u', $text)) {
            return false;
        }

        // Otherwise: mid-cut / hard-limit clip (old generators stopped at ~155 with no closer).
        return true;
    }

    /**
     * @return array{code: string, label: string, severity: string}
     */
    protected function issue(string $code, string $label, string $severity): array
    {
        return compact('code', 'label', 'severity');
    }
}
