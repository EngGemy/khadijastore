<?php

namespace Database\Seeders;

use App\Services\GeminiProductDoseWriter;
use Illuminate\Database\Seeder;

/**
 * Fills each product's dosage table (grams / take / rest / timing).
 * Gemini writes the rows when the API key is present; otherwise the researched fallback is used.
 *
 *   php artisan db:seed --class=ProductDoseSeeder --force
 */
class ProductDoseSeeder extends Seeder
{
    public function run(): void
    {
        $writer = app(GeminiProductDoseWriter::class);
        $result = $writer->fillAll(useGemini: $writer->enabled(), onlyMissing: false, persistJson: true);

        $gemini = collect($result['source'])->filter(fn ($s) => $s === 'gemini')->count();
        $fallback = collect($result['source'])->filter(fn ($s) => $s === 'fallback')->count();

        $this->command?->info("Dosage tables saved for {$result['updated']} products (gemini={$gemini}, fallback={$fallback}).");
    }
}
