<?php

namespace App\Support;

use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Governorate;
use App\Models\Product;
use App\Models\Variant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Plain-text / markdown versions of the store for AI answer engines (llms.txt standard).
 * Generated from the live catalogue, so it never goes stale.
 */
class Llms
{
    /** @return Collection<int, Product> */
    private static function products(): Collection
    {
        return Product::active()->with(['category', 'activeVariants', 'images'])->get();
    }

    private static function priceLine(Product $p): string
    {
        $prices = $p->activeVariants->pluck('price')->filter();

        if ($prices->isEmpty()) {
            return 'السعر: اسأل على واتساب';
        }

        return $prices->min() === $prices->max()
            ? 'السعر: '.egp($prices->min())
            : 'السعر: من '.egp($prices->min()).' إلى '.egp($prices->max());
    }

    private static function facts(): string
    {
        return collect(Seo::facts())->map(fn ($f) => "- {$f[0]}: {$f[1]}.")
            ->push('- ملحوظة: '.site_text('disclaimer'))
            ->implode("\n");
    }

    /** Newest product / variant change, so answer engines can tell how fresh the prices are. */
    public static function lastUpdated(): string
    {
        $at = collect([Product::max('updated_at'), Variant::max('updated_at')])->filter()->max();

        return $at ? Carbon::parse($at)->toDateString() : now()->toDateString();
    }

    public static function index(): string
    {
        $name = setting('store_name');
        $out = ["# {$name} — ".setting('tagline'), '', '> '.Seo::plain(seo_text('seo_description'), 300), ''];
        $out[] = "{$name} متجر إلكتروني مصري متخصص في الجذور والأعشاب والنباتات الطبيعية.";
        $out[] = 'آخر تحديث للأسعار والمنتجات: '.self::lastUpdated();
        $out[] = '';
        $out[] = '## معلومات سريعة';
        $out[] = self::facts();
        $out[] = '';
        $out[] = '## صفحات المتجر';
        $out[] = '- ['.'الرئيسية]('.url('/').'): الصفحة الرئيسية والعروض والأكثر طلبًا';
        $out[] = '- [كل المنتجات]('.route('shop').'): متجر المنتجات كامل';
        $out[] = '- [كتالوج للمشاركة]('.route('catalog').'): كتالوج بصري بكل منتج: تفاصيل وفوايد وطريقة استخدام، مناسب للمشاركة والطباعة';
        $out[] = '- [العروض]('.route('offers').'): العروض الحالية والأسعار';
        $out[] = '- [من نحن]('.route('about').'): مين هو المتجر، الدفع والشحن والاسترجاع، والأقسام والأسعار';
        $out[] = '- [تواصل والأسئلة الشائعة]('.route('contact').'): التليفون وواتساب والأسئلة المتكررة';
        $out[] = '- [المدونة]('.route('blog').'): مقالات عن فوائد المنتجات وطرق الاستخدام، مع إجابة مباشرة وحقائق قابلة للاقتباس';
        $out[] = '- [مركز المعرفة]('.route('knowledge').'): حقائق المتجر وخط الخبرة والمحاور والقاموس';
        $out[] = '- [محاور المواضيع]('.route('topics').'): طاقة، هضم، مناعة، هدوء، عناية رجالي/نسائي';
        $out[] = '- [اقتباس المتجر]('.route('cite').'): صيغة استشهاد جاهزة للمقالات والمساعدين الذكيين';
        $out[] = '- [تجربة سند]('.route('experience').'): فهرس '.ExperiencePack::count().' ميزة (UX، GEO، شفافية أعشاب، بطاقة هوية المنتج)';
        $out[] = '- [ai.txt]('.url('/ai.txt').'): سياسة الزحف والاقتباس لمحركات الذكاء';
        $out[] = '- [humans.txt]('.url('/humans.txt').'): جهة اتصال بشرية';
        $out[] = '- [تغذية المدونة Atom]('.url('/feed.xml').')';
        $out[] = '- [تغذية المنتجات JSON]('.url('/feeds/products.json').')';
        $out[] = '- [تغذية الحقائق JSON]('.url('/feeds/facts.json').')';
        $out[] = '';

        $blogCats = BlogTaxonomy::usedCategories();
        if ($blogCats !== []) {
            $out[] = '## تصنيفات المدونة';
            foreach ($blogCats as $slug => $label) {
                $out[] = "- [{$label}](".route('blog.category', $slug).')';
            }
            $out[] = '';
        }

        $posts = BlogPost::published()->take(10)->get();
        if ($posts->isNotEmpty()) {
            $out[] = '## أحدث مقالات المدونة';
            foreach ($posts as $post) {
                $line = "- [{$post->title}](".route('blog.show', $post).'): '.Seo::plain($post->geo_answer ?: $post->excerpt, 160);
                if ($post->categoryLabel()) {
                    $line .= ' — التصنيف: '.$post->categoryLabel();
                }
                $out[] = $line;
            }
            $out[] = '';
        }

        $cats = Category::active()->get();
        if ($cats->isNotEmpty()) {
            $out[] = '## الأقسام';
            foreach ($cats as $c) {
                $out[] = "- [{$c->name}](".route('shop', ['category' => $c->slug]).')';
            }
            $out[] = '';
        }

        $out[] = '## المنتجات';
        foreach (self::products() as $p) {
            $out[] = "- [{$p->name}](".route('product', $p).'.md): '.($p->subtitle ? $p->subtitle.'. ' : '').self::priceLine($p);
        }
        $out[] = '';
        $out[] = '## تفاصيل أكتر';
        $out[] = '- ['.'النسخة الكاملة (كل المنتجات والأسعار والتوصيل والأسئلة)]('.url('/llms-full.txt').')';
        $out[] = '- [Sitemap]('.url('/sitemap.xml').')';

        return implode("\n", $out)."\n";
    }

