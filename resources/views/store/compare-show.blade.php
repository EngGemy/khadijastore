@extends('layouts.store')
@section('title', title_limit($comparison->meta_title ?: $comparison->title.' | '.setting('store_name'), 60))
@section('description', title_limit($comparison->meta_description ?: ($comparison->subtitle ?: $comparison->intro), 160))

@section('content')
<div class="container pb-24 pt-6 md:pb-16 md:pt-10">
    <nav class="mb-4 text-sm text-cream/60"><a href="{{ route('compare') }}" class="hover:text-gold-light">المقارنة</a><span class="mx-1">/</span><span>{{ $comparison->title }}</span></nav>
    <p class="eyebrow">مقارنة جاهزة</p>
    <h1 class="font-display text-3xl font-extrabold md:text-4xl">{{ $comparison->title }}</h1>
    @if ($comparison->subtitle)<p class="mt-2 text-lg text-cream/80">{{ $comparison->subtitle }}</p>@endif
    @if ($comparison->intro)<p class="mt-4 max-w-3xl leading-8 text-cream/75">{{ $comparison->intro }}</p>@endif

    @include('partials.compare-table', ['products' => $products, 'dimensions' => $dimensions, 'highlightRows' => $comparison->highlight_rows])

    @if ($comparison->verdict)
    <section class="mt-8 rounded-[20px] border border-gold/30 bg-gold/10 p-5 md:p-6">
        <h2 class="font-display text-xl font-bold text-gold-light">الخلاصة</h2>
        <p class="mt-2 leading-8 text-cream/90">{{ $comparison->verdict }}</p>
        @if ($comparison->ctaVariant)
            @php $v = $comparison->ctaVariant->loadMissing('product.images'); @endphp
            <a href="{{ route('product', $v->product) }}" class="btn-gold mt-4 inline-flex h-11 px-5">اطلب {{ $v->name }}</a>
        @endif
    </section>
    @endif

    @if ($presets->isNotEmpty())
    <section class="mt-12">
        <h2 class="mb-3 font-display text-xl font-bold">مقارنات تانية</h2>
        <div class="flex flex-wrap gap-2">
            @foreach ($presets as $p)
                <a href="{{ route('compare.show', $p) }}" class="rounded-full border border-cream/15 px-4 py-2 text-sm hover:border-gold/40">{{ $p->title }}</a>
            @endforeach
        </div>
    </section>
    @endif
</div>
@endsection
