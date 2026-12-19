@extends('layouts.store')
@section('title', $pageTitle)
@section('description', $pageDescription)
@section('canonical', $canonical)

@push('jsonld')
    {{ \App\Support\Seo::script($jsonLd) }}
    {{ \App\Support\Seo::script(\App\Support\Seo::breadcrumbs(array_values(array_filter([
        ['الرئيسية', url('/')],
        ['المدونة', route('blog')],
        $activeCategory || $activeTag ? [$heading, $canonical] : null,
    ])))) }}
@endpush

@if ($posts->previousPageUrl())
    @push('alternate')
        <link rel="prev" href="{{ $posts->previousPageUrl() }}">
    @endpush
@endif
@if ($posts->nextPageUrl())
    @push('alternate')
        <link rel="next" href="{{ $posts->nextPageUrl() }}">
    @endpush
@endif

@section('content')
@php
    $onFirst = $posts->currentPage() === 1;
    $showFeatured = $featured && $onFirst && ! $activeCategory && ! $activeTag;
    $stories = collect($posts->items())
        ->reject(fn ($post) => $showFeatured && $featured && $featured->id === $post->id)
        ->values();
    $leads = $onFirst && ! $activeCategory && ! $activeTag ? $stories->take(3) : collect();
    $rest = $leads->isNotEmpty() ? $stories->slice(3)->values() : $stories;
@endphp

<div class="container blog-home">
    <header class="blog-mast">
        <h1>{{ $heading }}</h1>
        <p>{{ $intro }}</p>
    </header>

    @if (! empty($categories))
        <nav class="blog-filters" aria-label="تصنيفات المقالات">
            <a href="{{ route('blog') }}" @class(['is-on' => ! $activeCategory && ! $activeTag])>الكل</a>
            @foreach ($categories as $slug => $label)
                <a href="{{ route('blog.category', $slug) }}" @class(['is-on' => $activeCategory === $slug])>{{ $label }}</a>
            @endforeach
        </nav>
    @endif

    @if ($showFeatured)
        <a href="{{ route('blog.show', $featured) }}" class="blog-feature">
            @if ($featured->cover_url)
                <img src="{{ $featured->cover_url }}" alt="{{ $featured->title }}" width="960" height="720" fetchpriority="high" decoding="async">
            @endif
            <div>
                @if ($featured->categoryLabel())
                    <p class="blog-kicker">{{ $featured->categoryLabel() }}</p>
                @endif
                <time datetime="{{ optional($featured->published_at)->toDateString() }}">{{ optional($featured->published_at)?->locale('ar')->translatedFormat('j F Y') }}</time>
                <h2>{{ $featured->title }}</h2>
                @if ($featured->excerpt)<p>{{ $featured->excerpt }}</p>@endif
                <span class="blog-feature-cta">اقرأ المقال</span>
            </div>
        </a>
    @endif

    @if ($leads->isNotEmpty())
        <section class="blog-leads" aria-label="أحدث المقالات">
            @foreach ($leads as $post)
                <a href="{{ route('blog.show', $post) }}" class="blog-lead">
                    @if ($post->cover_url)
                        <img src="{{ $post->cover_url }}" alt="" width="640" height="640" loading="lazy" decoding="async">
                    @endif
                    @if ($post->categoryLabel())
                        <p class="blog-kicker">{{ $post->categoryLabel() }}</p>
                    @endif
                    <time datetime="{{ optional($post->published_at)->toDateString() }}">{{ optional($post->published_at)?->locale('ar')->translatedFormat('j F Y') }}</time>
                    <h3>{{ $post->title }}</h3>
                    @if ($post->excerpt)<p>{{ $post->excerpt }}</p>@endif
                </a>
            @endforeach
        </section>
    @endif

    @if ($rest->isNotEmpty())
        <section class="blog-roll" aria-label="كل المقالات">
            @foreach ($rest as $post)
                <a href="{{ route('blog.show', $post) }}" class="blog-row">
                    <span class="blog-thumb">
                        @if ($post->cover_url)
                            <img src="{{ $post->cover_url }}" alt="" width="120" height="120" loading="lazy" decoding="async">
                        @endif
                    </span>
                    <span>
                        @if ($post->categoryLabel())
                            <span class="blog-kicker">{{ $post->categoryLabel() }}</span>
                        @endif
                        <h3>{{ $post->title }}</h3>
                        @if ($post->excerpt)<p>{{ $post->excerpt }}</p>@endif
                    </span>
                    <time datetime="{{ optional($post->published_at)->toDateString() }}">{{ optional($post->published_at)?->locale('ar')->translatedFormat('j M Y') }}</time>
                </a>
            @endforeach
        </section>
    @elseif (! $showFeatured && $leads->isEmpty())
        <p class="blog-empty">مفيش مقالات في التصفية دي دلوقتي.</p>
    @endif

    @if ($posts->hasPages())
        <nav class="blog-pager" aria-label="صفحات المدونة">
            @if ($posts->onFirstPage())
                <span class="is-off">السابق</span>
            @else
                <a href="{{ $posts->previousPageUrl() }}">السابق</a>
            @endif
            <span>{{ $posts->currentPage() }} / {{ $posts->lastPage() }}</span>
            @if ($posts->hasMorePages())
                <a href="{{ $posts->nextPageUrl() }}">التالي</a>
            @else
                <span class="is-off">التالي</span>
            @endif
        </nav>
    @endif

    @if (! empty($tags))
        <nav class="blog-tags" aria-label="وسوم المقالات">
            <p>وسوم</p>
            @foreach ($tags as $slug => $label)
                <a href="{{ route('blog.tag', $slug) }}" @class(['is-on' => $activeTag === $slug])>{{ $label }}</a>
            @endforeach
        </nav>
    @endif
</div>
@endsection
