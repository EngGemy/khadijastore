<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Support\BlogTaxonomy;
use App\Support\Seo;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(): View
    {
        return $this->listing(
            BlogPost::published()->paginate(12),
            'مدونة '.setting('store_name').' | فوائد الأعشاب والاستخدام',
            'مقالات عن الجذور والأعشاب في '.setting('store_name').': الفوايد، الفرق بينهم، وطريقة الاستخدام. من غير وعود طبية.',
            'مدونة '.setting('store_name'),
            'مقالات عن الجذور والأعشاب: الفوايد، الفرق بينهم، وطريقة الاستخدام. من غير وعود طبية.',
            route('blog'),
            BlogPost::published()->where('is_featured', true)->first(),
        );
    }

    public function category(string $category): View
    {
        $label = BlogTaxonomy::categoryLabel($category);
        abort_unless($label, 404);

        return $this->listing(
            BlogPost::published()->where('category', $category)->paginate(12),
            'مقالات '.$label.' | مدونة '.setting('store_name'),
            'مقالات تصنيف '.$label.' من مدونة '.setting('store_name').': الاستخدام، الحدود، وطريقة الطلب داخل مصر.',
            $label,
            'مقالات تصنيف '.$label.' مرتبة من الأحدث. كل مقال فيه إجابة مباشرة وحقائق قابلة للاقتباس.',
            route('blog.category', $category),
            null,
            $category,
        );
    }

    public function tag(string $tag): View
    {
        $label = BlogTaxonomy::tagLabel($tag);
        abort_unless($label, 404);

        return $this->listing(
            BlogPost::published()->whereJsonContains('tags', $tag)->paginate(12),
            'مقالات عن '.$label.' | مدونة '.setting('store_name'),
            'مقالات موسومة بـ '.$label.' في مدونة '.setting('store_name').'.',
            'وسم: '.$label,
            'كل المقالات اللي عليها وسم '.$label.'.',
            route('blog.tag', $tag),
            null,
            null,
            $tag,
        );
    }

    public function show(BlogPost $post): View
    {
        abort_unless(
            $post->is_active && $post->published_at && $post->published_at->lte(now()),
            404
        );

        $products = $post->products();
        $related = BlogPost::published()
            ->whereKeyNot($post->id)
            ->when($post->category, fn ($q) => $q->where('category', $post->category))
            ->take(3)
            ->get();
        if ($related->count() < 3) {
            $related = $related->concat(
                BlogPost::published()
                    ->whereKeyNot($post->id)
                    ->whereNotIn('id', $related->pluck('id'))
                    ->take(3 - $related->count())
                    ->get()
            );
        }

        return view('store.blog-show', [
            'post' => $post,
            'products' => $products,
            'related' => $related,
            'blocks' => $post->contentBlocks(),
            'faq' => collect($post->faqs ?: []),
            'jsonLd' => $this->jsonLd($post),
        ]);
    }

    private function listing(
        $posts,
        string $title,
        string $description,
        string $heading,
        string $intro,
        string $canonical,
        $featured = null,
        ?string $activeCategory = null,
        ?string $activeTag = null,
    ): View {
        return view('store.blog-index', [
            'posts' => $posts,
            'featured' => $featured,
            'pageTitle' => $title,
            'pageDescription' => $description,
            'heading' => $heading,
            'intro' => $intro,
            'canonical' => $canonical,
            'categories' => BlogTaxonomy::usedCategories(),
            'tags' => BlogTaxonomy::usedTags(),
            'activeCategory' => $activeCategory,
            'activeTag' => $activeTag,
            'jsonLd' => $this->listingJsonLd($heading, $canonical, $posts),
        ]);
    }

    /** @return array<string, mixed> */
    protected function jsonLd(BlogPost $post): array
    {
        $keywords = collect([$post->focus_keyword, $post->categoryLabel()])
            ->merge(collect($post->tagLinks())->pluck('label'))
            ->filter()
            ->unique()
            ->implode('، ');

        $graph = [[
            '@type' => 'BlogPosting',
            '@id' => route('blog.show', $post).'#article',
            'headline' => $post->title,
            'description' => Seo::plain($post->meta_description ?: $post->excerpt, 200),
            'image' => abs_url($post->cover_url),
            'datePublished' => optional($post->published_at)->toAtomString(),
            'dateModified' => optional($post->updated_at)->toAtomString(),
            'inLanguage' => 'ar-EG',
            'articleSection' => $post->categoryLabel(),
            'keywords' => $keywords,
            'author' => [
                '@type' => 'Organization',
                '@id' => Seo::orgId(),
                'name' => setting('store_name'),
            ],
            'publisher' => ['@id' => Seo::orgId()],
            'mainEntityOfPage' => route('blog.show', $post),
            'about' => collect($post->products())->map(fn ($p) => [
                '@type' => 'Product',
                'name' => $p->name,
                'url' => route('product', $p),
            ])->values()->all(),
            'speakable' => [
                '@type' => 'SpeakableSpecification',
                'cssSelector' => ['.blog-geo-answer', '.blog-facts', 'h1'],
            ],
        ]];

        if ($post->geo_answer) {
            $graph[] = [
                '@type' => 'Question',
                '@id' => route('blog.show', $post).'#answer',
                'name' => $post->title,
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $post->geo_answer,
                ],
            ];
        }

        $faq = collect($post->faqs ?: []);
        if ($faq->isNotEmpty()) {
            $faqLd = Seo::faq($faq);
            if ($faqLd) {
                unset($faqLd['@context']);
                $graph[] = $faqLd;
            }
        }

        return ['@context' => Seo::CONTEXT, '@graph' => $graph];
    }

    /** @return array<string, mixed> */
    private function listingJsonLd(string $name, string $url, $posts): array
    {
        $items = collect($posts->items())->values()->map(fn (BlogPost $post, int $n) => [
            '@type' => 'ListItem',
            'position' => $n + 1,
            'url' => route('blog.show', $post),
            'name' => $post->title,
        ])->all();

        return [
            '@context' => Seo::CONTEXT,
            '@type' => 'CollectionPage',
            'name' => $name,
            'url' => $url,
            'inLanguage' => 'ar-EG',
            'isPartOf' => ['@id' => Seo::orgId()],
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => count($items),
                'itemListElement' => $items,
            ],
        ];
    }
}
