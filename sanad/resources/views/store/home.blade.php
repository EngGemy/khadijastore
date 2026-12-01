@extends('layouts.store')
@use('App\Support\Seo')
@section('title', title_limit(site_text('seo_title_home'), 60))

@php
    $faq = store_faq();
    $badges = setting_list('trust_badges');
    $steps = setting_list('order_steps');
    $heroDeals = $deals->take(5);
@endphp

@push('head')
    @if ($first = $heroDeals->first())
        <link rel="preload" as="image" href="{{ $first->image_url }}" fetchpriority="high">
    @elseif ($heroImg = media_url(setting('hero_image')))
        <link rel="preload" as="image" href="{{ $heroImg }}" fetchpriority="high">
    @endif
@endpush

@push('jsonld')
    {{ Seo::script(Seo::itemList($top, 'الأكثر طلبًا من '.setting('store_name'))) }}
    @if ($faqLd = Seo::faq($faq)){{ Seo::script($faqLd) }}@endif
@endpush

@section('content')

{{-- 1) Hero slider from live offers --}}
<section aria-label="عروض سند" class="relative overflow-hidden bg-night"
    x-data="{
        i: 0, n: {{ max(1, $heroDeals->count()) }}, t: null, raf: null, io: null,
        visible: false, paused: false, reduce: matchMedia('(prefers-reduced-motion: reduce)').matches,
        init() {
            if (this.n <= 1 || this.reduce) return;
            this.io = new IntersectionObserver(([e]) => {
                this.visible = !!(e?.isIntersecting && e.intersectionRatio >= 0.35);
                this.visible ? this.play() : this.stop();
            }, { threshold: [0, 0.35, 0.6] });
            this.io.observe(this.$el);
            const onVis = () => { document.hidden ? this.stop() : this.play(); };
            document.addEventListener('visibilitychange', onVis);
            return () => { this.stop(); this.io?.disconnect(); document.removeEventListener('visibilitychange', onVis); };
        },
        play() {
            if (this.reduce || this.n <= 1 || !this.visible || this.paused || document.hidden) return;
            this.stop();
            this.t = setInterval(() => this.go((this.i + 1) % this.n), 5200);
        },
        stop() { clearInterval(this.t); this.t = null; },
        go(k) {
            this.i = ((k % this.n) + this.n) % this.n;
            const r = this.$refs.rail, el = r?.children[this.i];
            if (!r || !el) return;
            // Scroll the track only (never the window — that yanks the page while reading).
            const delta = el.getBoundingClientRect().left - r.getBoundingClientRect().left;
            r.scrollTo({ left: r.scrollLeft + delta, behavior: this.reduce ? 'auto' : 'smooth' });
        },
        sync() {
            cancelAnimationFrame(this.raf);
            this.raf = requestAnimationFrame(() => {
                const r = this.$refs.rail; if (!r) return;
                const c = r.getBoundingClientRect();
                const rtl = getComputedStyle(r).direction === 'rtl';
                let best = 0, d = 1e9;
                [...r.children].forEach((el, k) => {
                    const b = el.getBoundingClientRect();
                    const x = rtl ? Math.abs(b.right - c.right) : Math.abs(b.left - c.left);
                    if (x < d) { d = x; best = k; }
                });
                this.i = best;
            });
        },
        pause() { this.paused = true; this.stop(); },
        resume() { this.paused = false; this.play(); },
    }"
    @pointerdown="pause()" @pointerup="resume()" @pointercancel="resume()"
    @mouseenter="pause()" @mouseleave="resume()">
    <div x-ref="rail" @scroll.passive="sync()" class="no-scrollbar flex snap-x snap-mandatory overflow-x-auto overscroll-x-contain">
        @forelse ($heroDeals as $d)
            @php $accent = offer_accent($d); $q = quick_item($d->product, $d); @endphp
            <article class="relative min-w-full shrink-0 snap-center" style="background: linear-gradient(135deg, {{ $accent }}33 0%, #0E1A07 70%)">
                <div class="container grid items-center gap-6 py-10 md:grid-cols-2 md:gap-12 md:py-16">
                    <div class="relative order-1 md:order-2">
                        <div class="absolute inset-6 rounded-full opacity-35 blur-3xl" style="background: {{ $accent }}" aria-hidden="true"></div>
                        <div class="relative mx-auto aspect-[4/3] max-w-xl overflow-hidden rounded-[20px] bg-cream/10 shadow-soft">
                            <img src="{{ $d->image_url }}" alt="{{ $d->name }}{{ $d->note ? ' — '.$d->note : '' }}" width="800" height="600"
                                 @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif decoding="async" class="h-full w-full object-cover">
                        </div>
                    </div>
                    <div class="order-2 space-y-4 md:order-1">
                        <p class="inline-flex items-center gap-2 rounded-full bg-cream/10 px-3 py-1.5 text-sm font-bold text-gold-light ring-1 ring-cream/15">
                            <span class="h-2.5 w-2.5 rounded-full" style="background: {{ $accent }}" aria-hidden="true"></span>
                            عروض النهارده
                        </p>
                        @if ($loop->first)
                            <h1 class="font-display text-3xl font-extrabold leading-tight md:text-5xl">{{ $d->name }}</h1>
                        @else
                            <h2 class="font-display text-3xl font-extrabold leading-tight md:text-5xl">{{ $d->name }}</h2>
                        @endif
                        @if ($d->note)<p class="text-base leading-8 text-cream/80 md:text-lg">{{ $d->note }}</p>@endif
                        <div class="flex flex-wrap items-baseline gap-3">
                            <b class="font-display text-4xl text-gold-light">{{ money($d->price) }}</b>
                            @if ($d->old_price)<s class="text-cream/50">{{ money($d->old_price) }}</s>@endif
                            @if ($d->saving)<span class="rounded-full px-3 py-1 text-sm font-bold text-white" style="background: {{ $accent }}">وفّر {{ money($d->saving) }}</span>@endif
                        </div>
                        <div class="flex flex-wrap gap-3 pt-1">
                            <a href="{{ route('offers') }}" class="btn-gold h-12 px-6 font-display">شوف العروض</a>
                            @if ($q)
                                <button type="button" x-data @click="$store.quick.show(@js($q))" class="btn-ghost h-12 px-5">اطلب العرض</button>
                            @endif
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <article class="relative min-w-full shrink-0">
                <img src="{{ media_url(setting('hero_image')) }}" alt="{{ setting('store_name') }}" class="absolute inset-0 h-full w-full object-cover" fetchpriority="high">
                <div class="absolute inset-0 bg-night/70"></div>
                <div class="container relative py-16 md:py-24">
                    <p class="inline-flex rounded-full border border-gold/60 px-3.5 py-1.5 text-[13px] font-semibold text-gold-light">{{ site_text('hero_badge') }}</p>
                    <h1 class="mt-4 font-display text-4xl font-extrabold leading-tight md:text-6xl">{{ setting('hero_title') }} <span class="text-gold-light">{{ setting('hero_highlight') }}</span></h1>
                    <p class="mt-4 max-w-xl text-base leading-8 text-cream/85 md:text-lg">{{ setting('hero_text') }}</p>
                    <div class="mt-7 flex flex-wrap gap-3">
                        <a href="{{ route('offers') }}" class="btn-gold h-12 px-6 font-display">شوف العروض</a>
                        <a href="{{ route('shop') }}" class="btn-ghost h-12 px-5">المتجر</a>
                    </div>
                </div>
            </article>
        @endforelse
    </div>
    @if ($heroDeals->count() > 1)
        <div class="absolute inset-x-0 bottom-4 flex justify-center gap-2" role="tablist" aria-label="اختار العرض">
            @foreach ($heroDeals as $k => $_)
                <button type="button" role="tab" @click="go({{ $k }})" :aria-selected="i === {{ $k }}" class="grid h-6 w-6 place-items-center" aria-label="شريحة {{ $k + 1 }}">
                    <span class="block h-2.5 rounded-full transition-all" :class="i === {{ $k }} ? 'w-7 bg-gold' : 'w-2.5 bg-cream/30'"></span>
                </button>
            @endforeach
        </div>
    @endif
