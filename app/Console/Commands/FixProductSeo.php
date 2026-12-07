<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\GeminiSeoFixer;
use Illuminate\Console\Command;

class FixProductSeo extends Command
{
    protected $signature = 'sanad:fix-product-seo
        {--slug= : منتج واحد فقط}
        {--force : أعد كتابة الميتا حتى لو شكلها مقبول}
        {--dry-run : من غير حفظ}
        {--only-broken : المنتجات اللي الـ audit شايفها محتاجة ميتا}
        {--from-file= : طبّق ميتا جاهزة من JSON (slug/meta_title/meta_description) بدل استدعاء Gemini}';

    protected $description = 'Gemini يفحص SEO المنتجات ويظبط meta_title و meta_description بقوة';

    public function handle(GeminiSeoFixer $fixer): int
    {
        if ($file = $this->option('from-file')) {
            return $this->applyFromFile($file, (bool) $this->option('dry-run'));
        }

        if (! $fixer->enabled() && ! $this->option('dry-run')) {
            $this->warn('GEMINI_API_KEY مش موجود — هيتستخدم fallback heuristic.');
        }

        $query = Product::query()->with(['images', 'variants', 'category'])->orderBy('name');
        if ($slug = $this->option('slug')) {
            $query->where('slug', $slug);
        }

        $products = $query->get();
        if ($this->option('only-broken')) {
            $products = $products->filter(fn (Product $p) => $fixer->audit($p)['needs_meta_fix'])->values();
        }

        if ($products->isEmpty()) {
            $this->info('مفيش منتجات للمعالجة.');

            return self::SUCCESS;
        }

        $force = (bool) $this->option('force');
        $save = ! $this->option('dry-run');
        $this->info('Gemini SEO · '.$products->count().' منتج'.($force ? ' · force' : '').($save ? '' : ' · dry-run'));

        $result = $fixer->fixMany($products, $force, $save);

        foreach ($result['rows'] as $row) {
            $flag = ($row['changed'] ?? false) ? '✓' : '·';
            $src = $row['source'] ?? '?';
            $extra = isset($row['error']) ? ' ERR: '.$row['error'] : ($row['meta_title'] ?? '');
            $this->line("{$flag} {$row['name']} [{$src}] {$extra}");
        }

        $this->newLine();
        $this->info("اتظبط: {$result['fixed']} · اتكسّب: {$result['skipped']} · فشل: {$result['failed']}");

        return $result['failed'] > 0 && $result['fixed'] === 0 ? self::FAILURE : self::SUCCESS;
    }

    protected function applyFromFile(string $file, bool $dry): int
    {
        $path = $file;
        if (! is_file($path)) {
            $path = base_path($file);
        }
        if (! is_file($path)) {
            $path = database_path('data/'.ltrim($file, '/\\'));
        }
        if (! is_file($path)) {
            $this->error("الملف مش موجود: {$file}");

            return self::FAILURE;
        }

        $rows = json_decode((string) file_get_contents($path), true);
        if (! is_array($rows)) {
            $this->error('JSON غير صالح.');

            return self::FAILURE;
        }

        $updated = 0;
        $skipped = 0;
        foreach ($rows as $row) {
            $slug = (string) ($row['slug'] ?? '');
            $title = trim((string) ($row['meta_title'] ?? ''));
            $desc = trim((string) ($row['meta_description'] ?? ''));
            if ($slug === '' || $title === '' || $desc === '') {
                $skipped++;

                continue;
            }

            $product = Product::query()->where('slug', $slug)->first();
            if (! $product) {
                $this->warn("· مش لاقي slug={$slug}");
                $skipped++;

                continue;
            }

            if ($product->meta_title === $title && $product->meta_description === $desc) {
                $this->line("· {$product->name} — بدون تغيير");
                $skipped++;

                continue;
            }

            if (! $dry) {
                $product->update([
                    'meta_title' => $title,
                    'meta_description' => $desc,
                ]);
            }
            $updated++;
            $this->line('✓ '.$product->name.' — '.$title);
        }

        $this->newLine();
        $this->info(($dry ? 'dry-run · ' : '')."اتحدّث: {$updated} · اتكسّب: {$skipped}");

        return self::SUCCESS;
    }
}
