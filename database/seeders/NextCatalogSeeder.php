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
 * Product copy has no medical claims, matching the site's «for awareness only» note.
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
                ['superfood', 'ماكا',          'maca.jpg'],
                ['stones',    'حجر جهنم',      'hell-stone-red.jpg'],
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
                ['slug' => 'ginseng-fresh', 'cat' => 'ginseng', 'name' => 'جينسنج أحمر كوري فريش', 'kg' => 7500, 'img' => 'ginseng-fresh.jpg', 'from' => 'ginseng',
                    'desc' => 'جذور جينسنج أحمر كوري كاملة بحالتها الطبيعية، تشوفها بعينك قبل ما تستخدمها. الجينسنج الأحمر من أشهر الجذور في المطبخ والطب الكوري والصيني التقليدي، وطعمه قوي وريحته مميزة. بنبيعه قطاعي من 100 جرام، وجملة بالكيلو.',
                    'benefits' => ['جذور كاملة مش بودرة، تشوف جودتها بعينك', 'من أشهر الجذور في الطب الكوري والصيني التقليدي', 'طعم قوي وريحة جذور طبيعية', 'متغلف نضيف ومحفوظ من الرطوبة'],
                    'how' => 'قطّع شريحة رفيعة واغليها في كوباية مية من 5 لـ 10 دقايق واشربها زي الشاي، أو امضغ الشريحة على مهلك. احفظه في مكان ناشف وبعيد عن الشمس.'],
                ['slug' => 'ginseng-dry', 'cat' => 'ginseng', 'name' => 'جينسنج ناشف (على الطحن)', 'kg' => 8000, 'img' => 'ginseng-dry.jpg', 'from' => 'ginseng',
                    'desc' => 'جذور جينسنج ناشفة تمامًا وجاهزة للطحن. مناسبة لو حابب تطحن بنفسك على قد احتياجك فتفضل البودرة طازة، أو تغلي الجذور شرايح.',
                    'benefits' => ['جذور ناشفة تمامًا وجاهزة للطحن', 'تطحن على قد احتياجك فتفضل طازة', 'تنفع للغلي أو للطحن', 'مناسبة للعطارين والكميات الكبيرة'],
                    'how' => 'اطحن الكمية اللي هتستخدمها بس، وخد ربع لنص معلقة صغيرة على مشروب دافي أو عصير. أو اغلي قطعة صغيرة في مية 10 دقايق.'],
                ['slug' => 'ginseng-powder', 'cat' => 'ginseng', 'name' => 'جينسنج بودر بيور', 'kg' => 9000, 'img' => 'ginseng-powder.jpg', 'from' => 'ginseng',
                    'desc' => 'بودرة جينسنج مطحونة من الجذر بس، من غير أي إضافات أو مواد مالية. سهلة الاستخدام ومش محتاجة غلي.',
                    'benefits' => ['جذر جينسنج مطحون 100% من غير إضافات', 'مش محتاجة غلي ولا تحضير', 'بتدوب في المشروبات الدافية والعصاير', 'سهل تقيس الكمية بالمعلقة'],
                    'how' => 'ربع لنص معلقة صغيرة على كوباية مية دافية أو لبن أو عصير، وقلّب كويس. اقفل العبوة كويس بعد كل استخدام.'],
                ['slug' => 'tongkat-pebbles', 'cat' => 'tongkat', 'name' => 'تونكات حصى', 'kg' => 3600, 'img' => 'tongkat-pebbles.jpg', 'from' => 'tongkat',
                    'desc' => 'شرائح من جذر التونكات علي (Tongkat Ali)، الشجرة اللي بتطلع في غابات جنوب شرق آسيا ومعروفة باسم الجينسنج الماليزي.',
                    'benefits' => ['شرائح من الجذر الأصلي', 'معروف باسم الجينسنج الماليزي', 'بيتغلي ويتشرب زي الشاي', 'بيتجمع مع الجينسنج في عرض القوة'],
                    'how' => 'اغلي شريحة في كوباية مية 10 دقايق، وصفّيها واشربها. طعمه مر شوية، فممكن تزود معلقة عسل.'],
                ['slug' => 'tongkat-powder', 'cat' => 'tongkat', 'name' => 'تونكات بودر', 'kg' => 5000, 'img' => 'tongkat-powder.jpg', 'from' => 'tongkat',
                    'desc' => 'جذر تونكات علي مطحون ناعم. أسهل من الشرايح لأنه مش محتاج غلي، وتقدر تتحكم في الكمية بالظبط.',
                    'benefits' => ['جذر تونكات مطحون ناعم', 'مش محتاج غلي', 'يتضاف للمشروبات والعصاير', 'تتحكم في الكمية بالظبط'],
                    'how' => 'ربع معلقة صغيرة على مشروب دافي أو عصير. طعمه مر، فبيتظبط مع العسل أو العصير.'],
                ['slug' => 'goat-weed-leaf', 'cat' => 'herbs', 'name' => 'عشبة العنزة ورق', 'kg' => 3900, 'img' => 'goat-weed-leaf.jpg', 'from' => 'horny-goat-weed',
                    'desc' => 'أوراق عشبة العنزة (الإبيميديوم) مجففة طبيعي، من النباتات المعروفة في الطب الصيني التقليدي من مئات السنين، وبتتعمل شاي أعشاب.',
                    'benefits' => ['أوراق مجففة كاملة', 'معروفة في الطب الصيني التقليدي', 'بتتعمل شاي أعشاب', 'متغلفة نضيف'],
                    'how' => 'معلقة صغيرة ورق في كوباية مية سخنة، غطّيها 7 دقايق وصفّيها.'],
                ['slug' => 'goat-weed-powder', 'cat' => 'herbs', 'name' => 'عشبة العنزة بودر', 'kg' => 4000, 'img' => 'goat-weed-powder.jpg', 'from' => 'horny-goat-weed',
                    'desc' => 'ورق عشبة العنزة مطحون ناعم، أسهل في الاستخدام من الورق ومش محتاج تصفية.',
                    'benefits' => ['ورق عشبة العنزة مطحون ناعم', 'أسهل في الاستخدام من الورق', 'يتضاف للمشروبات والسموزي', 'مش محتاج تصفية'],
                    'how' => 'ربع لنص معلقة صغيرة على مشروب دافي أو سموزي، وقلّب كويس.'],
                ['slug' => 'maca', 'cat' => 'superfood', 'name' => 'ماكا', 'kg' => 3500, 'img' => 'maca.jpg', 'from' => 'maca',
                    'desc' => 'الماكا جذر بيتزرع على ارتفاعات عالية جدًا في جبال الأنديز في بيرو، ومن أشهر السوبر فود في العالم. طعمها خفيف قريب من المكسرات.',
                    'benefits' => ['جذر من جبال الأنديز في بيرو', 'طعم خفيف قريب من المكسرات', 'بتتضاف للعصاير والسموزي والشوفان', 'من أشهر السوبر فود في العالم'],
                    'how' => 'معلقة صغيرة على سموزي أو لبن أو شوفان الصبح.'],
                ['slug' => 'barberry', 'cat' => 'superfood', 'name' => 'بربرين (توت جوجي)', 'kg' => 3000, 'per100' => 500, 'img' => 'barberry.jpg', 'from' => 'goji',
                    'desc' => 'توت جوجي أحمر مجفف طبيعي، طعمه حلو خفيف. سناك سريع، أو تحطه على الفطار، أو تنقعه وتعمله مشروب.',
                    'benefits' => ['توت أحمر مجفف طبيعي', 'سناك خفيف تاخده معاك', 'يتحط على الزبادي والشوفان', 'يتنقع ويتعمل مشروب'],
                    'how' => 'معلقة كبيرة في اليوم، سناك أو على الفطار، أو انقعها في مية دافية 10 دقايق.'],
                ['slug' => 'blue-tea', 'cat' => 'tea', 'name' => 'شاي أزرق', 'kg' => 3600, 'img' => 'blue-tea.jpg', 'from' => 'butterfly-pea',
                    'desc' => 'زهور الفراشة الزرقاء (Butterfly Pea) مجففة. بتدي المشروب لون أزرق طبيعي، ولو زودت نقطة ليمون اللون يقلب بنفسجي.',
                    'benefits' => ['لون أزرق طبيعي من غير أي ألوان صناعية', 'نقطة ليمون واللون يقلب بنفسجي', 'طعم خفيف', 'يتشرب سخن أو ساقع'],
                    'how' => '5 زهرات في كوباية مية سخنة 5 دقايق. للمشروب الساقع: اعمله مركّز وزوّد تلج، وجرّب نقطة ليمون.'],
                ['slug' => 'jasmine-balls', 'cat' => 'tea', 'name' => 'ياسمين كورة', 'kg' => 3900, 'img' => 'jasmine-balls.jpg', 'from' => 'jasmine',
                    'desc' => 'كور ياسمين ملفوفة باليد، بتتفتح في المية السخنة وتطلع ريحة ياسمين طبيعية. مشروب هادي وهدية شيك.',
                    'benefits' => ['الكورة بتتفتح في الكوباية', 'ريحة ياسمين طبيعية', 'الكورة تتعمل أكتر من مرة', 'هدية شيك لحد بتحبه'],
                    'how' => '2 لـ 3 كور في كوباية مية سخنة (مش مغلية) 3 دقايق. تقدر تعيد عليها مية تاني.'],
                ['slug' => 'damask-rose', 'cat' => 'tea', 'name' => 'ورد محمدي', 'kg' => 2300, 'img' => 'damask-rose.jpg', 'from' => 'rose',
                    'desc' => 'براعم ورد محمدي (الورد الدمشقي) مجففة كاملة، ريحتها قوية وطبيعية. تتشرب لوحدها أو مع الشاي.',
                    'benefits' => ['براعم ورد كاملة مجففة طبيعي', 'ريحة ورد قوية', 'تتشرب لوحدها أو مع الشاي', 'شكلها حلو في الكوباية'],
                    'how' => 'معلقة صغيرة براعم في مية سخنة 5 دقايق. ممكن تزود عسل أو تحطها مع الشاي الأخضر.'],
                ['slug' => 'matcha-premium', 'cat' => 'tea', 'name' => 'ماتشا بريميوم', 'kg' => 4000, 'per100' => 400, 'img' => 'matcha.jpg', 'from' => 'matcha',
                    'desc' => 'ماتشا بريميوم: أوراق شاي أخضر مطحونة ناعم جدًا، لونها أخضر زاهي وطعمها ناعم. الكيس 100 جرام بيعمل حوالي 50 كوباية.',
                    'benefits' => ['لون أخضر زاهي وطعم ناعم', 'الكيس 100 جرام بيعمل حوالي 50 كوباية', 'تتعمل لاتيه سخن أو ساقع', 'تدخل في الحلويات والعصاير'],
                    'how' => 'نص معلقة صغيرة (حوالي 2 جرام) على شوية مية سخنة مش مغلية، اخفقها كويس، وكمّل بلبن أو مية.'],
                ['slug' => 'hell-stone-red', 'cat' => 'stones', 'name' => 'حجر جهنم أحمر', 'request' => true, 'unit' => 'السعر بالوحدة — اسأل على واتساب', 'img' => 'hell-stone-red.jpg', 'from' => 'shilajit',
                    'desc' => 'قطع حجر جهنم أحمر طبيعية. السعر بالقطعة وبيختلف حسب الحجم، ابعتلنا على واتساب ونبعتلك صور القطع المتاحة وأسعارها.',
                    'benefits' => ['قطع طبيعية', 'السعر بالقطعة حسب الحجم', 'متغلف ومحفوظ', 'نبعتلك صور القطع المتاحة على واتساب'],
                    'how' => 'اسألنا على واتساب عن طريقة الاستخدام والكمية المناسبة.'],
                ['slug' => 'hell-stone-brown', 'cat' => 'stones', 'name' => 'حجر جهنم بني', 'request' => true, 'unit' => 'السعر بالوحدة — اسأل على واتساب', 'img' => 'hell-stone-brown.jpg', 'from' => 'shilajit',
                    'desc' => 'قطع حجر جهنم بني طبيعية. السعر بالقطعة وبيختلف حسب الحجم، ابعتلنا على واتساب ونبعتلك صور القطع المتاحة وأسعارها.',
                    'benefits' => ['قطع طبيعية', 'السعر بالقطعة حسب الحجم', 'متغلف ومحفوظ', 'نبعتلك صور القطع المتاحة على واتساب'],
                    'how' => 'اسألنا على واتساب عن طريقة الاستخدام والكمية المناسبة.'],
            ];

            $byslug = [];
            foreach ($products as $i => $p) {
                // reuse the old product's video (read BEFORE updating: maca keeps the same slug)
                $src = Product::where('slug', $p['from'])->first();
                $src = $src ? $src->only(['video', 'video_poster']) : [];

                // retail per 100 g = pricePerKg / 10, unless retailPer100g is set (lib/pricing.ts)
                $per100 = ! empty($p['request']) ? null : ($p['per100'] ?? intdiv($p['kg'], 10));

                $product = Product::updateOrCreate(['slug' => $p['slug']], [
                    'category_id' => $cats[$p['cat']]->id,
                    'name' => $p['name'],
                    'subtitle' => $per100 ? 'السعر لـ 100 جرام · قطاعي وجملة' : ($p['unit'] ?? null),
                    'badge' => null,
                    'description' => $p['desc'],
                    'benefits' => $p['benefits'],
                    'how_to_use' => $p['how'],
                    'meta_title' => $p['name'].' | سند',
                    'meta_description' => mb_substr($p['desc'], 0, 155),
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

        // Rich benefits (esp. sexual/vitality) live in ProductBenefitsSeeder so they stay editable in one place.
        $this->call(ProductBenefitsSeeder::class);
    }
}
