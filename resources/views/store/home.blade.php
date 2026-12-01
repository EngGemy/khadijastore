@extends('layouts.store')
@use('App\Support\Seo')
@section('title', site_text('seo_title_home'))

@php
    $faq = store_faq();
    $badges = setting_list('trust_badges');
    $steps = setting_list('order_steps');
@endphp

@push('head')
    @if ($heroImg = media_url(setting('hero_image')))<link rel="preload" as="image" href="{{ $heroImg }}" fetchpriority="high">@endif
@endpush

@push('jsonld')
    {{ Seo::script(Seo::itemList($top, 'الأكثر طلبًا من '.setting('store_name'))) }}
    @if ($faqLd = Seo::faq($faq)){{ Seo::script($faqLd) }}@endif
@endpush

@section('content')
{{-- ===================== MOBILE APP HOME (phones only) ===================== --}}
@php
    $slideDeals = $deals->take(3);
    $slideCount = 1 + $slideDeals->count();
@endphp
<div class="md:hidden">
    {{-- search pill: opens the full-screen search sheet --}}
    <div class="container pb-3 pt-3">
        <button type="button" x-data data-haptic @click="$store.search.show()" aria-label="بحث" class="ah-press flex h-12 w-full animate-rise items-center gap-3 rounded-2xl bg-cream/[.08] px-4 text-start text-[15px] text-cream/55 ring-1 ring-cream/10">
            <x-icon name="search" class="h-5 w-5 text-gold-light"/>دوّر على جينسنج، بروبوليس، ماتشا…
        </button>
    </div>

    {{-- hero carousel: swipe, auto-advance, scroll-driven scale --}}
    <section aria-label="العروض المميزة" class="animate-rise [animation-delay:.08s]"
        x-data="{
            i: 0, n: {{ $slideCount }}, t: null,
            init() { if (! matchMedia('(prefers-reduced-motion: reduce)').matches) this.play(); },
            play() { this.stop(); this.t = setInterval(() => this.go((this.i + 1) % this.n), 5200); },
            stop() { clearInterval(this.t); },
            go(k) { this.i = k; this.$refs.rail.children[k].scrollIntoView({ behavior: 'smooth', inline: 'start', block: 'nearest' }); },
            sync() { cancelAnimationFrame(this.raf); this.raf = requestAnimationFrame(() => {
                const r = this.$refs.rail, c = r.getBoundingClientRect(), rtl = getComputedStyle(r).direction === 'rtl'; let best = 0, d = 1e9;
                [...r.children].forEach((el, k) => { const b = el.getBoundingClientRect(), x = rtl ? Math.abs(b.right - (c.right - 16)) : Math.abs(b.left - (c.left + 16)); if (x < d) { d = x; best = k; } });
                this.i = best; }); }
        }"
        @pointerdown="stop()" @pointerup.debounce.4000ms="play()">
        <div x-ref="rail" @scroll.passive="sync()" class="ah-rail ah-start no-scrollbar flex gap-3 overflow-x-auto px-4 pb-1">
            {{-- slide 0: brand --}}
            <article class="w-[88%] shrink-0">
                <div class="relative h-[26rem] origin-center overflow-hidden rounded-[30px] bg-night-600 ring-1 ring-cream/10 transition duration-500 ease-out" :class="i === 0 ? 'scale-100' : 'scale-[.94] opacity-70'">
                    <img src="{{ media_url(setting('hero_image')) }}" alt="" class="absolute inset-0 h-full w-full object-cover" fetchpriority="high">
                    <div class="absolute inset-0 bg-night/55"></div>
                    <div class="absolute inset-x-0 bottom-0 p-5">
                        <p class="ah-glass inline-flex rounded-full px-3 py-1.5 text-[12px] font-semibold text-gold-light">{{ site_text('hero_badge') }}</p>
                        <h1 class="mt-3 font-display text-[2.35rem] font-extrabold leading-[1.1]">{{ setting('hero_title') }} <span class="text-gold-light">{{ setting('hero_highlight') }}</span></h1>
                        <p class="mt-2 line-clamp-2 text-[14px] leading-7 text-cream/80">{{ setting('hero_text') }}</p>
                        <div class="mt-4 flex gap-2.5">
                            <a href="{{ route('offers') }}" data-haptic class="btn-gold ah-press h-12 flex-1 font-display">عروض النهارده</a>
                            <a href="{{ route('shop') }}" data-haptic class="ah-glass ah-press grid h-12 place-items-center rounded-xl px-5 text-[14px] font-bold">المتجر</a>
                        </div>
                    </div>
                </div>
            </article>

            {{-- slides 1..n: today's deals --}}
            @foreach ($slideDeals as $d)
                @php $q = ['id' => $d->id, 'name' => $d->product->name, 'variant' => $d->name.($d->note ? ' · '.$d->note : ''), 'price' => $d->price, 'image' => $d->image_url, 'wa' => wa_link('عايز أطلب '.$d->label)]; @endphp
                <article class="w-[88%] shrink-0">
                    <div class="ah-skel relative h-[26rem] origin-center overflow-hidden rounded-[30px] ring-1 ring-cream/10 transition duration-500 ease-out" :class="i === {{ $loop->iteration }} ? 'scale-100' : 'scale-[.94] opacity-70'">
                        <a href="{{ route('product', $d->product) }}" class="absolute inset-0" aria-label="{{ $d->label }}">
                            <img src="{{ $d->image_url }}" alt="{{ $d->label }}" width="640" height="640" @if ($loop->first) fetchpriority="low" @else loading="lazy" @endif decoding="async" class="h-full w-full object-cover">
                        </a>
                        @if ($d->saving)<span class="absolute right-4 top-4 rounded-full bg-clay px-3.5 py-1.5 text-[13px] font-bold text-white">وفّر {{ number_format($d->saving) }} جنيه</span>@endif
                        <div class="ah-glass absolute inset-x-3 bottom-3 flex items-end justify-between gap-3 rounded-[22px] p-4">
                            <div class="min-w-0">
                                <p class="truncate text-[12px] font-bold text-gold-light">{{ $d->product->name }}</p>
                                <h2 class="truncate font-display text-xl font-bold leading-tight">{{ $d->name }}</h2>
                                <div class="mt-1 flex items-baseline gap-2"><b class="font-display text-[1.7rem] leading-none text-gold-light">{{ number_format($d->price) }}</b><span class="text-xs">جنيه</span>@if ($d->old_price)<s class="text-xs text-cream/45">{{ number_format($d->old_price) }}</s>@endif</div>
                            </div>
                            <button type="button" x-data data-haptic @click="$store.quick.show(@js($q))" class="btn-gold ah-press h-12 shrink-0 px-5 font-display">اطلب</button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        {{-- pagination pills --}}
        <div class="mt-3 flex justify-center gap-1.5" aria-hidden="true">
            @for ($k = 0; $k < $slideCount; $k++)
                <button type="button" tabindex="-1" @click="go({{ $k }})" class="h-1.5 rounded-full transition-all duration-300" :class="i === {{ $k }} ? 'w-6 bg-gold' : 'w-1.5 bg-cream/25'"></button>
            @endfor
        </div>
    </section>

    {{-- trust chips --}}
    @if ($badges)
    <ul class="ah-rail ah-start no-scrollbar mt-4 flex gap-2 overflow-x-auto px-4">
        @foreach ($badges as $b)
            <li class="flex h-10 shrink-0 items-center gap-2 rounded-full bg-cream/[.07] px-3.5 text-[13px] font-semibold text-cream/90 ring-1 ring-cream/10"><x-icon :name="$b['icon'] ?? 'check'" class="h-[18px] w-[18px] text-gold-light"/>{{ $b['text'] ?? '' }}</li>
        @endforeach
    </ul>
    @endif

    {{-- categories: 2-up tiles --}}
    @if ($categories->isNotEmpty())
    <section class="container ah-up mt-7">
        <h2 class="mb-3 font-display text-xl font-extrabold">الأقسام</h2>
        <div class="grid grid-cols-2 gap-2.5">
            @foreach ($categories as $c)
                <a href="{{ route('shop', ['category' => $c->slug]) }}" data-haptic class="ah-press flex h-[72px] items-center gap-3 overflow-hidden rounded-[20px] bg-cream/[.07] pe-3 ring-1 ring-cream/10">
                    <span class="ah-skel h-full w-[72px] shrink-0 overflow-hidden"><img src="{{ $c->image_url }}" alt="" width="144" height="144" loading="lazy" decoding="async" class="h-full w-full object-cover"></span>
                    <span class="text-[14px] font-bold leading-tight">{{ $c->name }}</span>
                </a>
            @endforeach
        </div>
    </section>
    @endif

    {{-- deals rail --}}
    @if ($deals->isNotEmpty())
    <section class="ah-up mt-8">
        <div class="container mb-3 flex items-center justify-between">
            <h2 class="font-display text-xl font-extrabold">عروض النهارده</h2>
            <a href="{{ route('offers') }}" class="flex items-center gap-1 text-[13px] font-semibold text-gold-light">الكل<x-icon name="next" class="h-4 w-4"/></a>
        </div>
        <div class="ah-rail ah-start no-scrollbar flex gap-3 overflow-x-auto px-4 pb-1">
            @foreach ($deals as $d) @include('partials.app-deal-card', ['d' => $d]) @endforeach
        </div>
    </section>
    @endif

    {{-- featured product: tap-to-play video --}}
    @if ($featured && $featured->video)
    <section class="container ah-up mt-8">
        <h2 class="mb-3 font-display text-xl font-extrabold">منتج الأسبوع</h2>
        <div x-data="{ on: false }" class="overflow-hidden rounded-[28px] bg-cream/[.07] ring-1 ring-cream/10">
            <div class="relative aspect-[4/5] bg-black">
                <img src="{{ $featured->poster_url }}" alt="{{ $featured->name }}" loading="lazy" decoding="async" class="absolute inset-0 h-full w-full object-cover">
                <video x-ref="v" x-cloak x-show="on" src="{{ $featured->video_url }}" controls playsinline preload="none" class="absolute inset-0 h-full w-full bg-black object-cover"></video>
                <button type="button" x-show="!on" data-haptic @click="on = true; $nextTick(() => $refs.v.play())" aria-label="شغّل فيديو {{ $featured->name }}" class="absolute inset-0 grid place-items-center">
                    <span class="ah-glass ah-press grid h-[72px] w-[72px] place-items-center rounded-full animate-ring"><x-icon name="play" class="h-7 w-7 text-cream"/></span>
                </button>
            </div>
            <div class="p-4">
                <h3 class="font-display text-[1.35rem] font-extrabold leading-tight">{{ $featured->name }}</h3>
                <p class="mt-1 line-clamp-2 text-[14px] leading-7 text-cream/75">{{ $featured->description ?: $featured->subtitle }}</p>
                <div class="mt-3.5 flex gap-2.5">
                    <a href="{{ route('product', $featured) }}" data-haptic class="btn-gold ah-press h-12 flex-1 font-display">@if ($fv = $featured->default_variant){{ number_format($fv->price ?? 0) }} جنيه · @endif شوف المنتج</a>
                    <a href="{{ wa_link('عايز أطلب '.$featured->name) }}" target="_blank" rel="noopener" aria-label="اطلب واتساب" class="btn-wa ah-press h-12 w-12"><x-icon name="wa" class="h-6 w-6"/></a>
                </div>
            </div>
        </div>
    </section>
    @endif

    {{-- top products: 2-up grid --}}
    <section class="container mt-8">
        <div class="ah-up mb-3 flex items-center justify-between">
            <h2 class="font-display text-xl font-extrabold">الأكثر طلبًا</h2>
            <a href="{{ route('shop') }}" class="flex items-center gap-1 text-[13px] font-semibold text-gold-light">المتجر<x-icon name="next" class="h-4 w-4"/></a>
        </div>
        <div class="grid grid-cols-2 gap-x-3 gap-y-5">
            @foreach ($top as $p) @include('partials.app-product-card', ['p' => $p]) @endforeach
        </div>
    </section>

    {{-- how to order: vertical timeline --}}
    <section class="container ah-up mt-10">
        <h2 class="mb-4 font-display text-xl font-extrabold">{{ site_text('order_steps_title') }}</h2>
        <ol class="relative space-y-5 before:absolute before:bottom-3 before:top-3 before:right-[19px] before:w-px before:bg-cream/15">
            @foreach ($steps as $i => $s)
                <li class="relative flex gap-4">
                    <b @class(['relative z-10 grid h-10 w-10 shrink-0 place-items-center rounded-full font-display text-[15px]', 'bg-gold text-night' => $loop->last, 'bg-night text-gold-light ring-1 ring-gold/60' => ! $loop->last])>{{ $i + 1 }}</b>
                    <div class="pt-0.5"><h3 class="font-display text-[17px] font-bold">{{ $s['title'] ?? '' }}</h3><p class="mt-0.5 text-[14px] leading-7 text-cream/70">{{ $s['text'] ?? '' }}</p></div>
                </li>
            @endforeach
        </ol>
    </section>
</div>

{{-- ===================== DESKTOP / TABLET ===================== --}}
<div class="hidden md:block">
{{-- ===================== HERO ===================== --}}
<section class="relative flex min-h-[560px] items-center overflow-hidden md:min-h-[660px]">
    <img src="{{ media_url(setting('hero_image')) }}" alt="" class="absolute inset-0 h-full w-full object-cover" fetchpriority="high">
    <div class="absolute inset-0 bg-night/70"></div>

    <div class="container relative grid items-center gap-10 py-14 md:grid-cols-[1.4fr_1fr]">
        <div>
            <p class="inline-flex animate-rise rounded-full border border-gold/60 px-3.5 py-1.5 text-[13px] font-semibold text-gold-light">{{ site_text('hero_badge') }}</p>
            <h1 class="mt-4 animate-rise font-display text-[2.4rem] font-extrabold leading-[1.1] [animation-delay:.12s] md:text-7xl">{{ setting('hero_title') }}<br><span class="text-gold-light">{{ setting('hero_highlight') }}</span></h1>
            <p class="mt-4 max-w-xl animate-rise text-base leading-8 text-cream/85 [animation-delay:.24s] md:text-lg">{{ setting('hero_text') }}</p>
            <div class="mt-7 flex animate-rise flex-wrap gap-3 [animation-delay:.3s]">
                <a href="{{ route('offers') }}" class="btn-gold h-14 px-7 font-display text-base md:text-lg">عروض النهارده</a>
                <a href="{{ route('shop') }}" class="btn-ghost h-14 px-6">كل المنتجات</a>
            </div>
            <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-cream/90">
                @foreach ($badges as $b)
                    <li class="flex items-center gap-2"><x-icon :name="$b['icon'] ?? 'check'" class="text-gold-light"/>{{ $b['text'] ?? '' }}</li>
                @endforeach
            </ul>
        </div>

        @if (setting('hero_video'))
        <div class="relative mx-auto hidden w-[280px] md:block">
            <div class="aspect-[9/16] rounded-[30px] bg-night p-2 ring-1 ring-cream/25">
                <video src="{{ media_url(setting('hero_video')) }}" autoplay muted loop playsinline preload="none" class="h-full w-full rounded-[24px] bg-black object-cover" aria-label="فيديو العرض"></video>
            </div>
            @if ($deals->first())
                @php $d = $deals->first(); @endphp
                <button type="button" x-data @click="$store.quick.show(@js(['id' => $d->id, 'name' => $d->product->name, 'variant' => $d->name.($d->note ? ' · '.$d->note : ''), 'price' => $d->price, 'image' => $d->image_url, 'wa' => wa_link('عايز أطلب '.$d->label)]))"
                        class="absolute -bottom-5 -right-8 rounded-2xl bg-cream px-4 py-3 text-right text-ink transition hover:-translate-y-1">
                    <span class="block text-xs font-bold text-clay">{{ $d->name }} · اطلب بضغطة</span>
                    <span class="font-display text-xl font-extrabold">{{ number_format($d->price) }} @if ($d->old_price)<s class="text-sm font-medium text-ink/45">{{ number_format($d->old_price) }}</s>@endif</span>
                </button>
            @endif
        </div>
        @endif
    </div>
</section>

{{-- ===================== CATEGORIES ===================== --}}
@if ($categories->isNotEmpty())
<section class="container -mt-2">
    <div class="no-scrollbar flex gap-5 overflow-x-auto px-1 pb-3 pt-4 md:gap-7">
        @foreach ($categories as $c)
            <a href="{{ route('shop', ['category' => $c->slug]) }}"
               class="group w-20 shrink-0 animate-rise text-center text-[13px] font-semibold md:w-24 [animation-delay:var(--d)]"
               style="--d: {{ $loop->index * 110 + 120 }}ms">
                <span class="mx-auto mb-2.5 block h-[72px] w-[72px] overflow-hidden rounded-full border-2 border-cream/25 bg-night transition duration-300 group-hover:border-gold md:h-20 md:w-20">
                    <img src="{{ $c->image_url }}" alt="{{ $c->name }}" width="160" height="160" loading="lazy" decoding="async"
                         class="h-full w-full object-cover object-center transition duration-500 group-hover:scale-105">
                </span>
                <span class="block transition duration-300 group-hover:text-gold-light">{{ $c->name }}</span>
            </a>
        @endforeach
    </div>
</section>
@endif

{{-- ===================== DEALS ===================== --}}
@if ($deals->isNotEmpty())
<section class="container py-10 md:py-16">
    <div class="mb-6 flex items-end justify-between gap-3">
        <div><p class="eyebrow">لفترة محدودة</p><h2 class="h2 mt-1">عروض النهارده</h2></div>
        <a href="{{ route('offers') }}" class="text-[15px] text-gold-light hover:underline">كل العروض ←</a>
    </div>
    <div class="no-scrollbar -mx-4 flex snap-x snap-mandatory gap-4 overflow-x-auto px-4 md:mx-0 md:grid md:grid-cols-3 md:overflow-visible md:px-0">
        @foreach ($deals->take(3) as $d) @include('partials.deal-card', ['d' => $d, 'flat' => true]) @endforeach
    </div>
</section>
@endif

{{-- ===================== FEATURED PRODUCT VIDEO ===================== --}}
@if ($featured && $featured->video)
<section class="container pb-10 md:pb-16">
    <div class="flex flex-col items-center gap-8 rounded-[34px] border border-cream/10 bg-night-700 p-6 md:flex-row md:gap-12 md:p-12">
        <div class="aspect-[9/16] w-56 shrink-0 overflow-hidden rounded-[28px] ring-1 ring-gold/50 md:w-60">
            <video src="{{ $featured->video_url }}" poster="{{ $featured->poster_url }}" controls muted playsinline preload="none" class="h-full w-full bg-black object-cover"></video>
        </div>
        <div class="flex-1 text-center md:text-right">
            <p class="eyebrow">منتج الأسبوع</p>
            <h2 class="h2 mt-2">{{ $featured->name }}</h2>
            <p class="mt-3 text-base leading-8 text-cream/85 md:text-lg">{{ $featured->description ?: $featured->subtitle }}</p>
            @if ($featured->benefits)
                <ul class="mt-5 grid gap-2 text-right text-[15px] sm:grid-cols-2">
                    @foreach (array_slice($featured->benefits, 0, 4) as $b)<li class="flex items-start gap-2 rounded-2xl bg-cream/[.07] px-4 py-3"><x-icon name="check" class="mt-0.5 shrink-0 text-gold-light"/>{{ $b }}</li>@endforeach
                </ul>
            @endif
            <div class="mt-6 flex flex-wrap justify-center gap-3 md:justify-start">
                <a href="{{ route('product', $featured) }}" class="btn-gold h-14 px-7 font-display">@if ($fv = $featured->default_variant){{ number_format($fv->price ?? 0) }} @if ($fv->old_price) بدل {{ number_format($fv->old_price) }} @endif · @endif شوف المنتج</a>
                <a href="{{ wa_link('عايز أطلب '.$featured->name) }}" target="_blank" rel="noopener" class="btn-wa h-14 px-6">اطلب واتساب</a>
            </div>
        </div>
    </div>
</section>
@endif

{{-- ===================== TOP PRODUCTS ===================== --}}
<section class="container pb-12 md:pb-16">
    <div class="mb-5 flex items-end justify-between"><h2 class="h2">الأكثر طلبًا</h2><a href="{{ route('shop') }}" class="text-[15px] text-gold-light hover:underline">المتجر ←</a></div>
    <div class="grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-5">
        @foreach ($top as $p) @include('partials.product-card', ['p' => $p]) @endforeach
    </div>
</section>

{{-- ===================== HOW TO ORDER ===================== --}}
<section class="bg-cream text-ink">
    <div class="container py-12 md:py-16">
        <h2 class="h2 mb-8 text-center text-leaf">{{ site_text('order_steps_title') }}</h2>
        <ol @class(['grid gap-4', 'md:grid-cols-2' => count($steps) === 2, 'md:grid-cols-3' => count($steps) === 3, 'md:grid-cols-4' => count($steps) >= 4])>
            @foreach ($steps as $i => $s)
                @php $last = $loop->last; @endphp
                <li @class(['rounded-3xl p-6', 'bg-white' => ! $last, 'bg-leaf text-cream' => $last])>
                    <b class="font-display text-4xl {{ $last ? 'text-gold-light' : 'text-gold' }}">0{{ $i + 1 }}</b>
                    <h3 class="mt-2 font-display text-xl font-bold">{{ $s['title'] ?? '' }}</h3>
                    <p class="mt-1 leading-7 {{ $last ? 'text-cream/85' : 'text-ink/70' }}">{{ $s['text'] ?? '' }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

</div>

{{-- ===================== REVIEWS (approved + featured only) ===================== --}}
@if ($reviews->isNotEmpty())
<section class="container py-12 md:py-16">
    <p class="eyebrow">ناس زيك جربت</p>
    <h2 class="h2 mb-6 mt-1">آراء عملاء سند</h2>
    <div class="no-scrollbar -mx-4 flex snap-x gap-4 overflow-x-auto px-4 md:mx-0 md:grid md:grid-cols-4 md:px-0">
        @foreach ($reviews as $r)<div class="w-72 shrink-0 snap-start md:w-auto">@include('partials.review-card', ['r' => $r, 'light' => true, 'showProduct' => true])</div>@endforeach
    </div>
</section>
@endif

{{-- ===================== BRAND FILM ===================== --}}
@if (setting('brand_video'))
<section class="container pb-12 md:pb-16">
    <div class="flex flex-col items-center gap-8 rounded-[34px] bg-black p-6 md:flex-row md:p-12">
        <div class="flex-1 text-center md:text-right">
            <p class="eyebrow">{{ site_text('brand_eyebrow') }}</p>
            <h2 class="h2 mt-2">{{ site_text('brand_title') }}</h2>
            <p class="mt-3 text-lg leading-8 text-cream/80">{{ site_text('brand_text') }}</p>
        </div>
        <div class="aspect-[9/16] w-52 overflow-hidden rounded-[26px] ring-1 ring-cream/20">
            <video src="{{ media_url(setting('brand_video')) }}" controls muted playsinline preload="none" class="h-full w-full object-cover"></video>
        </div>
    </div>
</section>
@endif

{{-- ===================== ABOUT + FAQ (server-rendered answers for people, Google and AI assistants) ===================== --}}
<section class="container pb-12 md:pb-16" aria-labelledby="about-title">
    <div class="grid gap-8 md:grid-cols-2 md:gap-12">
        <div>
            <p class="eyebrow">مين هو {{ setting('store_name') }}؟</p>
            <h2 id="about-title" class="h2 mt-1">{{ site_text('home_about_title') }}</h2>
            <p class="mt-4 leading-8 text-cream/85">{{ site_text('home_about_text', ['products' => $top->take(6)->pluck('name')->implode('، ') ?: 'الأعشاب والجذور الطبيعية']) }}</p>
            <dl class="mt-6 grid gap-3 text-[15px] sm:grid-cols-2">
                @foreach (array_slice(setting_list('about_facts'), 0, 4) as $f)
                    <div class="rounded-2xl bg-cream/[.06] px-4 py-3"><dt class="text-xs font-bold text-gold-light">{{ $f['label'] ?? '' }}</dt><dd class="mt-0.5">{{ $f['value'] ?? '' }}</dd></div>
                @endforeach
            </dl>
            <p class="mt-4 text-xs leading-6 text-cream/55">{{ site_text('disclaimer') }}</p>
        </div>

        @if ($faq->isNotEmpty())
        <div>
            <h2 class="font-display text-2xl font-bold">أسئلة بتتسأل كتير</h2>
            <div class="mt-4 space-y-2">
                @foreach ($faq as $f)
                    <details class="group rounded-2xl bg-cream/[.06]" @if ($loop->first) open @endif>
                        <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 px-5 font-semibold [&::-webkit-details-marker]:hidden">{{ $f['q'] }}<span class="text-xl text-gold-light transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                        <p class="px-5 pb-4 leading-8 text-cream/85">{{ $f['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</section>
@endsection
