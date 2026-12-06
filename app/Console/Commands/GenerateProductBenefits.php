<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\GeminiProductBenefitsWriter;
use App\Support\ProductBenefits;
use Illuminate\Console\Command;
use Throwable;

class GenerateProductBenefits extends Command
{
    protected $signature = 'sanad:generate-product-benefits
        {--slug= : منتج واحد فقط}
        {--dry-run : من غير حفظ في الداتابيز}
        {--fallback : استخدم البنك المحلي من غير Gemini}';

    protected $description = 'Gemini يوصف كل منتج ويكتب ≥20 فايدة صحة جنسية + طاقة + مناعة ويضيفهم للمنتج';

    public function handle(GeminiProductBenefitsWriter $writer): int
    {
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

        $dry = (bool) $this->option('dry-run');
        $this->info(($this->option('fallback') ? 'Fallback' : 'Gemini').' · '.$products->count().' منتج'.($dry ? ' (dry-run)' : ''));

        $ok = 0;
        foreach ($products as $product) {
            $this->line("→ {$product->name} ({$product->slug})");
            try {
                if ($this->option('fallback')) {
                    $payload = $this->localPack($product);
                    if (! $dry) {
                        $product->update(['benefits' => $payload['benefits']]);
                    }
                } else {
                    $payload = $writer->writeFor($product, persist: ! $dry);
                }

                $sex = collect($payload['benefits'])->filter(fn ($b) => ProductBenefits::group($b) === 'sexual')->count();
                $this->info('  ✓ source='.$payload['source'].' total='.count($payload['benefits'])." sexual={$sex}");
                if ($sex < 20) {
                    $this->warn('  ! أقل من 20 فايدة جنسية');
                }
                $ok++;
            } catch (Throwable $e) {
                $this->error('  ✗ '.$e->getMessage());
            }

            if (! $this->option('fallback')) {
                usleep(500_000);
            }
        }

        $this->info("تم: {$ok}/{$products->count()}");

        return $ok === $products->count() ? self::SUCCESS : self::FAILURE;
    }

    /** @return array{description: string, benefits: list<string>, source: string} */
    private function localPack(Product $product): array
    {
        $benefits = ProductBenefits::bySlug()[$product->slug] ?? ProductBenefits::pack([], $product->slug);
        $sexual = collect($benefits)->filter(fn ($b) => ProductBenefits::group($b) === 'sexual')->values();
        foreach (ProductBenefits::sexualBankExtended($product->slug) as $line) {
            if ($sexual->count() >= 20) {
                break;
            }
            if (ProductBenefits::group($line) === 'sexual' && ! $sexual->contains($line)) {
                $sexual->push($line);
            }
        }

        $rest = collect($benefits)->reject(fn ($b) => ProductBenefits::group($b) === 'sexual')->values()->all();

        return [
            'description' => (string) $product->description,
            'benefits' => array_values(array_unique([...$sexual->all(), ...$rest])),
            'source' => 'fallback',
        ];
    }
}