    public static function full(): string
    {
        $name = setting('store_name');
        $out = [rtrim(self::index()), '', '---', '', "# كتالوج {$name} الكامل", ''];

        foreach (self::products() as $p) {
            $out[] = self::productBlock($p, 2);
            $out[] = '';
        }

        $offers = Variant::offers()->with('product')->get();
        if ($offers->isNotEmpty()) {
            $out[] = '## العروض الحالية';
            foreach ($offers as $v) {
                $out[] = '- '.$v->label.': '.egp($v->price).($v->old_price ? ' بدل '.egp($v->old_price) : '').($v->note ? ' ('.$v->note.')' : '').($v->free_shipping ? ' — شحن مجاني' : '').($v->offer_ends_at ? ' — لحد '.$v->offer_ends_at->toDateString() : '');
            }
            $out[] = '';
        }

        $gov = Governorate::active()->get();
        if ($gov->isNotEmpty()) {
            $out[] = '## الشحن حسب المحافظة';
            foreach ($gov as $g) {
                $out[] = "- {$g->name}: ".($g->shipping_fee ? egp($g->shipping_fee) : 'مجاني').($g->delivery_time ? " — التوصيل خلال {$g->delivery_time}" : '');
            }
            if ($min = setting('free_shipping_over')) {
                $out[] = '- شحن مجاني للطلبات فوق '.egp((int) shop_amount((int) $min));
            }
            $out[] = '';
        }

        $faq = store_faq();
        if ($faq->isNotEmpty()) {
            $out[] = '## الأسئلة الشائعة';
            foreach ($faq as $f) {
                $out[] = "### {$f['q']}";
                $out[] = $f['a'];
                $out[] = '';
            }
        }

        return implode("\n", $out)."\n";
    }

    /** One product as markdown. $level = heading level of the product title. */
    public static function productBlock(Product $p, int $level = 1): string
    {
        $h = str_repeat('#', $level);
        $h2 = str_repeat('#', $level + 1);
        $out = ["{$h} {$p->name}", ''];

        if ($p->subtitle) {
            $out[] = '> '.$p->subtitle;
            $out[] = '';
        }
        if ($p->category) {
            $out[] = 'القسم: '.$p->category->name;
        }
        $out[] = 'الرابط: '.route('product', $p);
        $out[] = '';

        if ($p->description) {
            $out[] = Seo::plain($p->description, 1200);
            $out[] = '';
        }

        if ($p->activeVariants->isNotEmpty()) {
            $out[] = "{$h2} الأحجام والأسعار";
            foreach ($p->activeVariants as $v) {
                $out[] = '- '.$v->name.($v->note ? " ({$v->note})" : '').': '.egp($v->price).($v->old_price ? ' بدل '.egp($v->old_price) : '').($v->free_shipping ? ' — شحن مجاني' : '');
            }
            $out[] = '';
        }

        if ($p->benefits) {
            $out[] = "{$h2} المميزات";
            foreach ($p->benefits as $b) {
                $out[] = '- '.$b;
            }
            $out[] = '';
        }

        if ($p->how_to_use) {
            $out[] = "{$h2} طريقة الاستخدام";
            $out[] = Seo::plain($p->how_to_use, 600);
            $out[] = '';
        }

        $reviews = $p->approvedReviews()->get();
        if ($reviews->isNotEmpty()) {
            $out[] = "{$h2} التقييمات";
            $out[] = 'متوسط التقييم '.round($reviews->avg('rating'), 1).' من 5 ('.$reviews->count().' تقييم من عملاء حقيقيين).';
            $out[] = '';
        }

        return implode("\n", $out);
    }

    public static function product(Product $p): string
    {
        $p->loadMissing(['category', 'activeVariants']);
        $out = [self::productBlock($p, 1), '## الطلب والتوصيل', self::facts(), ''];

        $faq = Seo::productFaq($p);
        $out[] = '## أسئلة عن '.$p->name;
        foreach ($faq as $f) {
            $out[] = "### {$f['q']}";
            $out[] = $f['a'];
            $out[] = '';
        }

        return implode("\n", $out);
    }
}
