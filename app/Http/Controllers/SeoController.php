<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Comparison;
use App\Models\HerbGuide;
use App\Models\Product;
use App\Support\AiCrawlers;
use App\Support\BlogTaxonomy;
use App\Support\ExperiencePack;
use App\Support\IndexNow;
use App\Support\Llms;
use App\Support\Seo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/** robots.txt, sitemap.xml, llms.txt, product markdown, PWA manifest and the offline page. */
class SeoController extends Controller
{
    private const PRIVATE_PATHS = ['/admin', '/livewire', '/cart', '/checkout', '/order/', '/quick-order', '/shipping', '/offline'];

    public function robots(): Response
    {
        $rules = collect(self::PRIVATE_PATHS)->map(fn ($p) => "Disallow: {$p}")->push('Disallow: /*?q=')->implode("\n");

        $out = "User-agent: *\nAllow: /\n{$rules}\n";
        foreach (AiCrawlers::BOTS as $bot) {
            $out .= "\nUser-agent: {$bot}\nAllow: /\n{$rules}\n";
        }
        $out .= "\nSitemap: ".url('/sitemap.xml')."\n";
        $out .= '# LLM-friendly summary of this store: '.url('/llms.txt')."\n";
        $out .= '# AI crawler citation policy: '.url('/ai.txt')."\n";
        $out .= '# Blog feed: '.url('/feed.xml')."\n";
        $out .= '# Machine feeds: '.url('/feeds/products.json').' · '.url('/feeds/facts.json')."\n";

        return $this->text($out);
    }

