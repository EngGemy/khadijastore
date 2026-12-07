@extends('layouts.store')
@section('title', title_limit($post->meta_title ?: $post->title.' | '.setting('store_name'), 60))
@section('description', title_limit($post->meta_description ?: $post->excerpt, 160))
@section('og_image', $post->cover_url ?: asset('seed/products/hero.jpg'))
@section('og_type', 'article')

@push('og')
    <meta property="article:published_time" content="{{ optional($post->published_at)->toAtomString() }}">
    <meta property="article:modified_time" content="{{ optional($post->updated_at)->toAtomString() }}">
    @if ($post->focus_keyword)<meta property="article:tag" content="{{ $post->focus_keyword }}">@endif
@endpush

@push('jsonld')
    {{ \App\Support\Seo::script($jsonLd) }}
    {{ \App\Support\Seo::script(\App\Support\Seo::breadcrumbs([
        ['الرئيسية', url('/')],
        ['البلوج', route('blog')],
        [$post->title, route('blog.show', $post)],
    ])) }}
@endpush

@php
    $toc = collect($blocks)->pluck('heading')->filter()->values()->all();
@endphp

@section('content')
<article class="container max-w-3xl pb-24 pt-6 md:pb-16 md:pt-10">
    <nav class="mb-4 text-sm text-muted">
        <a href="{{ route('blog') }}" class="hover:text-leaf">البلوج</a>
        <span class="mx-1">/</span>
        <span class="text-ink">{{ $post->title }}</span>
    </nav>

    @if ($post->focus_keyword)
        <p class="eyebrow">{{ $post->focus_keyword }}</p>
    @endif
    <h1 class="font-display text-3xl font-bold text-ink md:text-4xl">{{ $post->title }}</h1>
    <p class="mt-3 text-sm text-muted">
        {{ optional($post->published_at)->translatedFormat('l j F Y') }}
        · {{ $post->reading_minutes }} دقائق قراءة
        · {{ setting('store_name') }}
    </p>

    @include('partials.reading-tools', ['minutes' => $post->reading_minutes, 'toc' => $toc])

    @if ($post->excerpt)
        <p class="mt-4 text-lg leading-8 text-ink/80">{{ $post->excerpt }}</p>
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

    @if ($post->cover_url)
        <img src="{{ $post->cover_url }}" alt="{{ $post->title }}" width="1200" height="675" class="mt-6 aspect-[16/9] w-full rounded-[20px] object-cover" fetchpriority="high" decoding="async">
    @endif

    <div class="prose-cream mt-8 space-y-6 text-[16px] leading-8 text-ink/90">
        @php $tocIndex = 0; @endphp
        @foreach ($blocks as $block)
            @if ($block['heading'])
                <h2 id="toc-{{ $tocIndex }}" class="scroll-mt-24 font-display text-2xl font-bold text-ink">{{ $block['heading'] }}</h2>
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
        <a href="{{ url($post->cta_url) }}" class="btn-gold mt-8 inline-flex h-12 px-6">{{ $post->cta_label ?: 'اطلب دلوقتي' }}</a>
    @endif

    @if ($faq->isNotEmpty())
        <section class="mt-12">
            <h2 class="mb-4 font-display text-2xl font-bold">أسئلة بتتسأل كتير</h2>
            <div class="space-y-2">
                @foreach ($faq as $f)
                    <details class="group rounded-[20px] bg-cream/[.06]" @if ($loop->first) open @endif>
                        <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 px-5 text-[15px] font-semibold [&::-webkit-details-marker]:hidden">
                            {{ $f['q'] }}
                            <span class="text-xl text-gold-light transition group-open:rotate-45" aria-hidden="true">+</span>
                        </summary>
                        <p class="px-5 pb-4 leading-8 text-cream/85">{{ $f['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif

    @if ($products->isNotEmpty())
        <section class="mt-12">
            <h2 class="mb-4 font-display text-2xl font-bold">منتجات المقال</h2>
            <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
                @foreach ($products as $p)
                    @include('partials.product-card', ['p' => $p])
                @endforeach
            </div>
        </section>
    @endif

    @if ($related->isNotEmpty())
        <section class="mt-12">
            <h2 class="mb-3 font-display text-xl font-bold">مقالات قريبة</h2>
            <ul class="space-y-2">
                @foreach ($related as $r)
                    <li><a href="{{ route('blog.show', $r) }}" class="text-gold-light hover:underline">{{ $r->title }}</a></li>
                @endforeach
            </ul>
        </section>
    @endif

    <p class="mt-10 text-xs leading-6 text-cream/55">{{ site_text('disclaimer') }}</p>
</article>
@endsection
