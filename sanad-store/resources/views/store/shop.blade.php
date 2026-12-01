@extends('layouts.store')
@section('title', ($category?->name ?? 'المتجر').' | '.setting('store_name'))

@section('content')
<section class="container py-8 md:py-12">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="eyebrow">{{ $products->count() }} منتج</p>
            <h1 class="h2 mt-1">{{ $category?->name ?? ($term ? 'نتايج «'.$term.'»' : 'كل المنتجات') }}</h1>
        </div>
        <form action="{{ route('shop') }}" class="relative w-full md:w-72" role="search">
            @if ($category)<input type="hidden" name="category" value="{{ $category->slug }}">@endif
            <label for="shop-q" class="sr-only">دوّر على منتج</label>
            <input id="shop-q" name="q" value="{{ $term }}" placeholder="دوّر على منتج" class="field h-12 pe-11">
            <x-icon name="search" class="pointer-events-none absolute left-4 top-3.5 text-cream/50"/>
        </form>
    </div>

    <nav class="no-scrollbar -mx-4 mt-6 flex gap-2 overflow-x-auto px-4 pb-1" aria-label="الأقسام">
        <a href="{{ route('shop') }}" @class(['shrink-0 rounded-full px-5 py-2.5 text-sm font-semibold', 'bg-gold text-night' => ! $category, 'border border-cream/30' => $category])>الكل</a>
        @foreach ($categories as $c)
            <a href="{{ route('shop', ['category' => $c->slug]) }}" @class(['shrink-0 rounded-full px-5 py-2.5 text-sm font-semibold', 'bg-gold text-night' => $category?->id === $c->id, 'border border-cream/30 hover:bg-cream/5' => $category?->id !== $c->id])>{{ $c->name }}</a>
        @endforeach
    </nav>

    @if ($products->isEmpty())
        <div class="panel mt-8 p-10 text-center">
            <p class="text-lg">مفيش منتجات بالاسم ده.</p>
            <a href="{{ wa_link('بدوّر على '.$term) }}" target="_blank" rel="noopener" class="btn-wa mt-4 h-12 px-6">اسألنا واتساب</a>
        </div>
    @else
        <div class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-5 lg:grid-cols-4">
            @foreach ($products as $p) @include('partials.product-card', ['p' => $p]) @endforeach
        </div>
    @endif
</section>
@endsection
