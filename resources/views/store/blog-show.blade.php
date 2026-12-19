@extends('layouts.store')
@section('title', title_limit($post->meta_title ?: $post->title.' | '.setting('store_name'), 60))
@section('description', title_limit($post->meta_description ?: $post->excerpt, 160))
@section('og_image', $post->cover_url ?: asset('seed/products/hero.jpg'))
@section('og_type', 'article')
@section('canonical', route('blog.show', $post))

@push('og')
    <meta property="article:published_time" content="{{ optional($post->published_at)->toAtomString() }}">
    <meta property="article:modified_time" content="{{ optional($post->updated_at)->toAtomString() }}">
    @if ($post->categoryLabel())<meta property="article:section" content="{{ $post->categoryLabel() }}">@endif
    @if ($post->focus_keyword)<meta property="article:tag" content="{{ $post->focus_keyword }}">@endif
    @foreach ($post->tagLinks() as $tag)
        <meta property="article:tag" content="{{ $tag['label'] }}">
    @endforeach
@endpush

@push('jsonld')
    {{ \App\Support\Seo::script($jsonLd) }}
    {{ \App\Support\Seo::script(\App\Support\Seo::breadcrumbs(array_values(array_filter([
        ['الرئيسية', url('/')],
        ['المدونة', route('blog')],
        $post->categoryLabel() ? [$post->categoryLabel(), route('blog.category', $post->category)] : null,
        [$post->title, route('blog.show', $post)],
    ])))) }}
@endpush

@php
    $toc = collect($blocks)->pluck('heading')->filter()->values()->all();
@endphp

@section('content')
<article class="container blog-piece">
    <nav class="blog-crumb" aria-label="مسار الصفحة">
        <a href="{{ route('blog') }}">المدونة</a>
        @if ($post->categoryLabel())
            <span aria-hidden="true"> / </span>
            <a href="{{ route('blog.category', $post->category) }}">{{ $post->categoryLabel() }}</a>
        @endif
        <span aria-hidden="true"> / </span>
        <span>{{ $post->title }}</span>
    </nav>

    <div class="blog-sheet">
        <aside class="blog-rail">
            @include('partials.reading-tools', ['minutes' => $post->reading_minutes, 'toc' => $toc])
        </aside>

        <div class="blog-main">
            <header>
                @if ($post->categoryLabel())
                    <p class="blog-kicker"><a href="{{ route('blog.category', $post->category) }}">{{ $post->categoryLabel() }}</a></p>
                @elseif ($post->focus_keyword)
                    <p class="blog-kicker">{{ $post->focus_keyword }}</p>
                @endif
                <h1>{{ $post->title }}</h1>
                <p class="blog-meta">
                    <span><time datetime="{{ optional($post->published_at)->toDateString() }}">{{ optional($post->published_at)?->locale('ar')->translatedFormat('l j F Y') }}</time></span>
                    <span>{{ $post->reading_minutes }} {{ $post->reading_minutes === 1 ? 'دقيقة' : ($post->reading_minutes === 2 ? 'دقيقتين' : 'دقائق') }} قراءة</span>
                    <span>{{ setting('store_name') }}</span>
                </p>
            </header>

            @if ($post->cover_url)
                <figure class="blog-cover">
                    <img src="{{ $post->cover_url }}" alt="{{ $post->title }}" width="1200" height="675" fetchpriority="high" decoding="async">
                </figure>
            @endif

            @if ($post->excerpt)
                <p class="blog-lede">{{ $post->excerpt }}</p>
            @endif

            @if ($post->geo_answer)
                <div class="mt-6" x-data>
                    @include('partials.geo-answer', [
                        'question' => $post->title,
                        'answer' => $post->geo_answer,
                        'citeUrl' => route('blog.show', $post),
                    ])
                </div>
            @endif

            @if (! empty($post->key_facts))
                <section class="blog-facts" aria-label="حقائق قابلة للاقتباس">
                    <h2>حقائق قابلة للاقتباس</h2>
                    <ul>
                        @foreach ($post->key_facts as $fact)
                            <li>{{ $fact }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <div class="blog-prose prose-cream">
                @php $tocIndex = 0; @endphp
                @foreach ($blocks as $block)
                    @if ($block['heading'])
                        <h2 id="toc-{{ $tocIndex }}">{{ $block['heading'] }}</h2>
                        @php $tocIndex++; @endphp
                    @endif
                    @foreach (preg_split("/\n\s*\n/", $block['body']) as $para)
                        @if (trim($para) !== '')
                            <p>{{ trim($para) }}</p>
                        @endif
                    @endforeach
                @endforeach
            </div>

            @if ($post->cta_url)
                <a href="{{ url($post->cta_url) }}" class="btn-gold blog-cta">{{ $post->cta_label ?: 'اطلب دلوقتي' }}</a>
            @endif

            @if ($post->tagLinks())
                <nav class="blog-tags" aria-label="وسوم المقال">
                    <p>وسوم</p>
                    @foreach ($post->tagLinks() as $tag)
                        <a href="{{ route('blog.tag', $tag['slug']) }}">{{ $tag['label'] }}</a>
                    @endforeach
                </nav>
            @endif

            @if ($faq->isNotEmpty())
                <section class="blog-faq">
                    <h2>أسئلة بتتسأل كتير</h2>
                    @foreach ($faq as $f)
                        <details @if ($loop->first) open @endif>
                            <summary>
                                {{ $f['q'] }}
                                <span aria-hidden="true">+</span>
                            </summary>
                            <p>{{ $f['a'] }}</p>
                        </details>
                    @endforeach
                </section>
            @endif

            @if ($products->isNotEmpty())
                <section class="blog-products">
                    <h2>منتجات المقال</h2>
                    <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
                        @foreach ($products as $p)
                            @include('partials.product-card', ['p' => $p])
                        @endforeach
                    </div>
                </section>
            @endif

            <p class="blog-note">{{ site_text('disclaimer') }}</p>
        </div>
    </div>

    @if ($related->isNotEmpty())
        <section class="blog-related" aria-label="مقالات قريبة">
            <h2>مقالات قريبة</h2>
            <div class="blog-related-grid">
                @foreach ($related as $r)
                    <a href="{{ route('blog.show', $r) }}">
                        @if ($r->cover_url)
                            <img src="{{ $r->cover_url }}" alt="" width="640" height="400" loading="lazy" decoding="async">
                        @endif
                        <h3>{{ $r->title }}</h3>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</article>
@endsection
