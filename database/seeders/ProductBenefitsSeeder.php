<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Support\ProductBenefits;
use Illuminate\Database\Seeder;

/**
 * Local fallback bank for «فوايد». Prefer Gemini for richer per-product sexual copy:
 *
 *   php artisan sanad:generate-product-benefits
 *
 * Fallback bank:
 *   php artisan db:seed --class=ProductBenefitsSeeder --force
 */
class ProductBenefitsSeeder extends Seeder
{
    public function run(): void
    {
        $map = ProductBenefits::bySlug();
        $updated = 0;

        foreach ($map as $slug => $benefits) {
            $n = Product::where('slug', $slug)->update(['benefits' => $benefits]);
            $updated += $n;
        }

        $this->command?->info("Product benefits updated for {$updated} products (".count($map).' slugs in bank).');
        $this->command?->info('Sexual / vitality bank lines: '.count(ProductBenefits::sexualBank()));
    }
}
