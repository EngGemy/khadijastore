<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Imports the catalogue from the sanad-next project (data/products.ts + data/offers.ts).
 *
 *   php artisan db:seed --class=NextCatalogSeeder --force
 *
 * Safe to run more than once: everything is matched by slug.
 * Old products and categories that are not in this list are HIDDEN (is_active = false),
 * never deleted, so past orders and reviews stay intact.
 * Images are read from public/seed/next/{products,offers}/.
 */
class NextCatalogSeeder extends Seeder
{
    /** copy public/seed/<path> to the public disk so the dashboard can preview and replace it */
    private function media(?string $path): ?string
    {
        if (! $path || ! File::exists(public_path('seed/'.$path))) {
            return null;
        }
        $dest = 'seed/'.$path;
        if (! Storage::disk('public')->exists($dest)) {
            Storage::disk('public')->put($dest, File::get(public_path('seed/'.$path)));
        }

        return $dest;
    }

    private function cairo(?string $datetime): ?Carbon
    {
        return $datetime
            ? Carbon::parse($datetime, 'Africa/Cairo')->setTimezone(config('app.timezone'))
            : null;
    }

    public function run(): void
    {
        DB::transaction(function () {
            // ── Categories (data/products.ts → categoryLabels) ─────────────────
            $categories = [
                ['ginseng',   'جينسنج',        'ginseng-fresh.jpg'],
                ['tongkat',   'تونكات',        'tongkat-pebbles.jpg'],
                ['herbs',     'أعشاب',         'goat-weed-leaf.jpg'],
                ['tea',       'شاي ومشروبات',  'blue-tea.jpg'],
                ['superfood', 'سوبر فود',      'maca.jpg'],
                ['stones',    'أحجار',         'hell-stone-red.jpg'],
            ];
            $cats = [];
            foreach ($categories as $i => [$slug, $name, $img]) {
                $cats[$slug] = Category::updateOrCreate(['slug' => $slug], [
                    'name' => $name,
                    'image' => $this->media("next/products/{$img}"),
                    'sort' => $i,
                    'is_active' => true,
                ]);
            }

            // ── Products (data/products.ts) ─────────────────────────────────────
            // from = slug of the old product to copy benefits / how-to-use / video from
            $products = [
                ['slug' => 'ginseng-fresh',    'cat' => 'ginseng',   'name' => 'جينسنج أحمر كوري فريش',   'kg' => 7500, 'img' => 'ginseng-fresh.jpg',    'from' => 'ginseng'],
                ['slug' => 'ginseng-dry',      'cat' => 'ginseng',   'name' => 'جينسنج ناشف (على الطحن)',  'kg' => 8000, 'img' => 'ginseng-dry.jpg',      'from' => 'ginseng'],
                ['slug' => 'ginseng-powder',   'cat' => 'ginseng',   'name' => 'جينسنج بودر بيور',         'kg' => 9000, 'img' => 'ginseng-powder.jpg',   'from' => 'ginseng'],
                ['slug' => 'tongkat-pebbles',  'cat' => 'tongkat',   'name' => 'تونكات حصى',               'kg' => 3600, 'img' => 'tongkat-pebbles.jpg',  'from' => 'tongkat'],
                ['slug' => 'tongkat-powder',   'cat' => 'tongkat',   'name' => 'تونكات بودر',              'kg' => 5000, 'img' => 'tongkat-powder.jpg',   'from' => 'tongkat'],
                ['slug' => 'goat-weed-leaf',   'cat' => 'herbs',     'name' => 'عشبة العنزة ورق',          'kg' => 3900, 'img' => 'goat-weed-leaf.jpg',   'from' => 'horny-goat-weed'],
                ['slug' => 'goat-weed-powder', 'cat' => 'herbs',     'name' => 'عشبة العنزة بودر',         'kg' => 4000, 'img' => 'goat-weed-powder.jpg', 'from' => 'horny-goat-weed'],
                ['slug' => 'maca',             'cat' => 'superfood', 'name' => 'ماكا',                     'kg' => 3500, 'img' => 'maca.jpg',             'from' => 'maca'],
                ['slug' => 'barberry',         'cat' => 'superfood', 'name' => 'بربرين (توت جوجي)',        'kg' => 3000, 'per100' => 500, 'img' => 'barberry.jpg', 'from' => 'goji'],
                ['slug' => 'blue-tea',         'cat' => 'tea',       'name' => 'شاي أزرق',                 'kg' => 3600, 'img' => 'blue-tea.jpg',         'from' => 'butterfly-pea'],
                ['slug' => 'jasmine-balls',    'cat' => 'tea',       'name' => 'ياسمين كورة',              'kg' => 3900, 'img' => 'jasmine-balls.jpg',    'from' => 'jasmine'],
                ['slug' => 'damask-rose',      'cat' => 'tea',       'name' => 'ورد محمدي',                'kg' => 2300, 'img' => 'damask-rose.jpg',      'from' => 'rose'],
                ['slug' => 'matcha-premium',   'cat' => 'tea',       'name' => 'ماتشا بريميوم',            'kg' => 4000, 'per100' => 400, 'img' => 'matcha.jpg', 'from' => 'matcha'],
                ['slug' => 'hell-stone-red',   'cat' => 'stones',    'name' => 'حجر جهنم أحمر',            'request' => true, 'unit' => 'السعر بالوحدة — اسأل على واتساب', 'img' => 'hell-stone-red.jpg',   'from' => 'shilajit'],
                ['slug' => 'hell-stone-brown', 'cat' => 'stones',    'name' => 'حجر جهنم بني',             'request' => true, 'unit' => 'السعر بالوحدة — اسأل على واتساب', 'img' => 'hell-stone-brown.jpg', 'from' => 'shilajit'],
            ];

            $byslug = [];
            foreach ($products as $i => $p) {
                // read the old product BEFORE updating (maca keeps the same slug)
                $src = Product::where('slug', $p['from'])->first();
                $src = $src ? $src->only(['benefits', 'how_to_use', 'description', 'video', 'video_poster']) : [];

                // retail per 100 g = pricePerKg / 10, unless retailPer100g is set (lib/pricing.ts)
                $per100 = ! empty($p['request']) ? null : ($p['per100'] ?? intdiv($p['kg'], 10));

                $product = Product::updateOrCreate(['slug' => $p['slug']], [
                    'category_id' => $cats[$p['cat']]->id,
                    'name' => $p['name'],
                    'subtitle' => $per100 ? 'قطاعي وجملة' : ($p['unit'] ?? null),
                    'badge' => null,
                    'benefits' => $src['benefits'] ?? null,
                    'how_to_use' => $src['how_to_use'] ?? null,
                    'description' => $src['description'] ?? null,
                    'video' => $src['video'] ?? null,
                    'video_poster' => $src['video_poster'] ?? null,
                    'price_per_gram' => $per100 ? $per100 / 100 : null,
                    'is_featured' => $p['slug'] === 'ginseng-fresh',
                    'is_active' => true,
                    'sort' => $i,
                ]);

                $product->images()->delete();
                if ($path = $this->media("next/products/{$p['img']}")) {
                    $product->images()->create(['path' => $path, 'alt' => $p['name'], 'sort' => 0]);
                }

                // WEIGHT_OPTIONS = [100, 250, 500, 1000]; 1 kg uses the wholesale kilo price
                $product->variants()->delete();
                if ($per100 === null) {
                    $product->variants()->create(['name' => 'بالوحدة', 'note' => $p['unit'] ?? null, 'price' => null, 'sort' => 0]);
                } else {
                    foreach ([100, 250, 500] as $k => $g) {
                        $product->variants()->create([
                            'name' => "{$g} جرام",
                            'price' => (int) round($per100 * $g / 100),
                            'sort' => $k,
                        ]);
                    }
                    $product->variants()->create(['name' => '1 كيلو (جملة)', 'price' => $p['kg'], 'sort' => 3]);
                }

                $byslug[$p['slug']] = $product;
            }

            // ── Offers (data/offers.ts) ─────────────────────────────────────────
            // In this app an offer is a variant with is_offer = true, attached to its main product.
            // items: [grams, name, gift?]
            $offers = [
                ['on' => 'ginseng-fresh', 'title' => 'عرض القوة', 'img' => 'power.jpg',
                    'items' => [[200, 'جينسنج أحمر كوري ١٢ سنة'], [50, 'تونكات']],
                    'price' => 1499, 'old' => 2200, 'ends' => '2026-12-31 23:59:59'],
                ['on' => 'ginseng-fresh', 'title' => 'عرض الطاقة', 'img' => 'energy.jpg',
                    'items' => [[100, 'جينسنج أحمر كوري'], [100, 'ماكا']],
                    'price' => 920, 'old' => 1500],
                ['on' => 'maca', 'title' => 'عرض التوازن', 'img' => 'balance.jpg',
                    'items' => [[100, 'ماكا'], [100, 'توت جوجي'], [100, 'شاي أزرق']],
                    'price' => 1100, 'old' => 1600, 'ends' => '2026-12-31 23:59:59'],
                ['on' => 'ginseng-fresh', 'title' => 'بوكس العريس', 'img' => 'groom.jpg',
                    'items' => [[200, 'جينسنج أحمر كوري ١٢ سنة'], [100, 'ماكا سودا'], [50, 'تونكات'], [50, 'عشبة العنزة'], [100, 'بربارين'], [20, 'شاي أزرق', true]],
                    'price' => 2200, 'old' => 2630],
                ['on' => 'matcha-premium', 'title' => 'باقة الوردة للعروسة', 'img' => 'bride.jpg',
                    'items' => [[100, 'ماتشا بريميوم'], [100, 'شاي أزرق'], [100, 'ورد محمدي'], [100, 'توت جوجي'], [100, 'ريتا'], [100, 'ماكا'], [20, 'ماكا', true]],
                    'price' => 1350, 'old' => 2200],
                ['on' => 'matcha-premium', 'title' => 'ماتشا بريميوم — كيس', 'img' => 'matcha.jpg',
                    'items' => [[100, 'ماتشا بريميوم (الكيس بيعمل حوالي ٥٠ كوباية)']],
                    'price' => 350],
                // matchaTier: 2 bags = 600 until the end of December
                ['on' => 'matcha-premium', 'title' => 'ماتشا بريميوم — كيسين', 'img' => 'matcha.jpg',
                    'items' => [[200, 'ماتشا بريميوم (كيسين)']],
                    'price' => 600, 'ends' => '2026-12-31 23:59:59'],
            ];

            foreach ($offers as $k => $o) {
                $main = collect($o['items'])->reject(fn ($it) => $it[2] ?? false)
                    ->map(fn ($it) => "{$it[0]} جرام {$it[1]}")->implode(' + ');
                $gifts = collect($o['items'])->filter(fn ($it) => $it[2] ?? false)
                    ->map(fn ($it) => "{$it[0]} جرام {$it[1]}")->implode(' + ');

                $byslug[$o['on']]->variants()->create([
                    'name' => $o['title'],
                    'note' => $gifts ? "{$main} + هدية: {$gifts}" : $main,
                    'price' => $o['price'],
                    'old_price' => $o['old'] ?? null,
                    'is_offer' => true,
                    'offer_image' => $this->media("next/offers/{$o['img']}"),
                    'offer_ends_at' => $this->cairo($o['ends'] ?? null),
                    'is_active' => true,
                    'sort' => 10 + $k,
                ]);
            }

            // ── Hide (not delete) the old catalogue ─────────────────────────────
            Product::whereNotIn('slug', array_keys($byslug))->update(['is_active' => false, 'is_featured' => false]);
            Category::whereNotIn('slug', array_keys($cats))->update(['is_active' => false]);
        });
    }
}