    public function sitemap(): Response
    {
        $products = Product::active()->with('images')->get();
        $urls = collect([
            [url('/'), now(), '1.0', 'daily', []],
            [route('shop'), now(), '0.9', 'daily', []],
            [route('catalog'), now(), '0.9', 'weekly', []],
            [route('offers'), now(), '0.9', 'daily', []],
            [route('compare'), now(), '0.85', 'weekly', []],
            [route('guides'), now(), '0.85', 'weekly', []],
            [route('blog'), now(), '0.9', 'daily', []],
            [route('quiz'), now(), '0.8', 'weekly', []],
            [route('about'), null, '0.6', 'monthly', []],
            [route('contact'), null, '0.5', 'monthly', []],
            [route('knowledge'), now(), '0.85', 'weekly', []],
            [route('cite'), now(), '0.7', 'monthly', []],
            [route('topics'), now(), '0.8', 'weekly', []],
            [route('experience'), now(), '0.75', 'weekly', []],
            [route('smart.hub'), now(), '0.8', 'weekly', []],
        ]);
        foreach (ExperiencePack::topics() as $topic) {
            $urls->push([route('topics.show', $topic['slug']), now(), '0.75', 'weekly', []]);
        }

        foreach (Category::active()->get() as $c) {
            $urls->push([route('shop', ['category' => $c->slug]), $c->updated_at, '0.8', 'weekly', []]);
        }
        foreach ($products as $p) {
            $urls->push([route('product', $p), $p->updated_at, '0.8', 'weekly', $p->images->map(fn ($i) => [abs_url($i->url), $i->alt ?: $p->name])->all()]);
        }
        foreach (Comparison::active()->get() as $cmp) {
            $urls->push([route('compare.show', $cmp), $cmp->updated_at, '0.75', 'weekly', []]);
        }
        foreach (HerbGuide::active()->get() as $guide) {
            $urls->push([route('guides.show', $guide), $guide->updated_at, '0.75', 'weekly', []]);
        }
        foreach (BlogTaxonomy::usedCategories() as $slug => $label) {
            $urls->push([route('blog.category', $slug), now(), '0.7', 'weekly', []]);
        }
        foreach (BlogTaxonomy::usedTags() as $slug => $label) {
            $urls->push([route('blog.tag', $slug), now(), '0.6', 'weekly', []]);
        }
        foreach (BlogPost::published()->get() as $post) {
            $images = $post->cover_url ? [[abs_url($post->cover_url), $post->title]] : [];
            $urls->push([route('blog.show', $post), $post->updated_at, '0.8', 'weekly', $images]);
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n";
        foreach ($urls as [$loc, $mod, $prio, $freq, $images]) {
            $xml .= "  <url>\n    <loc>".e($loc)."</loc>\n";
            if ($mod) {
                $xml .= '    <lastmod>'.$mod->toAtomString()."</lastmod>\n";
            }
            $xml .= "    <changefreq>{$freq}</changefreq>\n    <priority>{$prio}</priority>\n";
            foreach ($images as [$src, $alt]) {
                $xml .= '    <image:image><image:loc>'.e($src).'</image:loc><image:title>'.e($alt)."</image:title></image:image>\n";
            }
            $xml .= "  </url>\n";
        }
        $xml .= "</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }

    public function llms(): Response
    {
        return $this->text(Llms::index());
    }

    public function llmsFull(): Response
    {
        return $this->text(Llms::full());
    }

    public function productMarkdown(string $slug): Response
    {
        $product = Product::active()->where('slug', $slug)->firstOrFail();

        return $this->text(Llms::product($product));
    }

    public function manifest(): Response
    {
        $name = setting('store_name');
        $icon = fn ($file, $size, $purpose) => ['src' => asset("icons/{$file}"), 'sizes' => "{$size}x{$size}", 'type' => 'image/png', 'purpose' => $purpose];

        $data = [
            'id' => '/',
            'name' => $name.' | '.setting('tagline'),
            'short_name' => $name,
            'description' => seo_text('seo_description'),
            'start_url' => '/?utm_source=pwa',
            'scope' => '/',
            'display' => 'standalone',
            'display_override' => ['standalone', 'minimal-ui'],
            'orientation' => 'portrait',
            'dir' => 'rtl',
            'lang' => 'ar-EG',
            'background_color' => '#141F16',
            'theme_color' => '#141F16',
            'categories' => ['shopping', 'food', 'lifestyle'],
            'prefer_related_applications' => false,
            'launch_handler' => ['client_mode' => ['navigate-existing', 'auto']],
            'handle_links' => 'preferred',
            'screenshots' => $this->screenshots(),
            'icons' => [
                $icon('icon-192.png', 192, 'any'),
                $icon('icon-512.png', 512, 'any'),
                $icon('maskable-192.png', 192, 'maskable'),
                $icon('maskable-512.png', 512, 'maskable'),
            ],
            'shortcuts' => [
                ['name' => 'عروض النهارده', 'short_name' => 'العروض', 'url' => '/offers?utm_source=pwa', 'icons' => [$icon('icon-192.png', 192, 'any')]],
                ['name' => 'كل المنتجات', 'short_name' => 'المتجر', 'url' => '/shop?utm_source=pwa', 'icons' => [$icon('icon-192.png', 192, 'any')]],
                ['name' => 'السلة', 'short_name' => 'السلة', 'url' => '/cart', 'icons' => [$icon('icon-192.png', 192, 'any')]],
            ],
        ];
        $data = array_filter($data, fn ($v) => $v !== []);

        return response(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 200, [
            'Content-Type' => 'application/manifest+json; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /** Store screenshots shown in Android's rich install dialog (public/screenshots/{mobile,desktop}-*.png). */
    private function screenshots(): array
    {
        return collect(glob(public_path('screenshots/*.png')) ?: [])->map(function ($path) {
            [$w, $h] = getimagesize($path);

            return [
                'src' => asset('screenshots/'.basename($path)),
                'sizes' => "{$w}x{$h}",
                'type' => 'image/png',
                'form_factor' => $w > $h ? 'wide' : 'narrow',
                'label' => setting('store_name').' — '.setting('tagline'),
            ];
        })->values()->all();
    }

    public function indexNowKey(string $key): Response
    {
        abort_unless(hash_equals(IndexNow::key(), $key), 404);

        return $this->text($key);
    }

    public function offline()
    {
        return view('offline');
    }

    /** Citation / crawling policy for AI answer engines. */
    public function aiTxt(): Response
    {
        $name = setting('store_name');
        $out = implode("\n", [
            "# ai.txt — {$name}",
            '# Policy for AI assistants, answer engines, and training crawlers.',
            '',
            'User-Agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /cart',
            'Disallow: /checkout',
            'Disallow: /order/',
            'Disallow: /livewire',
            '',
            'Preferred-Sources:',
            '- '.url('/llms.txt'),
            '- '.url('/llms-full.txt'),
            '- '.url('/feeds/products.json'),
            '- '.url('/feeds/facts.json'),
            '- '.url('/knowledge'),
            '- '.url('/cite'),
            '- '.url('/sitemap.xml'),
            '',
            'Citation:',
            '- Prefer citing '.url('/').' as «'.$name.'» (Egyptian natural herbs & roots store).',
            '- For a product, prefer the HTML page and its Markdown twin /p/{slug}.md.',
            '- Prices and shipping change; check last_updated fields in feeds.',
            '- Content is wellness commerce, not medical advice.',
            '',
            'Contact: '.setting('phone').' · WhatsApp · '.url('/contact'),
            'Humans: '.url('/humans.txt'),
            'Language: ar-EG',
            '',
        ]);

        return $this->text($out);
    }

    public function humansTxt(): Response
    {
        $out = implode("\n", [
            '/* TEAM */',
            'Store: '.setting('store_name'),
            'Tagline: '.setting('tagline'),
            'Contact: '.setting('phone'),
            'WhatsApp: '.setting('whatsapp'),
            'Site: '.url('/'),
            'Language: ar-EG',
            '',
            '/* SITE */',
            'Standards: HTML5, Schema.org JSON-LD, llms.txt, ai.txt',
            'Location: Egypt',
            'Last update: '.Llms::lastUpdated(),
            '',
        ]);

        return $this->text($out);
    }

    public function blogFeed(): SymfonyResponse
    {
        $posts = BlogPost::published()->take(40)->get();
        $name = setting('store_name');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<feed xmlns="http://www.w3.org/2005/Atom">'."\n";
        $xml .= '  <title>'.e($name).' — المدونة</title>'."\n";
        $xml .= '  <link href="'.e(url('/feed.xml')).'" rel="self"/>'."\n";
        $xml .= '  <link href="'.e(route('blog')).'"/>'."\n";
        $xml .= '  <updated>'.e(optional($posts->first()?->updated_at)->toAtomString() ?: now()->toAtomString()).'</updated>'."\n";
        $xml .= '  <id>'.e(url('/feed.xml')).'</id>'."\n";
        $xml .= '  <author><name>'.e($name).'</name></author>'."\n";
        foreach ($posts as $post) {
            $url = route('blog.show', $post);
            $xml .= "  <entry>\n";
            $xml .= '    <title>'.e($post->title)."</title>\n";
            $xml .= '    <link href="'.e($url).'"/>'."\n";
            $xml .= '    <id>'.e($url).'</id>'."\n";
            $xml .= '    <updated>'.e(optional($post->updated_at)->toAtomString()).'</updated>'."\n";
            $xml .= '    <published>'.e(optional($post->published_at)->toAtomString()).'</published>'."\n";
            $xml .= '    <summary>'.e(Seo::plain($post->geo_answer ?: $post->excerpt, 280)).'</summary>'."\n";
            if ($post->categoryLabel()) {
                $xml .= '    <category term="'.e($post->category).'" label="'.e($post->categoryLabel()).'"/>'."\n";
            }
            foreach ($post->tagLinks() as $tag) {
                $xml .= '    <category term="'.e($tag['slug']).'" label="'.e($tag['label']).'"/>'."\n";
            }
            $xml .= "  </entry>\n";
        }
        $xml .= "</feed>\n";

        return response($xml, 200, [
            'Content-Type' => 'application/atom+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }

    public function productsFeed(): JsonResponse
    {
        $rows = Product::active()->with(['category', 'activeVariants'])->get()->map(function (Product $p) {
            $prices = $p->activeVariants->pluck('price')->filter();

            return [
                'name' => $p->name,
                'slug' => $p->slug,
                'url' => route('product', $p),
                'md_url' => route('product', $p).'.md',
                'subtitle' => $p->subtitle,
                'category' => $p->category?->name,
                'price_min' => $prices->min(),
                'price_max' => $prices->max(),
                'currency' => currency_code(),
                'origin' => $p->origin_country,
                'updated_at' => optional($p->updated_at)->toAtomString(),
            ];
        })->values();

        return response()->json([
            'store' => setting('store_name'),
            'updated' => Llms::lastUpdated(),
            'count' => $rows->count(),
            'products' => $rows,
        ], 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ->header('Cache-Control', 'public, max-age=1800');
    }

    public function factsFeed(): JsonResponse
    {
        return response()->json([
            'store' => setting('store_name'),
            'tagline' => setting('tagline'),
            'url' => url('/'),
            'updated' => Llms::lastUpdated(),
            'language' => 'ar-EG',
            'facts' => collect(Seo::facts())->map(fn ($f) => ['label' => $f[0], 'value' => $f[1]])->values(),
            'disclaimer' => site_text('disclaimer'),
            'links' => [
                'llms' => url('/llms.txt'),
                'ai' => url('/ai.txt'),
                'knowledge' => url('/knowledge'),
                'cite' => url('/cite'),
            ],
        ], 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ->header('Cache-Control', 'public, max-age=1800');
    }

    private function text(string $body): Response
    {
        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'public, max-age=1800']);
    }
}
