<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Support\ProductBenefits;
use Illuminate\Database\Seeder;

/**
 * Fills rich «فوايد» lists (≈20–30 for core vitality SKUs), with strong sexual/vitality copy
 * for ginseng, tongkat, goat weed, maca, hell stone, etc.
 *
 *   php artisan db:seed --class=ProductBenefitsSeeder --force
 *
 * Safe to re-run: matches products by slug and overwrites the benefits JSON only.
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
