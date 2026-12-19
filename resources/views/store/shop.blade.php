@extends('layouts.store')
@use('App\Support\Seo')
@php
    $names = $products->take(6)->pluck('name')->implode('، ');
    $shopTitle = $category ? $category->name.' — '.site_text('seo_product_suffix').' | '.setting('store_name') : site_text('seo_title_shop');
    $shopDesc = ($category ? 'تسوق '.$category->name.' من '.setting('store_name') : 'تسوق كل منتجات '.setting('store_name'))
        .($names ? ': '.$names.'.' : '.').' الدفع عند الاستلام والتوصيل لكل محافظات مصر.';
@endphp
@section('title', $shopTitle)
@section('description', $shopDesc)
@section('canonical', $category ? route('shop', ['category' => $category->slug]) : route('shop'))
@if ($term !== '')
    @section('robots', 'noindex,follow')
@endif

@push('jsonld')
    {{ Seo::script(Seo::itemList($products, $category?->name ?? 'منتجات '.setting('store_name'))) }}
    {{ Seo::script(Seo::breadcrumbs(array_values(array_filter([
        ['الرئيسية', url('/')],
        ['المتجر', route('shop')],
        $category ? [$category->name, route('shop', ['category' => $category->slug])] : null,
    ])))) }}
@endpush

@section('content')
<section class="shop-hero container py-8 md:py-12">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="eyebrow">{{ $products->count() }} منتج</p>
            <h1 class="h2 mt-1">{{ $category?->name ?? ($term ? 'نتايج «'.$term.'»' : 'كل المنتجات') }}</h1>
        </div>
        <div class="flex w-full flex-wrap items-center gap-2 md:w-auto">
            <a href="{{ route('catalog') }}" class="btn-ghost h-12 shrink-0 px-4 text-sm"><x-icon name="grid" class="h-5 w-5"/>كتالوج للمشاركة</a>
            <form action="{{ route('shop') }}" class="relative min-w-0 flex-1 md:w-72 md:flex-none" role="search">
                @if ($category)<input type="hidden" name="category" value="{{ $category->slug }}">@endif
                <label for="shop-q" class="sr-only">دوّر على منتج</label>
                <input id="shop-q" name="q" value="{{ $term }}" placeholder="دوّر على منتج" class="field-light h-12 pe-11">
                <x-icon name="search" class="pointer-events-none absolute left-4 top-3.5 text-muted"/>
            </form>
        </div>
    </div>

    <nav class="chips-sticky no-scrollbar -mx-4 mt-4 flex gap-2 overflow-x-auto overscroll-x-contain px-4 py-2.5 backdrop-blur-xl md:mx-0 md:px-0" aria-label="الأقسام"
         x-data x-init="
            const cur = $el.querySelector('[aria-current]');
            if (!cur) return;
            const delta = cur.getBoundingClientRect().left - $el.getBoundingClientRect().left - ($el.clientWidth - cur.clientWidth) / 2;
            $el.scrollTo({ left: $el.scrollLeft + delta, behavior: 'auto' });
         ">
        <a href="{{ route('shop') }}" data-haptic @class(['tap shrink-0 rounded-full px-5 py-2.5 text-sm font-semibold', 'bg-gold text-night' => ! $category, 'border border-cream-400 bg-white text-ink hover:bg-cream-200' => $category]) @unless ($category) aria-current="page" @endunless>الكل</a>
        @foreach ($categories as $c)
            <a href="{{ route('shop', ['category' => $c->slug]) }}" data-haptic @class(['tap shrink-0 rounded-full px-5 py-2.5 text-sm font-semibold', 'bg-gold text-night' => $category?->id === $c->id, 'border border-cream-400 bg-white text-ink hover:bg-cream-200' => $category?->id !== $c->id]) @if ($category?->id === $c->id) aria-current="page" @endif>{{ $c->name }}</a>
        @endforeach
    </nav>

    @if ($products->isEmpty())
        <div class="panel mt-8 p-10 text-center">
            <p class="text-lg text-ink">مفيش منتجات بالاسم ده.</p>
            <a href="{{ wa_link('بدوّر على '.$term) }}" target="_blank" rel="noopener" class="btn-wa mt-4 h-12 px-6">اسألنا واتساب</a>
        </div>
    @else
        <div class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-5 lg:grid-cols-4">
            @foreach ($products as $p) @include('partials.product-card', ['p' => $p]) @endforeach
        </div>
    @endif
</section>
@endsection
