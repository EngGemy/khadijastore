<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\GeminiProductBenefitsWriter;
use App\Support\Audience;
use App\Support\FemaleProductBenefits;
use App\Support\ProductBenefits;
use Illuminate\Console\Command;
use Throwable;

class GenerateProductBenefits extends Command
{
    protected $signature = 'sanad:generate-product-benefits
        {--slug= : منتج واحد فقط}
        {--audience=both : male|female|both}
        {--dry-run : من غير حفظ في الداتابيز}
        {--fallback : استخدم البنك المحلي من غير Gemini}
        {--fill-missing : اكتب بس لو الوصف أو الفوايد ناقصة}';

    protected $description = 'Gemini يصنّع وصف + فوايد + 8 طرق استخدام (راجل و/أو ست) ويحفظهم في المنتج';

    public function handle(GeminiProductBenefitsWriter $writer): int
    {
        $audienceOpt = strtolower((string) $this->option('audience'));
        if (! in_array($audienceOpt, ['male', 'female', 'both'], true)) {
            $this->error('--audience لازم male أو female أو both');

            return self::FAILURE;
        }

        if (! $this->option('fallback') && ! $writer->enabled()) {
            $this->error('GEMINI_API_KEY مش موجود — استخدم --fallback أو ضيف المفتاح في .env');

            return self::FAILURE;
        }

        $query = Product::query()->where('is_active', true)->with('category')->orderBy('sort');
        if ($slug = $this->option('slug')) {
            $query->where('slug', $slug);
        }

        $products = $query->get();
        if ($products->isEmpty()) {
            $this->warn('مفيش منتجات.');

            return self::FAILURE;
        }

        $audiences = $audienceOpt === 'both'
            ? [Audience::MALE, Audience::FEMALE]
            : [$audienceOpt];

        $dry = (bool) $this->option('dry-run');
        $this->info(($this->option('fallback') ? 'Fallback' : 'Gemini').' · '.$products->count().' منتج · audience='.implode(',', $audiences).($dry ? ' (dry-run)' : ''));

        $ok = 0;
        $jobs = 0;
        foreach ($products as $product) {
            foreach ($audiences as $audience) {
                if ($this->option('fill-missing') && ! $this->needsContent($product, $audience)) {
                    $this->line("· skip {$product->slug} ({$audience}) — مكتمل");

                    continue;
                }

                $jobs++;
                $this->line("→ {$product->name} ({$product->slug}) · {$audience}");
                try {
                    if ($this->option('fallback')) {
                        $payload = $writer->fallback($product, $audience);
                        if (! $dry) {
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
                                ]);
                            }
                        }
                    } else {
                        $payload = $writer->writeFor($product, persist: ! $dry, audience: $audience);
                    }

                    $sexKey = $audience === Audience::FEMALE ? 'sexual' : 'sexual';
                    $sex = collect($payload['benefits'])->filter(function ($b) use ($audience, $sexKey) {
                        return $audience === Audience::FEMALE
                            ? FemaleProductBenefits::group($b) === $sexKey
                            : ProductBenefits::group($b) === $sexKey;
                    })->count();
                    $methods = count($payload['usage_methods'] ?? []);
                    $this->info('  ✓ source='.$payload['source'].' benefits='.count($payload['benefits'])." focus={$sex} methods={$methods}");
                    $ok++;
                } catch (Throwable $e) {
                    $this->error('  ✗ '.$e->getMessage());
                }

                if (! $this->option('fallback')) {
                    usleep(700_000);
                }
            }
        }

        $this->info("تم: {$ok}/{$jobs}");

        return $ok === $jobs && $jobs > 0 ? self::SUCCESS : self::FAILURE;
    }

    private function needsContent(Product $product, string $audience): bool
    {
        if ($audience === Audience::FEMALE) {
            return blank($product->description_female)
                || blank($product->benefits_female)
                || count((array) $product->benefits_female) < 20
                || count((array) $product->usage_methods_female) < 8;
        }

        return blank($product->description)
            || mb_strlen(strip_tags((string) $product->description)) < 80
            || blank($product->benefits)
            || count((array) $product->benefits) < 20
            || count((array) $product->usage_methods) < 8;
    }
}
