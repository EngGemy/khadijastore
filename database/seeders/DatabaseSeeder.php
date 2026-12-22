<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Governorate;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Sanad's real catalogue. Prices left null are «اسأل عن السعر» until you set them in the dashboard.
 * No reviews are seeded: add real customer reviews from the dashboard.
 */
class DatabaseSeeder extends Seeder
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

        return $dest; // stored on the public disk → media_url() resolves it
    }

    public function run(): void
    {
        $cats = collect([
            ['men', 'طاقة الرجالة', 'products/ginseng.jpg'],
            ['bee', 'منتجات النحل', 'products/propolis.jpg'],
            ['drinks', 'مشروبات طبيعية', 'products/matcha.jpg'],
            ['women', 'للستات', 'products/goji.jpg'],
        ])->mapWithKeys(fn ($c, $i) => [$c[0] => Category::updateOrCreate(['slug' => $c[0]], ['name' => $c[1], 'image' => $this->media($c[2]), 'sort' => $i])]);

        $products = [
            ['ginseng', 'men', 'جينسنج أحمر 12 سنة', 'جذور كاملة · 200 جرام', 'الأكثر مبيعًا', ['ginseng.jpg', 'hero.jpg'], 'ginseng',
                ['جذر جينسنج أحمر عمره 12 سنة', 'من أشهر الجذور في الطب التقليدي الآسيوي', 'جذور كاملة مش بودرة، تشوفها بعينك', 'متغلف نضيف ومحفوظ من الرطوبة'],
                'قطّع شريحة رفيعة واغليها في مية 5 دقايق واشربها زي الشاي، أو امضغ الشريحة على مهلك.',
                [['200 جرام', 1199, null, 'جذور كاملة', false], ['عرض القوة', 1350, 1800, '200 جرام جنسنج + 50 جرام تونكات علي', true], ['العرض الكبير جدًا', 2200, 3000, '300 جرام جنسنج + 100 جرام تونكات علي', true]]],
            ['propolis', 'bee', 'بروبوليس طبيعي', 'العكبر · درع النحل · 200 جرام', 'جديد', ['propolis.jpg', 'propolis-powder.jpg'], 'propolis',
                ['الصمغ اللي النحل بيقفل بيه الخلية علشان يحميها', 'فيه أكتر من 300 مركب طبيعي', 'غني بالفلافونويد، ومضاد أكسدة طبيعي', 'مستخدم من آلاف السنين'],
                null, [['200 جرام', 1600, 2400, 'الجرام بـ 8 جنيه بس · لفترة محدودة', true]], true],
            ['tongkat', 'men', 'تونكات علي', 'شرائح الجذر الأصلي', null, ['tongkat.jpg'], 'tongkat',
                ['شرائح من الجذر الأصلي', 'معروف باسم الجينسنج الماليزي', 'بيتغلي ويتشرب زي الشاي', 'بيكمل مع الجينسنج في عرض القوة'],
                'اغلي شريحة في كوباية مية 10 دقايق، وصفّيها واشربها.', [['العبوة', null, null, null, false]]],
            ['matcha', 'drinks', 'ماتشا', 'بودرة شاي أخضر ناعمة', null, ['matcha.jpg'], 'matcha',
                ['بودرة شاي أخضر مطحونة ناعم جدًا', 'لونها أخضر زاهي وطعمها مميز', 'تتعمل لاتيه سخن أو ساقع', 'تدخل في الحلويات والعصاير'],
                'نص معلقة صغيرة على شوية مية سخنة (مش مغلية)، اخفقها كويس، وكمل بلبن أو مية.',
                [['كيس', 400, null, null, false], ['كيسين', 700, null, 'وفّر 100 جنيه', true], ['3 أكياس', null, null, 'والتوصيل مجاني', false, true]]],
            ['goji', 'women', 'توت الجوجي', 'مجفف طبيعي', null, ['goji.jpg', 'goji-bowl.jpg'], 'goji',
                ['توت أحمر مجفف طبيعي', 'سناك خفيف تاخده معاك', 'يتحط على الزبادي والشوفان', 'يتنقع ويتعمل مشروب'], 'معلقة كبيرة في اليوم، سناك أو على الفطار.', [['العبوة', null, null, null, false]]],
            ['maca', 'women', 'ماكا', 'جذر من جبال الأنديز', null, ['maca.jpg'], 'maca',
                ['جذر بيتزرع على ارتفاعات عالية في الأنديز', 'بيتضاف للعصاير والسموزي', 'طعمه خفيف قريب من المكسرات', 'متغلف نضيف'], null, [['العبوة', null, null, null, false]]],
            ['shilajit', 'men', 'حجر جهنم (شيلاجيت)', 'راتنج طبيعي من صخور الجبال', null, ['hagar.jpg'], 'hagar',
                ['راتنج بيطلع من بين صخور الجبال', 'قطعة صلبة بتدوب في المية الدافية', 'مستخدم في الطب التقليدي من زمان', 'متغلف ومحفوظ'], 'قطعة صغيرة قد حبة الرز تدوبها في كوباية مية دافية.', [['العبوة', null, null, null, false]]],
            ['butterfly-pea', 'drinks', 'شاي الفراشة الزرقاء', 'زهور مجففة', null, ['blue.jpg'], 'blue',
                ['زهور بتدي الشاي لون أزرق طبيعي', 'نقطة ليمون وتقلب بنفسجي', 'من غير أي ألوان صناعية', 'مشروب سخن أو ساقع'], '5 زهرات في كوباية مية سخنة 5 دقايق، وزود ليمون لو عايز تشوف اللون بيتغير.', [['العبوة', null, null, null, false]]],
            ['rose', 'drinks', 'براعم الورد', 'ورد بلدي مجفف', null, ['rose.jpg'], 'rose',
                ['براعم ورد مجففة كاملة', 'شاي بريحة الورد', 'ينفع مع الشاي الأخضر أو لوحده', 'شكلها حلو في الكوباية'], 'معلقة صغيرة براعم في مية سخنة 5 دقايق.', [['العبوة', null, null, null, false]]],
            ['jasmine', 'drinks', 'كور الياسمين', 'شاي بيتفتح في الكوباية', null, ['jasmine.jpg'], 'jasmine',
                ['كورة بتتفتح وردة في المية السخنة', 'ريحة ياسمين طبيعية', 'هدية شيك لحد بتحبه', 'الكورة تتعمل أكتر من مرة'], 'كورة واحدة في كوباية إزاز ومية سخنة، واستنى تتفتح.', [['العبوة', null, null, null, false]]],
            ['horny-goat-weed', 'men', 'عشبة العنزة', 'أوراق مجففة', null, ['anza.jpg'], 'anza',
                ['أوراق عشبة مجففة', 'حكايتها عمرها آلاف السنين', 'بتتعمل شاي', 'متغلفة نضيف'], 'معلقة صغيرة في مية سخنة 7 دقايق.', [['العبوة', null, null, null, false]]],
        ];

        foreach ($products as $i => $p) {
            [$slug, $cat, $name, $sub, $badge, $imgs, $vid, $benefits, $how, $variants] = $p;
            $product = Product::updateOrCreate(['slug' => $slug], [
                'category_id' => $cats[$cat]->id, 'name' => $name, 'subtitle' => $sub, 'badge' => $badge,
                'benefits' => $benefits, 'how_to_use' => $how, 'sort' => $i,
                'video' => $this->media("videos/{$vid}.mp4"), 'video_poster' => $this->media("videos/{$vid}.jpg"),
                'is_featured' => $p[10] ?? false, 'is_active' => true,
            ]);
            $product->images()->delete();
            foreach ($imgs as $k => $img) {
                if ($path = $this->media("products/{$img}")) {
                    $product->images()->create(['path' => $path, 'alt' => $name, 'sort' => $k]);
                }
            }
            $product->variants()->delete();
            foreach ($variants as $k => $v) {
                $product->variants()->create([
                    'name' => $v[0], 'price' => $v[1], 'old_price' => $v[2], 'note' => $v[3], 'is_offer' => $v[4],
                    'free_shipping' => $v[5] ?? false, 'sort' => $k,
                ]);
            }
        }

        // shipping fee 0 until you set the real prices in «الشحن والمحافظات»
        $govs = ['القاهرة', 'الجيزة', 'الإسكندرية', 'القليوبية', 'الشرقية', 'الدقهلية', 'الغربية', 'المنوفية', 'البحيرة', 'كفر الشيخ', 'دمياط', 'بورسعيد', 'الإسماعيلية', 'السويس', 'الفيوم', 'بني سويف', 'المنيا', 'أسيوط', 'سوهاج', 'قنا', 'الأقصر', 'أسوان', 'البحر الأحمر', 'الوادي الجديد', 'مطروح', 'شمال سيناء', 'جنوب سيناء'];
        foreach ($govs as $i => $g) {
            Governorate::updateOrCreate(
                ['name' => $g],
                ['sort' => $i, 'is_active' => true, 'delivery_time' => '2-4 أيام']
            );
        }

        Setting::put([
            'hero_image' => $this->media('products/hero.jpg'),
            'hero_video' => $this->media('videos/power.mp4'),
            'brand_video' => $this->media('videos/dori.mp4'),
        ]);

        $this->call(WellnessCommerceSeeder::class);
        $this->call(ProductBenefitsSeeder::class);
        $this->call(GeminiProductContentSeeder::class);
        $this->call(ProductDoseSeeder::class);
        $this->call(SexualVitalityBlogSeeder::class);
        $this->call(BlogPolishSeeder::class);
    }
}