</section>

{{-- 2) Trust strip --}}
@if ($badges)
<section aria-label="مميزات سند" class="section-cream">
    <div class="container">
        <ul class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($badges as $b)
                <li class="flex min-h-[72px] items-start gap-3 rounded-[20px] bg-white p-4 shadow-card">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-leaf/10 text-leaf"><x-icon :name="$b['icon'] ?? 'check'" class="h-6 w-6"/></span>
                    <span>
                        <span class="block font-display font-bold leading-tight text-leaf">{{ $b['text'] ?? '' }}</span>
                    </span>
                </li>
            @endforeach
        </ul>
    </div>
</section>
@endif

{{-- 3) Categories --}}
@if ($categories->isNotEmpty())
<section class="section">
    <div class="container">
        <h2 class="h2 mb-5">الأقسام</h2>
        <div class="grid grid-cols-2 gap-3 md:grid-cols-6 md:gap-4">
            @foreach ($categories as $c)
                <a href="{{ route('shop', ['category' => $c->slug]) }}" class="group overflow-hidden rounded-[20px] bg-cream/[.07] ring-1 ring-cream/10 transition hover:ring-gold/50">
                    <span class="block aspect-square overflow-hidden bg-night-700">
                        <img src="{{ $c->image_url }}" alt="قسم {{ $c->name }}" width="240" height="240" loading="lazy" decoding="async" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                    </span>
                    <span class="block px-2 py-3 text-center text-[14px] font-bold">{{ $c->name }}</span>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- 4) عروض النهارده carousel --}}
