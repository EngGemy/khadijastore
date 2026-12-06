@extends('layouts.store')
@section('title', title_limit($guide->meta_title ?: $guide->title.' | '.setting('store_name'), 60))
@section('description', title_limit($guide->meta_description ?: $guide->excerpt, 160))
@section('og_image', $guide->cover_url ?: asset('seed/products/hero.jpg'))

@section('content')
<article class="container max-w-3xl pb-24 pt-6 md:pb-16 md:pt-10">
    <nav class="mb-4 text-sm text-cream/60"><a href="{{ route('guides') }}" class="hover:text-gold-light">الأدلة</a><span class="mx-1">/</span><span>{{ $guide->title }}</span></nav>
    <p class="eyebrow">{{ $topics[$guide->topic] ?? $guide->topic }}</p>
    <h1 class="font-display text-3xl font-extrabold md:text-4xl">{{ $guide->title }}</h1>
    @if ($guide->excerpt)<p class="mt-3 text-lg leading-8 text-cream/80">{{ $guide->excerpt }}</p>@endif
    @if ($guide->cover_url)
        <img src="{{ $guide->cover_url }}" alt="" class="mt-6 aspect-[16/9] w-full rounded-[20px] object-cover" loading="lazy">
    @endif
    <div class="prose-cream mt-8 space-y-4 text-[16px] leading-8 text-cream/90">
        @foreach (preg_split("/\n\s*\n/", trim($guide->body)) as $para)
            <p>{{ $para }}</p>
        @endforeach
    </div>

    @if ($guide->cta_url)
        <a href="{{ url($guide->cta_url) }}" class="btn-gold mt-8 inline-flex h-12 px-6">{{ $guide->cta_label ?: 'اطلب دلوقتي' }}</a>
    @endif

    @if ($products->isNotEmpty())
    <section class="mt-12">
        <h2 class="mb-4 font-display text-2xl font-bold">منتجات مرتبطة</h2>
        <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
            @foreach ($products as $p)
                @include('partials.product-card', ['p' => $p])
            @endforeach
        </div>
    </section>
    @endif

    @if ($related->isNotEmpty())
    <section class="mt-12">
        <h2 class="mb-3 font-display text-xl font-bold">أدلة قريبة</h2>
        <ul class="space-y-2">
            @foreach ($related as $r)
                <li><a href="{{ route('guides.show', $r) }}" class="text-gold-light hover:underline">{{ $r->title }}</a></li>
            @endforeach
        </ul>
    </section>
    @endif

    <p class="mt-10 text-xs leading-6 text-cream/55">{{ site_text('disclaimer') }}</p>
</article>
@endsection
