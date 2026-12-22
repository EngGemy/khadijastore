<?php

namespace App\Services;

use App\Models\Product;
use App\Support\GeminiClient;
use App\Support\QuoteDoseDefaults;
use App\Support\ReethaCopy;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Builds a practical daily-dose table for each catalog product.
 * Gemini fills missing rows; a researched fallback keeps seeding reliable.
 * Values are store routines for quotes, not medical prescriptions.
 */
class GeminiProductDoseWriter
{
    public const TIMINGS = [
        'مساءً',
        'صباحًا',
        'صباحًا ومساءً',
        'قبل الأكل',
        'بعد الأكل',
    ];

    public function __construct(protected GeminiClient $gemini) {}

    public function enabled(): bool
    {
        return $this->gemini->enabled();
    }

    /**
     * @return array{updated: int, skipped: int, source: array<string, string>}
     */
    public function fillAll(bool $useGemini = true, bool $onlyMissing = false, bool $persistJson = true): array
    {
        $products = Product::query()->orderBy('sort')->orderBy('id')->get();
        $geminiRows = [];

        if ($useGemini && $this->enabled() && $products->isNotEmpty()) {
            $geminiRows = $this->fromGemini($products);
        }

        $updated = 0;
        $skipped = 0;
        $sources = [];
        $snapshot = [];

        foreach ($products as $product) {
            if ($onlyMissing && (float) $product->dose_grams > 0) {
                $skipped++;
                $snapshot[$product->slug] = $this->payloadFromProduct($product, 'saved');

                continue;
            }

            $row = $geminiRows[$product->slug] ?? null;
            $source = 'gemini';
            if (! is_array($row)) {
                $row = $this->fallback($product);
                $source = 'fallback';
            }

            $payload = $this->normalize($product, $row);
            $product->update([
                'dose_grams' => $payload['dose_grams'],
                'take_days' => $payload['take_days'],
                'rest_days' => $payload['rest_days'],
                'dose_timing' => $payload['dose_timing'],
                'show_dose_calculator' => $payload['dose_grams'] !== null,
            ]);

            $updated++;
            $sources[$product->slug] = $source;
            $snapshot[$product->slug] = $payload + ['source' => $source, 'name' => $product->name];
        }

        if ($persistJson) {
            File::ensureDirectoryExists(database_path('data'));
            File::put(
                database_path('data/product-doses.json'),
                json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
            );
        }

        return ['updated' => $updated, 'skipped' => $skipped, 'source' => $sources];
    }

    /**
     * Apply a previously generated JSON snapshot without calling Gemini.
     *
     * @return array{updated: int, skipped: int}
     */
    public function applySnapshot(?string $path = null, bool $onlyMissing = false): array
    {
        $path ??= database_path('data/product-doses.json');
        if (! File::exists($path)) {
            return $this->fillAll(useGemini: false, onlyMissing: $onlyMissing, persistJson: false);
        }

        $rows = json_decode(File::get($path), true);
        if (! is_array($rows)) {
            return $this->fillAll(useGemini: false, onlyMissing: $onlyMissing, persistJson: false);
        }

        $updated = 0;
        $skipped = 0;

        foreach (Product::query()->orderBy('id')->get() as $product) {
            if ($onlyMissing && (float) $product->dose_grams > 0) {
                $skipped++;

                continue;
            }

            $row = $rows[$product->slug] ?? $this->fallback($product);
            $payload = $this->normalize($product, is_array($row) ? $row : $this->fallback($product));
            $product->update([
                'dose_grams' => $payload['dose_grams'],
                'take_days' => $payload['take_days'],
                'rest_days' => $payload['rest_days'],
                'dose_timing' => $payload['dose_timing'],
                'show_dose_calculator' => $payload['dose_grams'] !== null,
            ]);
            $updated++;
        }

        return ['updated' => $updated, 'skipped' => $skipped];
    }

