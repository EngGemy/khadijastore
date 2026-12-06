@extends('layouts.store')
@section('title', title_limit($post->meta_title ?: $post->title.' | '.setting('store_name'), 60))
@section('description', title_limit($post->meta_description ?: $post->excerpt, 160))
@section('og_image', $post->cover_url ?: asset('seed/products/hero.jpg'))

@push('jsonld')
    {{ \App\Support\Seo::script($jsonLd) }}
    {{ \App\Support\Seo::script(\App\Support\Seo::breadcrumbs([
        ['الرئيسية', url('/')],
        ['البلوج', route('blog')],
        [$post->title, route('blog.show', $post)],
    ])) }}
@endpush

@section('content')
<article class="container max-w-3xl pb-24 pt-6 md:pb-16 md:pt-10">
    <nav class="mb-4 text-sm text-cream/60">
        <a href="{{ route('blog') }}" class="hover:text-gold-light">البلوج</a>
        <span class="mx-1">/</span>
        <span>{{ $post->title }}</span>
    </nav>

    @if ($post->focus_keyword)
        <p class="eyebrow">{{ $post->focus_keyword }}</p>
    @endif
    <h1 class="font-display text-3xl font-extrabold md:text-4xl">{{ $post->title }}</h1>
    <p class="mt-3 text-sm text-cream/55">
        {{ optional($post->published_at)->translatedFormat('l j F Y') }}
        · {{ $post->reading_minutes }} دقائق قراءة
        · {{ setting('store_name') }}
    </p>
    @if ($post->excerpt)
        <p class="mt-4 text-lg leading-8 text-cream/80">{{ $post->excerpt }}</p>
    @endif

    @if ($post->geo_answer)
        <div class="blog-geo-answer mt-6 rounded-[20px] border border-gold/30 bg-gold/10 p-5">
            <p class="text-xs font-bold text-gold-light">الخلاصة السريعة</p>
            <p class="mt-2 text-[15px] leading-7 text-cream/90">{{ $post->geo_answer }}</p>
        </div>
    @endif

    @if ($post->cover_url)
        <img src="{{ $post->cover_url }}" alt="{{ $post->title }}" width="1200" height="675" class="mt-6 aspect-[16/9] w-full rounded-[20px] object-cover" fetchpriority="high" decoding="async">
    @endif

    <div class="prose-cream mt-8 space-y-6 text-[16px] leading-8 text-cream/90">
        @foreach ($blocks as $block)
            @if ($block['heading'])
                <h2 class="font-display text-2xl font-bold text-cream">{{ $block['heading'] }}</h2>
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
