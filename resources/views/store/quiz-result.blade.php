@extends('layouts.store')
@section('title', 'نتيجة الاختبار | '.setting('store_name'))
@section('robots', 'noindex,follow')

@section('content')
<div class="container max-w-2xl min-w-0 pb-24 pt-6 md:pb-16 md:pt-10">
    <p class="eyebrow">{{ ($source ?? '') === 'gemini' ? 'ترشيح ذكي' : 'نتيجتك' }}</p>
    <h1 class="font-display text-3xl font-bold text-ink">{{ $summary }}</h1>
    @if (! empty($reason))
        <p class="mt-3 text-[15px] leading-7 text-muted">{{ $reason }}</p>
    @endif
    @if (! empty($caution))
        <p class="mt-3 rounded-[14px] border border-gold/30 bg-gold/10 px-4 py-3 text-sm text-ink">{{ $caution }}</p>
    @endif

    <div class="mt-8 grid gap-3">
        @foreach ($products as $p)
            @include('partials.product-card', ['p' => $p])
        @endforeach
    </div>

    @if (! empty($guide))
        <a href="{{ route('guides.show', $guide) }}" class="mt-6 block rounded-[18px] border border-cream-400 bg-white p-4 shadow-card hover:border-gold/50">
            <p class="text-xs font-semibold text-leaf">دليل مناسب</p>
            <h2 class="font-display text-lg font-bold text-ink">{{ $guide->title }}</h2>
        </a>
    @endif

    @if (! empty($offerHint) || ! empty($offer))
        <div class="mt-4 rounded-[18px] border border-gold/30 bg-gold/10 p-4">
            <p class="text-sm font-semibold text-ink">{{ $offerHint ?: 'فيه عرض تجميع ممكن يناسبك' }}</p>
            @if (! empty($offer))
                <a href="{{ $offer->product ? route('product', $offer->product) : route('offers') }}" class="mt-2 inline-flex text-sm font-semibold text-leaf underline">شوف {{ $offer->name }}</a>
            @endif
        </div>
    @endif

    <div class="mt-6 flex flex-wrap gap-3">
        <a href="{{ route('quiz') }}" class="btn-ghost h-11 px-5">أعد الاختبار</a>
        <a href="{{ wa_link('خلصت اختبار سند وعايز أأكد الترشيح') }}" target="_blank" rel="noopener" class="btn-wa h-11 px-5">واتساب</a>
    </div>
    <p class="mt-6 text-xs leading-6 text-muted">{{ site_text('disclaimer') }}</p>
</div>
@endsection
