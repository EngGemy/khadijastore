<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class GeminiProductContentSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/gemini-product-content.json');
        if (! File::exists($path)) {
            $this->command?->warn('gemini-product-content.json missing — skip.');

            return;
        }

        $rows = json_decode(File::get($path), true);
        if (! is_array($rows)) {
            $this->command?->error('Invalid gemini-product-content.json');

            return;
        }

        $n = 0;
        foreach ($rows as $slug => $payload) {
            if (! is_array($payload)) {
                continue;
            }
            $product = Product::query()->where('slug', $slug)->first();
            if (! $product) {
                continue;
            }
            $product->update([
                'description' => $payload['description'] ?? $product->description,
                'benefits' => $payload['benefits'] ?? $product->benefits,
                'how_to_use' => $payload['how_to_use'] ?? $product->how_to_use,
                'usage_methods' => $payload['usage_methods'] ?? $product->usage_methods,
                'description_female' => $payload['description_female'] ?? $product->description_female,
                'benefits_female' => $payload['benefits_female'] ?? $product->benefits_female,
                'how_to_use_female' => $payload['how_to_use_female'] ?? $product->how_to_use_female,
                'usage_methods_female' => $payload['usage_methods_female'] ?? $product->usage_methods_female,
            ]);
            $n++;
        }

        $this->command?->info("Gemini product content applied to {$n} products.");
    }
}
