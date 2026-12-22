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
                    'desc' => 'جذور جينسنج أحمر كوري كاملة تشوفها بعينك — كلاسيك الطب الكوري والصيني لدعم الحيوية الرجالية والطاقة والتحمل. طعم قوي وريحة جذور طبيعية؛ أساس عروض القدرة وباقات العريس. قطاعي من 100 جرام وجملة بالكيلو.',
                    'benefits' => ['جذور كاملة مش بودرة، تشوف جودتها بعينك', 'من أشهر الجذور في الطب الكوري والصيني التقليدي', 'طعم قوي وريحة جذور طبيعية', 'متغلف نضيف ومحفوظ من الرطوبة'],
                    'how' => 'قطّع شريحة رفيعة واغليها 5–10 دقايق كشاي يومي، أو امضغها على مهلك. روتين أسابيع أقوى من جرعة واحدة. احفظه ناشف بعيد عن الشمس.'],
                ['slug' => 'ginseng-dry', 'cat' => 'ginseng', 'name' => 'جينسنج ناشف (على الطحن)', 'kg' => 8000, 'img' => 'ginseng-dry.jpg', 'from' => 'ginseng',
                    'desc' => 'جذور جينسنج ناشفة جاهزة للطحن أو الغلي — نفس عيلة الجينسنج الأحمر بتخزين أطول. اطحن على قد يومك فتفضل البودرة طازة، أو اغلي شرايح لروتين قدرة وطاقة يومي.',
                    'benefits' => ['جذور ناشفة تمامًا وجاهزة للطحن', 'تطحن على قد احتياجك فتفضل طازة', 'تنفع للغلي أو للطحن', 'مناسبة للعطارين والكميات الكبيرة'],
                    'how' => 'اطحن كمية يوم أو يومين، وخد ربع لنص معلقة صغيرة على مشروب دافي، أو اغلي قطعة صغيرة 10 دقايق.'],
                ['slug' => 'ginseng-powder', 'cat' => 'ginseng', 'name' => 'جينسنج بودر بيور', 'kg' => 9000, 'img' => 'ginseng-powder.jpg', 'from' => 'ginseng',
                    'desc' => 'بودرة جينسنج من الجذر فقط — بدون إضافات. أسهل روتين يومي للنشاط الرجالي والطاقة قبل الشغل أو العلاقة أو الجيم، من غير غلي وبجرعة بالمعلقة.',
                    'benefits' => ['جذر جينسنج مطحون 100% من غير إضافات', 'مش محتاجة غلي ولا تحضير', 'بتدوب في المشروبات الدافية والعصاير', 'سهل تقيس الكمية بالمعلقة'],
                    'how' => 'ربع لنص معلقة صغيرة على مية دافية أو لبن أو عصير يوميًا. اقفل العبوة كويس بعد كل استخدام.'],
                ['slug' => 'tongkat-pebbles', 'cat' => 'tongkat', 'name' => 'تونكات حصى', 'kg' => 3600, 'img' => 'tongkat-pebbles.jpg', 'from' => 'tongkat',
                    'desc' => 'شرائح جذر تونكات علي (Eurycoma longifolia) من جنوب شرق آسيا — «الجينسنج الماليزي». الأشهر تقليديًا لروتين الرغبة والقدرة والتحمل الحميمي؛ بيتغلي كشاي ويتجمع مع الجينسنج في عرض القوة.',
                    'benefits' => ['شرائح من الجذر الأصلي', 'معروف باسم الجينسنج الماليزي', 'بيتغلي ويتشرب زي الشاي', 'بيتجمع مع الجينسنج في عرض القوة'],
                    'how' => 'اغلي شريحة في كوباية مية 10 دقايق يوميًا، صفّي واشرب. الطعم مر — عسل أو ليمونة بتظبطه. الاستمرار أسابيع أهم من الجرعة الكبيرة.'],
                ['slug' => 'tongkat-powder', 'cat' => 'tongkat', 'name' => 'تونكات بودر', 'kg' => 5000, 'img' => 'tongkat-powder.jpg', 'from' => 'tongkat',
                    'desc' => 'جذر تونكات علي مطحون ناعم — نفس هدف الحصى بجرعة أدق بدون غلي. مناسب لروتين رجالي ثابت حول الرغبة والصلابة والتحمل مع الالتزام اليومي.',
                    'benefits' => ['جذر تونكات مطحون ناعم', 'مش محتاج غلي', 'يتضاف للمشروبات والعصاير', 'تتحكم في الكمية بالظبط'],
                    'how' => 'ربع معلقة صغيرة يوميًا على مشروب دافي أو عصير. المرارة بتتظبط بعسل أو عصير.'],
                ['slug' => 'goat-weed-leaf', 'cat' => 'herbs', 'name' => 'عشبة العنزة ورق', 'kg' => 3900, 'img' => 'goat-weed-leaf.jpg', 'from' => 'horny-goat-weed',
                    'desc' => 'أوراق Epimedium (عشبة العنزة) مجففة — كلاسيك الطب الصيني التقليدي المرتبط بطاقة النشاط الجنسي والرغبة. بتتعمل شاي أعشاب هادي كروتين حيوية رجالية.',
                    'benefits' => ['أوراق مجففة كاملة', 'معروفة في الطب الصيني التقليدي', 'بتتعمل شاي أعشاب', 'متغلفة نضيف'],
                    'how' => 'معلقة صغيرة ورق في مية سخنة، غطّي 5–7 دقايق وصفّي. كوب يومي أو 5 أيام أسبوعيًا لمدة أسبوعين على الأقل.'],
                ['slug' => 'goat-weed-powder', 'cat' => 'herbs', 'name' => 'عشبة العنزة بودر', 'kg' => 4000, 'img' => 'goat-weed-powder.jpg', 'from' => 'horny-goat-weed',
                    'desc' => 'ورق عشبة العنزة مطحون ناعم — بدون تصفية وأسهل في السموزي والمشروب. روتين عملي لدعم الرغبة جنب الجينسنج أو التونكات.',
                    'benefits' => ['ورق عشبة العنزة مطحون ناعم', 'أسهل في الاستخدام من الورق', 'يتضاف للمشروبات والسموزي', 'مش محتاج تصفية'],
                    'how' => 'ربع لنص معلقة صغيرة على مشروب دافي أو سموزي يوميًا، وقلّب كويس.'],
                ['slug' => 'maca', 'cat' => 'superfood', 'name' => 'ماكا', 'kg' => 3500, 'img' => 'maca.jpg', 'from' => 'maca',
                    'desc' => 'جذر الماكا من مرتفعات الأنديز في بيرو — سوبر فود عالمي لطاقة مستقرة ورغبة جنسية مع الاستمرار. طعم خفيف قريب من المكسرات؛ ينفع رجالة وستات في روتين صباحي لطيف.',
                    'benefits' => ['جذر من جبال الأنديز في بيرو', 'طعم خفيف قريب من المكسرات', 'بتتضاف للعصاير والسموزي والشوفان', 'من أشهر السوبر فود في العالم'],
                    'how' => 'معلقة صغيرة يوميًا على سموزي أو لبن أو شوفان الصبح لمدة أسابيع. ابدأ بنص معلقة لو معدتك حسّاسة.'],
                ['slug' => 'barberry', 'cat' => 'superfood', 'name' => 'بربرين (توت جوجي)', 'kg' => 3000, 'per100' => 500, 'img' => 'barberry.jpg', 'from' => 'goji',
                    'desc' => 'توت جوجي أحمر مجفف — سناك عافية غني بمضادات الأكسدة في الاستخدام التقليدي. يدعم الطاقة والمزاج العام اللي بينعكس على حيويتك اليومية والحميمية بشكل غير مباشر.',
                    'benefits' => ['توت أحمر مجفف طبيعي', 'سناك خفيف تاخده معاك', 'يتحط على الزبادي والشوفان', 'يتنقع ويتعمل مشروب'],
                    'how' => 'معلقة كبيرة يوميًا سناك أو على الفطار، أو انقعها في مية دافية 10 دقايق واشرب المنقوع.'],
                ['slug' => 'blue-tea', 'cat' => 'tea', 'name' => 'شاي أزرق', 'kg' => 3600, 'img' => 'blue-tea.jpg', 'from' => 'butterfly-pea',
                    'desc' => 'زهور الفراشة الزرقاء مجففة — لون أزرق طبيعي ومن غير كافيين. طقس استرخاء ومزاج؛ نقطة ليمون تقلب اللون بنفسجي وتفتح جو حميمي هادي بعد روتين الجذور.',
                    'benefits' => ['لون أزرق طبيعي من غير أي ألوان صناعية', 'نقطة ليمون واللون يقلب بنفسجي', 'طعم خفيف', 'يتشرب سخن أو ساقع'],
                    'how' => '5 زهرات في مية سخنة 5 دقايق. للساقع: ركّز المشروب وزوّد تلج ونقطة ليمون.'],
                ['slug' => 'jasmine-balls', 'cat' => 'tea', 'name' => 'ياسمين كورة', 'kg' => 3900, 'img' => 'jasmine-balls.jpg', 'from' => 'jasmine',
                    'desc' => 'كور ياسمين ملفوفة باليد بتتفتح في المية السخنة — ريحة طبيعية وتجربة حسيّة أنيقة. هدية شيك وطقس رومانسي يكمّل روتين القدرة مش بديل عنه.',
                    'benefits' => ['الكورة بتتفتح في الكوباية', 'ريحة ياسمين طبيعية', 'الكورة تتعمل أكتر من مرة', 'هدية شيك لحد بتحبه'],
                    'how' => '2–3 كور في مية سخنة مش مغلية 3 دقايق. تقدر تعيد عليها مية تاني.'],
                ['slug' => 'damask-rose', 'cat' => 'tea', 'name' => 'ورد محمدي', 'kg' => 2300, 'img' => 'damask-rose.jpg', 'from' => 'rose',
                    'desc' => 'براعم ورد محمدي مجففة كاملة — ريحة قوية وتهدئة حواس. تتشرب لوحدها أو مع الشاي؛ تكملة هادية بعد روتين الرجالة وتهيئة مزاج للعلاقة.',
                    'benefits' => ['براعم ورد كاملة مجففة طبيعي', 'ريحة ورد قوية', 'تتشرب لوحدها أو مع الشاي', 'شكلها حلو في الكوباية'],
                    'how' => 'معلقة صغيرة براعم في مية سخنة 5 دقايق. عسل خفيف أو مع الشاي الأخضر.'],
                ['slug' => 'matcha-premium', 'cat' => 'tea', 'name' => 'ماتشا بريميوم', 'kg' => 4000, 'per100' => 400, 'img' => 'matcha.jpg', 'from' => 'matcha',
                    'desc' => 'ماتشا بريميوم: شاي أخضر مطحون ناعم بلون زاهي — طاقة وتركيز أنظف بفضل الكافيين مع الثيانين. مناسب قبل الشغل أو اللقاء؛ الكيس 100 جرام يكفي حوالي 50 كوباية.',
                    'benefits' => ['لون أخضر زاهي وطعم ناعم', 'الكيس 100 جرام بيعمل حوالي 50 كوباية', 'تتعمل لاتيه سخن أو ساقع', 'تدخل في الحلويات والعصاير'],
                    'how' => 'نص معلقة صغيرة (~2 جرام) على مية سخنة مش مغلية، اخفق كويس، وكمّل بلبن أو مية.'],
                ['slug' => 'hell-stone-red', 'cat' => 'stones', 'name' => 'حجر جهنم أحمر', 'request' => true, 'unit' => 'السعر بالوحدة — اسأل على واتساب', 'img' => 'hell-stone-red.jpg', 'from' => 'shilajit',
                    'desc' => 'قطع حجر جهنم أحمر طبيعية (عائلة الشيلاجيت) — خامة كثيفة مرتبطة تقليديًا بالحيوية الرجالية. السعر حسب حجم القطعة؛ ابعت واتساب لصور القطع والتوجيه الآمن قبل الاستخدام.',
                    'benefits' => ['قطع طبيعية', 'السعر بالقطعة حسب الحجم', 'متغلف ومحفوظ', 'نبعتلك صور القطع المتاحة على واتساب'],
                    'how' => 'الكمية حسب حجم القطعة — اسأل واتساب قبل الاستخدام. متكبرش الجرعة من نفسك.'],
                ['slug' => 'hell-stone-brown', 'cat' => 'stones', 'name' => 'حجر جهنم بني', 'request' => true, 'unit' => 'السعر بالوحدة — اسأل على واتساب', 'img' => 'hell-stone-brown.jpg', 'from' => 'shilajit',
                    'desc' => 'قطع حجر جهنم بني طبيعية من نفس عائلة الشيلاجيت — حيوية مركّزة حسب القطعة. تواصل واتساب للصور والسعر وطريقة الإذابة المناسبة.',
                    'benefits' => ['قطع طبيعية', 'السعر بالقطعة حسب الحجم', 'متغلف ومحفوظ', 'نبعتلك صور القطع المتاحة على واتساب'],
                    'how' => 'اسأل واتساب عن طريقة الاستخدام والكمية المناسبة لحجم قطعتك.'],
            ];

            $byslug = [];
            foreach ($products as $i => $p) {
                // reuse the old product's video (read BEFORE updating: maca keeps the same slug)
                $src = Product::where('slug', $p['from'])->first();
                $src = $src ? $src->only(['video', 'video_poster']) : [];

                // retail per 100 g = pricePerKg / 10, unless retailPer100g is set (lib/pricing.ts)
                $per100 = ! empty($p['request']) ? null : ($p['per100'] ?? intdiv($p['kg'], 10));

                $usage = \App\Support\ProductUsage::forSlug($p['slug']);

                $product = Product::updateOrCreate(['slug' => $p['slug']], [
                    'category_id' => $cats[$p['cat']]->id,
                    'name' => $p['name'],
                    'subtitle' => $per100 ? 'السعر لـ 100 جرام · قطاعي وجملة' : ($p['unit'] ?? null),
                    'badge' => null,
                    'description' => $p['desc'],
                    'benefits' => $p['benefits'],
                    'how_to_use' => $usage['how_to_use'] ?: $p['how'],
                    'usage_methods' => $usage['usage_methods'],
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
        $this->call(ProductDoseSeeder::class);
    }
}