@if ($deals->isNotEmpty())
<section class="section border-t border-cream/10">
    <div class="container mb-5 flex items-end justify-between gap-3">
        <div>
            <p class="eyebrow">لفترة محدودة</p>
            <h2 class="h2 mt-1">عروض النهارده</h2>
        </div>
        <a href="{{ route('offers') }}" class="text-[15px] font-semibold text-gold-light hover:underline">كل العروض</a>
    </div>
    <div class="no-scrollbar flex snap-x snap-mandatory gap-4 overflow-x-auto overscroll-x-contain px-4 pb-2 md:container md:grid md:grid-cols-3 md:overflow-visible md:px-4 lg:px-6">
        @foreach ($deals as $d)
            @include('partials.deal-card', ['d' => $d, 'carousel' => true])
        @endforeach
    </div>
</section>
@endif

{{-- 5) Featured product with video --}}
@if ($featured)
<section class="section-cream">
    <div class="container">
        <p class="eyebrow text-leaf">منتج الأسبوع</p>
        <div class="mt-4 flex flex-col items-stretch gap-8 md:flex-row md:items-center md:gap-12">
            <div class="relative mx-auto aspect-[4/5] w-full max-w-sm overflow-hidden rounded-[20px] bg-black shadow-soft md:mx-0 md:w-72">
                @if ($featured->video)
                    <div x-data="{ on: false }" class="absolute inset-0">
                        <img src="{{ $featured->poster_url }}" alt="فيديو {{ $featured->name }}" class="absolute inset-0 h-full w-full object-cover" loading="lazy" decoding="async">
                        <video x-ref="v" x-cloak x-show="on" src="{{ $featured->video_url }}" poster="{{ $featured->poster_url }}" controls playsinline preload="none" class="absolute inset-0 h-full w-full bg-black object-cover"></video>
                        <button type="button" x-show="!on" @click="on = true; $nextTick(() => $refs.v.play())" aria-label="شغّل فيديو {{ $featured->name }}" class="absolute inset-0 grid place-items-center">
                            <span class="grid h-16 w-16 place-items-center rounded-full bg-night/70 text-cream ring-2 ring-gold"><x-icon name="play" class="h-7 w-7"/></span>
                        </button>
                    </div>
                @else
                    <img src="{{ $featured->cover }}" alt="{{ $featured->name }}" class="h-full w-full object-cover" loading="lazy" decoding="async">
                @endif
            </div>
            <div class="flex-1 text-center md:text-right">
                <h2 class="h2 text-leaf">{{ $featured->name }}</h2>
                @if ($featured->subtitle || $featured->description)
                    <p class="mt-3 text-base leading-8 text-muted md:text-lg">{{ $featured->subtitle ?: \Illuminate\Support\Str::limit($featured->description, 160) }}</p>
                @endif
                <div class="mt-6 flex flex-wrap justify-center gap-3 md:justify-start">
                    <a href="{{ route('product', $featured) }}" class="btn-leaf h-12 px-6 font-display">
                        @if ($fv = $featured->default_variant){{ money($fv->price) }} · @endif شوف المنتج
                    </a>
                    <a href="{{ wa_link('عايز أطلب '.$featured->name) }}" target="_blank" rel="noopener" class="btn-wa h-12 px-5">اطلب واتساب</a>
                </div>
            </div>
        </div>
    </div>
</section>
@endif

