@extends('layouts.store')
@section('title', 'أدلة الأعشاب والاستخدام | '.setting('store_name'))
@section('description', 'أدلة عملية عن الجينسنج والتونكات والهدوء والتأمل وطرق الاستخدام والتجميع — عشان تطلب وأنت فاهم.')

@section('content')
<div class="container pb-24 pt-6 md:pb-16 md:pt-10">
    <p class="eyebrow">اتعلّم قبل ما تطلب</p>
    <h1 class="font-display text-3xl font-bold md:text-4xl">أدلة الأعشاب</h1>
    <p class="mt-2 max-w-2xl text-[15px] leading-7 text-muted">مقارنات، طرق استخدام، أصل الجودة، وروتين هدوء بسيط يكمّل الأعشاب — من غير وعود طبية.</p>

    <div class="mt-6 flex flex-wrap gap-2">
        <a href="{{ route('quiz') }}" class="btn-gold h-11 px-5">إيه المناسب ليك؟</a>
        <a href="{{ route('compare') }}" class="btn-ghost h-11 px-5">قارن المنتجات</a>
    </div>

    @if ($featured)
    <a href="{{ route('guides.show', $featured) }}" class="mt-10 block overflow-hidden rounded-[24px] border border-gold/30 bg-white shadow-card">
        <div class="grid md:grid-cols-[1.1fr_1fr]">
            @if ($featured->cover_url)
                <img src="{{ $featured->cover_url }}" alt="" class="aspect-[16/10] h-full w-full object-cover md:aspect-auto" loading="lazy">
            @endif
            <div class="p-6 md:p-8">
                <span class="text-xs font-semibold text-leaf">{{ $topics[$featured->topic] ?? $featured->topic }}</span>
                <h2 class="mt-2 font-display text-2xl font-bold text-ink md:text-3xl">{{ $featured->title }}</h2>
                @if ($featured->excerpt)<p class="mt-3 leading-7 text-muted">{{ $featured->excerpt }}</p>@endif
                <span class="mt-5 inline-flex text-sm font-semibold text-leaf">اقرأ الدليل ←</span>
            </div>
        </div>
    </a>
    @endif

    <div class="mt-10 grid gap-4 sm:grid-cols-2 md:grid-cols-3">
        @foreach ($guides as $g)
            @continue($featured && $featured->id === $g->id)
            <a href="{{ route('guides.show', $g) }}" class="rounded-[20px] border border-cream-400 bg-white p-5 shadow-card transition hover:border-gold/50">
                <span class="text-[11px] font-semibold text-leaf">{{ $topics[$g->topic] ?? $g->topic }}</span>
                <h3 class="mt-2 font-display text-lg font-bold text-ink">{{ $g->title }}</h3>
                @if ($g->excerpt)<p class="mt-2 line-clamp-3 text-sm leading-6 text-muted">{{ $g->excerpt }}</p>@endif
            </a>
        @endforeach
    </div>
</div>
@endsection
