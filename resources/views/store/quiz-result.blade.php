@extends('layouts.store')
@section('title', 'نتيجة الاختبار | '.setting('store_name'))
@section('robots', 'noindex,follow')

@section('content')
<div class="container max-w-2xl pb-24 pt-6 md:pb-16 md:pt-10">
    <p class="eyebrow">{{ ($source ?? '') === 'gemini' ? 'ترشيح ذكي' : 'نتيجتك' }}</p>
    <h1 class="font-display text-3xl font-extrabold">{{ $summary }}</h1>
    @if (! empty($reason))
        <p class="mt-3 text-[15px] leading-7 text-cream/80">{{ $reason }}</p>
    @endif
    @if (! empty($caution))
        <p class="mt-3 rounded-[14px] border border-gold/30 bg-gold/10 px-4 py-3 text-sm">{{ $caution }}</p>
    @endif

    <div class="mt-8 grid gap-3">
        @foreach ($products as $p)
            @include('partials.product-card', ['p' => $p])
        @endforeach
    </div>

    @if (! empty($guide))
        <a href="{{ route('guides.show', $guide) }}" class="mt-6 block rounded-[18px] border border-cream/10 p-4 hover:border-gold/35">
            <p class="text-xs font-bold text-gold-light">دليل مناسب</p>
            <h2 class="font-display text-lg font-bold">{{ $guide->title }}</h2>
        </a>
    @endif

    @if (! empty($offerHint) || ! empty($offer))
        <div class="mt-4 rounded-[18px] border border-gold/25 bg-gold/10 p-4">
            <p class="text-sm font-semibold">{{ $offerHint ?: 'فيه عرض تجميع ممكن يناسبك' }}</p>
            @if (! empty($offer))
                <a href="{{ $offer->product ? route('product', $offer->product) : route('offers') }}" class="mt-2 inline-flex text-sm font-bold text-gold-light underline">شوف {{ $offer->name }}</a>
            @endif
        </div>
    @endif

    <div class="mt-6 flex flex-wrap gap-3">
        <a href="{{ route('quiz') }}" class="btn-ghost h-11 px-5">أعد الاختبار</a>
        <a href="{{ wa_link('خلصت اختبار سند وعايز أأكد الترشيح') }}" target="_blank" rel="noopener" class="btn-wa h-11 px-5">واتساب</a>
    </div>
    <p class="mt-6 text-xs leading-6 text-cream/50">{{ site_text('disclaimer') }}</p>
</div>
@endsection