{{-- 6) Best sellers --}}
<section class="section">
    <div class="container">
        <div class="mb-5 flex items-end justify-between gap-3">
            <h2 class="h2">الأكثر طلبًا</h2>
            <a href="{{ route('shop') }}" class="text-[15px] font-semibold text-gold-light hover:underline">المتجر</a>
        </div>
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-5">
            @foreach ($top as $p) @include('partials.product-card', ['p' => $p]) @endforeach
        </div>
    </div>
</section>

{{-- 7) 3 steps --}}
@if ($steps)
<section class="section-cream">
    <div class="container">
        <h2 class="h2 mb-8 text-center text-leaf">{{ site_text('order_steps_title') }}</h2>
        <ol @class(['grid gap-4', 'md:grid-cols-2' => count($steps) === 2, 'md:grid-cols-3' => count($steps) === 3 || count($steps) >= 4])>
            @foreach ($steps as $i => $s)
                <li @class(['rounded-[20px] p-6 shadow-card', 'bg-leaf text-cream' => $loop->last, 'bg-white' => ! $loop->last])>
                    <b class="font-display text-4xl {{ $loop->last ? 'text-gold-light' : 'text-gold' }}">{{ $i + 1 }}</b>
                    <h3 class="mt-2 font-display text-xl font-bold">{{ $s['title'] ?? '' }}</h3>
                    <p class="mt-1 leading-7 {{ $loop->last ? 'text-cream/85' : 'text-muted' }}">{{ $s['text'] ?? '' }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>
@endif

{{-- 8) Brand story --}}
<section class="section" aria-labelledby="about-title">
    <div class="container grid gap-8 md:grid-cols-2 md:gap-12">
        <div>
            <p class="eyebrow">مين هو {{ setting('store_name') }}؟</p>
            <h2 id="about-title" class="h2 mt-1">{{ site_text('home_about_title') }}</h2>
            <p class="mt-4 leading-8 text-cream/85">{{ site_text('home_about_text', ['products' => $top->take(6)->pluck('name')->implode('، ') ?: 'الأعشاب والجذور الطبيعية']) }}</p>
            <p class="mt-4 text-xs leading-6 text-cream/55">{{ site_text('disclaimer') }}</p>
        </div>
        @if (setting('brand_video'))
            <div class="overflow-hidden rounded-[20px] bg-black ring-1 ring-cream/15">
                <video src="{{ media_url(setting('brand_video')) }}" controls muted playsinline preload="none" poster="{{ media_url(setting('hero_image')) }}" class="aspect-video w-full object-cover" aria-label="فيديو {{ setting('store_name') }}"></video>
            </div>
        @elseif ($faq->isNotEmpty())
            <div>
                <h2 class="font-display text-2xl font-bold">أسئلة بتتسأل كتير</h2>
                <div class="mt-4 space-y-2">
                    @foreach ($faq->take(4) as $f)
                        <details class="group rounded-[20px] bg-cream/[.06]" @if ($loop->first) open @endif>
                            <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 px-5 text-[15px] font-semibold [&::-webkit-details-marker]:hidden">{{ $f['q'] }}<span class="text-xl text-gold-light transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                            <p class="px-5 pb-4 leading-8 text-cream/85">{{ $f['a'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>

{{-- 9) FAQ (if brand video took the side slot) --}}
@if ($faq->isNotEmpty() && setting('brand_video'))
<section class="section border-t border-cream/10">
    <div class="container max-w-3xl">
        <h2 class="h2 mb-5">أسئلة بتتسأل كتير</h2>
        <div class="space-y-2">
            @foreach ($faq as $f)
                <details class="group rounded-[20px] bg-cream/[.06]">
                    <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 px-5 text-[15px] font-semibold [&::-webkit-details-marker]:hidden">{{ $f['q'] }}<span class="text-xl text-gold-light transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                    <p class="px-5 pb-4 leading-8 text-cream/85">{{ $f['a'] }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Reviews --}}
@if ($reviews->isNotEmpty())
<section class="section border-t border-cream/10">
    <div class="container">
        <p class="eyebrow">ناس زيك جربت</p>
        <h2 class="h2 mb-6 mt-1">آراء عملاء سند</h2>
        <div class="no-scrollbar -mx-4 flex snap-x gap-4 overflow-x-auto px-4 md:mx-0 md:grid md:grid-cols-4 md:px-0">
            @foreach ($reviews as $r)
                <div class="w-72 shrink-0 snap-start md:w-auto">@include('partials.review-card', ['r' => $r, 'light' => true, 'showProduct' => true])</div>
            @endforeach
        </div>
    </div>
</section>
@endif

@endsection
