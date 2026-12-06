<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Support\Seo;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(): View
    {
        $posts = BlogPost::published()->paginate(12);

        return view('store.blog-index', [
            'posts' => $posts,
            'featured' => BlogPost::published()->where('is_featured', true)->first(),
        ]);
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
            ->take(3)
            ->get();

        return view('store.blog-show', [
            'post' => $post,
            'products' => $products,
            'related' => $related,
            'blocks' => $post->contentBlocks(),
            'faq' => collect($post->faqs ?: []),
            'jsonLd' => $this->jsonLd($post),
        ]);
    }

    /** @return array<string, mixed> */
    protected function jsonLd(BlogPost $post): array
    {
        $graph = [[
            '@type' => 'BlogPosting',
            '@id' => route('blog.show', $post).'#article',
            'headline' => $post->title,
            'description' => Seo::plain($post->meta_description ?: $post->excerpt, 200),
            'image' => abs_url($post->cover_url),
            'datePublished' => optional($post->published_at)->toAtomString(),
            'dateModified' => optional($post->updated_at)->toAtomString(),
            'inLanguage' => 'ar-EG',
            'author' => [
                '@type' => 'Organization',
                '@id' => Seo::orgId(),
                'name' => setting('store_name'),
            ],
            'publisher' => ['@id' => Seo::orgId()],
            'mainEntityOfPage' => route('blog.show', $post),
            'keywords' => $post->focus_keyword,
            'about' => collect($post->products())->map(fn ($p) => [
                '@type' => 'Product',
                'name' => $p->name,
                'url' => route('product', $p),
            ])->values()->all(),
            'speakable' => [
                '@type' => 'SpeakableSpecification',
                'cssSelector' => ['.blog-geo-answer', 'h1'],
            ],
        ]];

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
}