    /**
     * @return array{dose_grams: ?float, take_days: ?int, rest_days: int, dose_timing: ?string}
     */
    public function fallback(Product $product): array
    {
        if ($this->skipsInternalDose($product)) {
            return [
                'dose_grams' => null,
                'take_days' => null,
                'rest_days' => 0,
                'dose_timing' => null,
            ];
        }

        $mapped = QuoteDoseDefaults::bySlug((string) $product->slug);
        if ($mapped['dose_grams'] !== null) {
            return $mapped;
        }

        return $this->guessFromCopy($product);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{dose_grams: ?float, take_days: ?int, rest_days: int, dose_timing: ?string}
     */
    public function normalize(Product $product, array $row): array
    {
        if ($this->skipsInternalDose($product)) {
            return [
                'dose_grams' => null,
                'take_days' => null,
                'rest_days' => 0,
                'dose_timing' => null,
            ];
        }

        $fallback = $this->fallback($product);
        $dose = $row['dose_grams'] ?? $fallback['dose_grams'];
        $dose = is_numeric($dose) ? round((float) $dose, 2) : null;
        if ($dose !== null && ($dose < 0.2 || $dose > 20)) {
            $dose = $fallback['dose_grams'];
        }

        $take = $row['take_days'] ?? $fallback['take_days'];
        $take = is_numeric($take) ? (int) $take : null;
        if ($take !== null && ($take < 1 || $take > 30)) {
            $take = $fallback['take_days'] ?? 14;
        }

        $rest = $row['rest_days'] ?? $fallback['rest_days'] ?? 0;
        $rest = max(0, min(14, (int) $rest));

        $timing = trim((string) ($row['dose_timing'] ?? $fallback['dose_timing'] ?? ''));
        if (! in_array($timing, self::TIMINGS, true)) {
            $timing = $fallback['dose_timing'] ?: 'مساءً';
        }

        if ($dose === null) {
            return [
                'dose_grams' => null,
                'take_days' => $take,
                'rest_days' => $rest,
                'dose_timing' => $timing ?: null,
            ];
        }

        return [
            'dose_grams' => $dose,
            'take_days' => $take ?: 14,
            'rest_days' => $rest,
            'dose_timing' => $timing,
        ];
    }

    public function skipsInternalDose(Product $product): bool
    {
        if (ReethaCopy::isProduct($product)) {
            return true;
        }

        $slug = (string) $product->slug;

        return str_starts_with($slug, 'hell-stone') || $slug === 'shilajit';
    }

    /**
     * @param  Collection<int, Product>  $products
     * @return array<string, array<string, mixed>>
     */
    protected function fromGemini(Collection $products): array
    {
        $catalog = $products->map(fn (Product $p) => [
            'slug' => $p->slug,
            'name' => $p->name,
            'how_to_use' => mb_substr(strip_tags((string) $p->how_to_use), 0, 220),
            'form' => $p->form_type,
            'sold_by_gram' => $p->price_per_gram !== null,
        ])->values()->all();

        $prompt = <<<'PROMPT'
أنت بتساعد متجر أعشاب مصري اسمه سند يجهّز جدول جرعات عملي لكل منتج، عشان يظهر للعميل جوّا عرض السعر.
القيم روتين استخدام يومي بالجرام، مش وصفة علاج ومش تشخيص.
قواعد:
- dose_grams رقم بالجرام لليوم الواحد. للجذور والشاي غالبًا من 1.5 إلى 3. للتوت ممكن حوالي 10. للبودرة غالبًا 1.5 إلى 3.
- take_days أيام الاستخدام المتتالي من 5 إلى 14.
- rest_days أيام الراحة بعد الدورة: 0 أو 2 غالبًا. المنشطات زي الجينسنج والتونكات والعنزة خد 5 استخدام + 2 راحة.
- dose_timing واحدة فقط من: مساءً | صباحًا | صباحًا ومساءً | قبل الأكل | بعد الأكل
- الريتا استخدام خارجي فقط: dose_grams = null
- حجر جهنم/الشيلاجيت بيتباع بالقطعة والكمية حسب الحجم: dose_grams = null
- ممنوع أي ادّعاء علاجي.
رجّع JSON فقط بالشكل:
{"products":[{"slug":"...","dose_grams":2.5,"take_days":5,"rest_days":2,"dose_timing":"صباحًا"}]}
المنتجات:
PROMPT;

        try {
            $data = $this->gemini->generateJson($prompt."\n".json_encode($catalog, JSON_UNESCAPED_UNICODE), 0.2);
        } catch (Throwable $e) {
            Log::warning('Gemini product doses failed', ['message' => $e->getMessage()]);

            return [];
        }

        $rows = [];
        foreach ((array) ($data['products'] ?? $data ?? []) as $row) {
            if (! is_array($row) || blank($row['slug'] ?? null)) {
                continue;
            }
            $rows[(string) $row['slug']] = $row;
        }

        return $rows;
    }

    /**
     * @return array{dose_grams: ?float, take_days: ?int, rest_days: int, dose_timing: ?string}
     */
    protected function guessFromCopy(Product $product): array
    {
        $text = mb_strtolower($product->name.' '.$product->slug.' '.$product->how_to_use);
        $powder = str_contains($text, 'بودر') || str_contains($text, 'معلقة');
        $grams = $powder ? 1.5 : 2.5;

        if (str_contains($text, 'جوجي') || str_contains($text, 'بربرين') || str_contains($text, 'barberry') || str_contains($text, 'goji')) {
            $grams = 10;
        }
        if (str_contains($text, 'ماتشا') || str_contains($text, 'matcha')) {
            $grams = 2;
        }
        if (str_contains($text, 'اشوج') || str_contains($text, 'ashog') || str_contains($text, 'ashwag')) {
            $grams = 2;
        }

        $cycle = str_contains($text, 'جينسن') || str_contains($text, 'ginseng')
            || str_contains($text, 'تونكات') || str_contains($text, 'tongkat')
            || str_contains($text, 'عنزة') || str_contains($text, 'goat');

        $morning = str_contains($text, 'ماتشا') || str_contains($text, 'ماكا') || str_contains($text, 'maca')
            || str_contains($text, 'جينسن') || str_contains($text, 'ginseng');

        return [
            'dose_grams' => $grams,
            'take_days' => $cycle ? 5 : 14,
            'rest_days' => $cycle ? 2 : 0,
            'dose_timing' => $morning ? 'صباحًا' : 'مساءً',
        ];
    }

    /**
     * @return array{dose_grams: ?float, take_days: ?int, rest_days: int, dose_timing: ?string, source: string, name: string}
     */
    protected function payloadFromProduct(Product $product, string $source): array
    {
        return [
            'dose_grams' => $product->dose_grams !== null ? (float) $product->dose_grams : null,
            'take_days' => $product->take_days !== null ? (int) $product->take_days : null,
            'rest_days' => (int) ($product->rest_days ?: 0),
            'dose_timing' => $product->dose_timing,
            'source' => $source,
            'name' => $product->name,
        ];
    }
}
