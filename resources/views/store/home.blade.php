@extends('layouts.store')
@use('App\Support\Seo')
@section('title', title_limit(site_text('seo_title_home'), 60))

@php
    use App\Support\Audience;
    $faq = store_faq();
    $badges = setting_list('trust_badges');
    $steps = setting_list('order_steps');
    $heroDeals = $deals->take(5);
    $homeCopy = Audience::homeCopy($audience ?? Audience::MALE);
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

{{-- 1) Compact commerce hero (Amazon / iHerb hybrid) --}}
<section aria-label="عروض سند" class="hero-stage"
    x-data="{
        i: 0,
        n: {{ max(1, $heroDeals->count()) }},
        progress: 0,
        dur: 4800,
        raf: null,
        syncRaf: null,
        io: null,
        visible: true,
        paused: false,
        reduce: matchMedia('(prefers-reduced-motion: reduce)').matches,
        startAt: 0,
        init() {
            this.$nextTick(() => this.play());
            this.io = new IntersectionObserver(([e]) => {
                this.visible = !!e?.isIntersecting;
                this.visible && !this.paused ? this.play() : this.stop();
            }, { threshold: 0.2 });
            this.io.observe(this.$el);
            const onVis = () => { document.hidden ? this.stop() : this.play(); };
            document.addEventListener('visibilitychange', onVis);
            return () => { this.stop(); this.io?.disconnect(); document.removeEventListener('visibilitychange', onVis); };
        },
        play() {
            if (this.n <= 1 || this.paused || !this.visible || document.hidden) return;
            this.stop();
            this.startAt = performance.now() - (this.progress * this.dur);
            const tick = (now) => {
                this.progress = Math.min(1, (now - this.startAt) / this.dur);
                if (this.progress >= 1) {
                    this.progress = 0;
                    this.go((this.i + 1) % this.n, false);
                    this.startAt = performance.now();
                }
                this.raf = requestAnimationFrame(tick);
            };
            this.raf = requestAnimationFrame(tick);
        },
        stop() {
            cancelAnimationFrame(this.raf);
            this.raf = null;
        },
        go(k, reset = true) {
            this.i = ((k % this.n) + this.n) % this.n;
            if (reset) this.progress = 0;
            const r = this.$refs.rail, el = r?.children[this.i];
            if (!r || !el) return;
            const delta = el.getBoundingClientRect().left - r.getBoundingClientRect().left;
            r.scrollTo({ left: r.scrollLeft + delta, behavior: this.reduce ? 'auto' : 'smooth' });
            if (reset) this.play();
        },
        sync() {
            cancelAnimationFrame(this.syncRaf);
            this.syncRaf = requestAnimationFrame(() => {
                const r = this.$refs.rail; if (!r) return;
                const c = r.getBoundingClientRect();
                const rtl = getComputedStyle(r).direction === 'rtl';
                let best = 0, d = 1e9;
                [...r.children].forEach((el, k) => {
                    const b = el.getBoundingClientRect();
                    const x = rtl ? Math.abs(b.right - c.right) : Math.abs(b.left - c.left);
                    if (x < d) { d = x; best = k; }
                });
                if (best !== this.i) { this.i = best; this.progress = 0; }
            });
        },
        pause() { this.paused = true; this.stop(); },
        resume() { this.paused = false; this.play(); },
    }"
    @touchstart.passive="pause()" @touchend.passive="resume()" @touchcancel.passive="resume()"
    @mouseenter="pause()" @mouseleave="resume()">
    <div x-ref="rail" @scroll.passive="sync()" class="hero-rail no-scrollbar">
        @forelse ($heroDeals as $d)
            @php $q = quick_item($d->product, $d); @endphp
            <article class="hero-slide" :class="{ 'is-active': i === {{ $loop->index }} }">
                <div class="hero-copy">
                    @if ($loop->first)
                        <div class="hero-heritage" aria-label="خبرة ٥٠ عامًا">
                            <span class="hero-heritage-glow" aria-hidden="true"></span>
                            <span class="hero-heritage-ring" aria-hidden="true"></span>
                            <span class="hero-heritage-ring hero-heritage-ring-inner" aria-hidden="true"></span>
                            <span class="hero-heritage-num" x-data="heritageCount(50)" x-text="n">٥٠</span>
                            <span class="hero-heritage-label">عام خبرة</span>
                        </div>
                    @endif
                    <p class="hero-kicker">عروض النهارده · من أفضل المستوردين</p>
                    <p class="hero-brand">{{ setting('store_name') }}</p>
                    @if ($loop->first)
                        <h1 class="hero-title">{{ $d->name }}</h1>
                    @else
                        <h2 class="hero-title">{{ $d->name }}</h2>
                    @endif
                    @if ($d->note)<p class="hero-note">{{ $d->note }}</p>@endif
                    <div class="hero-price">
                        <b>{{ money($d->price) }}</b>
                        @if ($d->old_price && $d->price !== null)<s>{{ money($d->old_price) }}</s>@endif
                        @if ($d->saving)<span>وفّر {{ money($d->saving) }}</span>@endif
                    </div>
                    <div class="hero-actions">
                        @if ($q)
                            <button type="button" x-data @click="$store.quick.show(@js($q))" class="btn-gold hero-cta">اطلب العرض</button>
                        @else
                            <a href="{{ route('offers') }}" class="btn-gold hero-cta">شوف العروض</a>
                        @endif
                        <a href="{{ route('shop') }}#bestsellers" class="hero-more">الأكثر طلبًا</a>
                    </div>
                    <ul class="hero-trust" aria-label="مميزات سريعة">
                        @foreach ($homeCopy['hero_trust'] as $trust)
                            <li>{{ $trust }}</li>
                        @endforeach
                    </ul>
                </div>

                <div class="hero-visual">
                    <img
                        src="{{ $d->image_url }}"
                        alt="{{ $d->name }}{{ $d->note ? ' — '.$d->note : '' }}"
                        width="1200" height="1500"
                        @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif
                        decoding="async"
                        class="hero-media"
                    >
                    <div class="hero-scrim" aria-hidden="true"></div>
                </div>
            </article>
        @empty
            <article class="hero-slide is-active">
                <div class="hero-copy">
                    <div class="hero-heritage" aria-label="خبرة ٥٠ عامًا">
                        <span class="hero-heritage-glow" aria-hidden="true"></span>
                        <span class="hero-heritage-ring" aria-hidden="true"></span>
                        <span class="hero-heritage-ring hero-heritage-ring-inner" aria-hidden="true"></span>
                        <span class="hero-heritage-num" x-data="heritageCount(50)" x-text="n">٥٠</span>
                        <span class="hero-heritage-label">عام خبرة</span>
                    </div>
                    <p class="hero-kicker">{{ site_text('hero_badge') }}</p>
                    <p class="hero-brand">{{ setting('store_name') }}</p>
                    <h1 class="hero-title">{{ setting('hero_title') }} <span class="hero-title-glow">{{ setting('hero_highlight') }}</span></h1>
                    <p class="hero-note">{{ setting('hero_text') }}</p>
                    <div class="hero-actions">
                        <a href="{{ route('offers') }}" class="btn-gold hero-cta shine">عروض النهارده</a>
                        <a href="{{ route('shop') }}" class="hero-more">المتجر</a>
                    </div>
                    <ul class="hero-trust" aria-label="مميزات سريعة">
                        @foreach ($homeCopy['hero_trust'] as $trust)
                            <li>{{ $trust }}</li>
                        @endforeach
                    </ul>
                </div>

                <div class="hero-visual">
                    <img
                        src="{{ media_url(setting('hero_image')) }}"
                        alt="{{ setting('store_name') }}"
                        width="1600" height="1200"
                        fetchpriority="high"
                        decoding="async"
                        class="hero-media"
                    >
                    @if (setting('hero_video'))
                        <video src="{{ media_url(setting('hero_video')) }}" autoplay muted loop playsinline preload="metadata" class="hero-video-fill" aria-label="فيديو العرض"></video>
                    @endif
                    <div class="hero-scrim" aria-hidden="true"></div>
                </div>
            </article>
        @endforelse
    </div>

    @if ($heroDeals->count() > 1)
        <div class="hero-controls">
            <button type="button" class="hero-nav" @click="go(i - 1)" aria-label="العرض السابق">
                <x-icon name="next" class="h-5 w-5"/>
            </button>
            <div class="hero-progress" role="tablist" aria-label="اختار العرض">
                @foreach ($heroDeals as $k => $_)
                    <button type="button" class="hero-seg" role="tab" @click="go({{ $k }})" :aria-selected="i === {{ $k }}" aria-label="شريحة {{ $k + 1 }}">
                        <span class="hero-seg-track">
                            <span class="hero-seg-fill"
                                  :style="i === {{ $k }} ? 'transform: scaleX(' + progress + ')' : (i > {{ $k }} ? 'transform: scaleX(1)' : 'transform: scaleX(0)')"></span>
                        </span>
                    </button>
                @endforeach
            </div>
            <button type="button" class="hero-nav" @click="go(i + 1)" aria-label="العرض التالي">
                <x-icon name="back" class="h-5 w-5"/>
            </button>
        </div>
    @endif
</section>

{{-- 2) Compact trust strip (Baymard: reassurance without blocking catalog) --}}
@if ($badges)
<section aria-label="مميزات سند" class="home-trust">
    <div class="home-trust-rail no-scrollbar">
        @foreach ($badges as $b)
            <div class="home-trust-chip">
                <span class="home-trust-icon"><x-icon :name="$b['icon'] ?? 'check'" class="h-4 w-4"/></span>
                <span>{{ $b['text'] ?? '' }}</span>
            </div>
        @endforeach
    </div>
</section>
@endif

@php($promoBanners = store_banners('home'))
@if ($promoBanners->isNotEmpty())
    <div class="container my-4 space-y-3 md:my-6">
        @foreach ($promoBanners->take(1) as $banner)
            <div class="overflow-hidden rounded-2xl" style="background: {{ $banner->bg_color ?: '#3A5A2E' }}">
                <div class="flex items-center justify-between gap-3 p-4 md:gap-4 md:p-5">
                    <div class="min-w-0 text-cream">
                        <h2 class="font-display text-lg font-bold leading-snug md:text-xl">{{ $banner->title }}</h2>
                        @if ($banner->subtitle)
                            <p class="mt-1 line-clamp-2 text-sm text-cream/85">{{ $banner->subtitle }}</p>
                        @endif
                        @if ($banner->cta_label && $banner->cta_url)
                            <a href="{{ url($banner->cta_url) }}" class="mt-2.5 inline-flex rounded-xl bg-gold px-3.5 py-2 text-sm font-bold text-ink">{{ $banner->cta_label }}</a>
                        @endif
                    </div>
                    @if ($banner->image_url)
                        <img src="{{ $banner->image_url }}" alt="" class="h-20 w-20 shrink-0 rounded-xl object-cover md:h-28 md:w-40" loading="lazy">
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif

{{-- 3) Categories early — Target / Sephora / Wayfair pattern --}}
@if ($categories->isNotEmpty())
<section class="home-cats" aria-labelledby="cats-title">
    <div class="container mb-3 flex items-end justify-between gap-3 md:mb-5">
        <h2 id="cats-title" class="h2">الأقسام</h2>
        <a href="{{ route('shop') }}" class="text-[14px] font-semibold text-gold-light hover:underline">كل المتجر</a>
    </div>
    <div class="home-cats-rail no-scrollbar">
        @foreach ($categories as $c)
            <a href="{{ route('shop', ['category' => $c->slug]) }}" class="home-cat-tile group">
                <span class="home-cat-media">
                    <img src="{{ $c->image_url }}" alt="قسم {{ $c->name }}" width="160" height="160" loading="lazy" decoding="async">
                </span>
                <span class="home-cat-name">{{ $c->name }}</span>
            </a>
        @endforeach
    </div>
</section>
@endif

{{-- 4) Best sellers right after categories (Nike / Sephora: shop intent first) --}}
<section id="bestsellers" class="section border-t border-cream/10 !py-7 md:!py-14">
    <div class="container">
        <div class="mb-4 flex items-end justify-between gap-3 md:mb-5">
            <div>
                <p class="eyebrow">يطلبوه دلوقتي</p>
                <h2 class="h2 mt-1">الأكثر طلبًا</h2>
            </div>
            <a href="{{ route('shop') }}" class="text-[15px] font-semibold text-gold-light hover:underline">المتجر</a>
        </div>
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-5">
            @foreach ($top as $p) @include('partials.product-card', ['p' => $p]) @endforeach
        </div>
    </div>
</section>

{{-- 5) Today's deals — after core catalog entry --}}
@if ($deals->isNotEmpty())
<section class="section border-t border-cream/10 !py-7 md:!py-12">
    <div class="container mb-4 flex items-end justify-between gap-3 md:mb-5">
        <div>
            <p class="eyebrow">لفترة محدودة</p>
            <h2 class="h2 mt-1">عروض النهارده</h2>
        </div>
        <a href="{{ route('offers') }}" class="text-[15px] font-semibold text-gold-light hover:underline">كل العروض</a>
    </div>
    <div class="no-scrollbar flex snap-x snap-mandatory gap-3 overflow-x-auto overscroll-x-contain px-4 pb-2 md:container md:grid md:grid-cols-3 md:gap-4 md:overflow-visible md:px-4 lg:px-6">
        @foreach ($deals->take(6) as $d)
            @include('partials.deal-card', ['d' => $d, 'carousel' => true])
        @endforeach
    </div>
</section>
@endif

{{-- 6) Featured product --}}
@if ($featured)
<section class="section-cream !py-8 md:!py-14">
    <div class="container">
        <p class="eyebrow text-leaf">منتج الأسبوع</p>
        <div class="mt-4 flex flex-col items-stretch gap-6 md:flex-row md:items-center md:gap-12">
            <div class="relative mx-auto aspect-[4/5] w-full max-w-[220px] overflow-hidden rounded-[20px] bg-black shadow-soft md:mx-0 md:max-w-sm md:w-72">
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
                <div class="mt-5 flex flex-wrap justify-center gap-3 md:justify-start">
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

@if (($recent ?? collect())->isNotEmpty())
<section class="section border-t border-cream/10 !py-7 md:!py-12">
    <div class="container">
        <h2 class="h2 mb-4 md:mb-5">اتفرجت عليهم قريب</h2>
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-5">
            @foreach ($recent as $p)
                @include('partials.product-card', ['p' => $p])
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- 7) Wellness tools — after products --}}
<section class="section border-t border-cream/10 !py-7 md:!py-14">
    <div class="container">
        <p class="eyebrow">{{ $homeCopy['wellness_eyebrow'] }}</p>
        <h2 class="h2 mt-1 mb-4 md:mb-5">{{ $homeCopy['wellness_title'] }}</h2>
        <div class="grid gap-3 md:grid-cols-3">
            @foreach ($homeCopy['wellness_cards'] as $i => $card)
                <a href="{{ route($card['route']) }}" @class([
                    'rounded-[22px] border p-4 transition md:p-5',
                    'border-gold/30 bg-gold/10 hover:bg-gold/15' => $i === 0,
                    'border-cream/10 bg-cream/[.06] hover:border-gold/35' => $i !== 0,
                ])>
                    <x-icon :name="$card['icon']" class="mb-2.5 h-6 w-6 text-gold-light md:mb-3 md:h-7 md:w-7"/>
                    <h3 class="font-display text-lg font-bold md:text-xl">{{ $card['title'] }}</h3>
                    <p class="mt-1.5 text-sm leading-6 text-cream/75 md:mt-2">{{ $card['text'] }}</p>
                </a>
            @endforeach
        </div>
        @if (($comparisons ?? collect())->isNotEmpty())
            <div class="mt-4 flex flex-wrap gap-2 md:mt-5">
                @foreach ($comparisons as $c)
                    <a href="{{ route('compare.show', $c) }}" class="rounded-full border border-cream/15 px-4 py-2 text-sm font-semibold hover:border-gold/40">{{ $c->title }}</a>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- 8) Reviews --}}
@if ($reviews->isNotEmpty())
<section class="section border-t border-cream/10 !py-7 md:!py-14">
    <div class="container">
        <p class="eyebrow">{{ $homeCopy['reviews_eyebrow'] }}</p>
        <h2 class="h2 mb-5 mt-1 md:mb-6">{{ $homeCopy['reviews_title'] }}</h2>
        <div class="no-scrollbar -mx-4 flex snap-x gap-4 overflow-x-auto px-4 md:mx-0 md:grid md:grid-cols-4 md:px-0">
            @foreach ($reviews as $r)
                <div class="w-72 shrink-0 snap-start md:w-auto">@include('partials.review-card', ['r' => $r, 'light' => true, 'showProduct' => true])</div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- 9) Order steps --}}
@if ($steps)
<section class="section-cream !py-8 md:!py-14">
    <div class="container">
        <h2 class="h2 mb-6 text-center text-leaf md:mb-8">{{ site_text('order_steps_title') }}</h2>
        <ol @class(['grid gap-3 md:gap-4', 'md:grid-cols-2' => count($steps) === 2, 'md:grid-cols-3' => count($steps) === 3 || count($steps) >= 4])>
            @foreach ($steps as $i => $s)
                <li @class(['rounded-[20px] p-5 shadow-card md:p-6', 'bg-leaf text-cream' => $loop->last, 'bg-white' => ! $loop->last])>
                    <b class="font-display text-3xl md:text-4xl {{ $loop->last ? 'text-gold-light' : 'text-gold' }}">{{ $i + 1 }}</b>
                    <h3 class="mt-2 font-display text-lg font-bold md:text-xl">{{ $s['title'] ?? '' }}</h3>
                    <p class="mt-1 leading-7 {{ $loop->last ? 'text-cream/85' : 'text-muted' }}">{{ $s['text'] ?? '' }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>
@endif

{{-- 10) Blog --}}
@if (($posts ?? collect())->isNotEmpty())
<section class="section border-t border-cream/10 !py-7 md:!py-14" aria-labelledby="blog-title">
    <div class="container">
        <div class="mb-4 flex items-end justify-between gap-3 md:mb-5">
            <div>
                <p class="eyebrow">{{ $homeCopy['blog_eyebrow'] }}</p>
                <h2 id="blog-title" class="h2 mt-1">من مدونة {{ setting('store_name') }}</h2>
            </div>
            <a href="{{ route('blog') }}" class="text-[15px] font-semibold text-gold-light hover:underline">كل المقالات</a>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3">
            @foreach ($posts as $post)
                <a href="{{ route('blog.show', $post) }}" class="group overflow-hidden rounded-[20px] border border-cream/10 bg-cream/[.05] transition hover:border-gold/35">
                    @if ($post->cover_url)
                        <span class="block aspect-[16/10] overflow-hidden bg-night-700">
                            <img src="{{ $post->cover_url }}" alt="{{ $post->title }}" width="640" height="400" loading="lazy" decoding="async" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                        </span>
                    @endif
                    <span class="block p-5">
                        <span class="text-[11px] font-bold text-gold-light">{{ optional($post->published_at)->translatedFormat('j M Y') }}</span>
                        <h3 class="mt-2 font-display text-lg font-bold leading-7">{{ $post->title }}</h3>
                        @if ($post->excerpt)<p class="mt-2 line-clamp-2 text-sm leading-6 text-cream/70">{{ $post->excerpt }}</p>@endif
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

@include('partials.smart.rail')

{{-- 11) Brand story — moved below commerce (heritage after shop intent) --}}
<section class="section about-story !py-8 md:!py-16" aria-labelledby="about-title" x-data="aboutStory()">
    <div class="container grid gap-6 md:grid-cols-2 md:gap-12 md:items-center">
        <div class="about-story-copy" :class="{ 'is-in': shown }">
            <p class="eyebrow">مين هو {{ setting('store_name') }}؟</p>
            <h2 id="about-title" class="h2 mt-1">{{ site_text('home_about_title') }}</h2>
            <p class="mt-3 leading-8 text-cream/85 md:mt-4">{{ site_text('home_about_text', ['products' => $top->take(6)->pluck('name')->implode('، ') ?: 'الأعشاب والجذور الطبيعية']) }}</p>
            <ul class="about-story-pills" aria-label="أبرز نقاط سند">
                @foreach ($homeCopy['about_pills'] as $pill)
                    <li>{{ $pill }}</li>
                @endforeach
            </ul>
            <p class="mt-4 text-xs leading-6 text-cream/55">{{ site_text('disclaimer') }}</p>
        </div>
        <div class="about-story-stage" :class="{ 'is-in': shown }" aria-hidden="true">
            <div class="about-story-aura"></div>
            <div class="about-story-orbits">
                <span class="about-orbit about-orbit-a"></span>
                <span class="about-orbit about-orbit-b"></span>
                <span class="about-orbit about-orbit-c"></span>
            </div>
            <div class="about-story-core">
                <span class="about-story-badge">{{ $homeCopy['about_badge'] }}</span>
                <span class="about-story-years"><b x-text="n">٥٠</b></span>
                <span class="about-story-unit">عامًا من الخبرة</span>
                <span class="about-story-caption">{!! $homeCopy['about_caption'] !!}</span>
            </div>
            <span class="about-spark about-spark-1"></span>
            <span class="about-spark about-spark-2"></span>
            <span class="about-spark about-spark-3"></span>
            <span class="about-spark about-spark-4"></span>
        </div>
        @if (setting('brand_video'))
            <div class="md:col-span-2 overflow-hidden rounded-[20px] bg-black ring-1 ring-cream/15">
                <video src="{{ media_url(setting('brand_video')) }}" controls muted playsinline preload="none" poster="{{ media_url(setting('hero_image')) }}" class="aspect-video w-full object-cover" aria-label="فيديو {{ setting('store_name') }}"></video>
            </div>
        @endif
    </div>
</section>

{{-- 12) FAQ last --}}
@if ($faq->isNotEmpty())
<section class="section border-t border-cream/10 !py-7 md:!py-14">
    <div class="container max-w-3xl">
        <h2 class="h2 mb-4 md:mb-5">أسئلة بتتسأل كتير</h2>
        <div class="space-y-2">
            @foreach ($faq->filter(fn ($f) => ($f['home'] ?? true))->take(setting('brand_video') ? 8 : 6) as $f)
                <details class="group rounded-[20px] bg-cream/[.06]" @if ($loop->first) open @endif>
                    <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 px-5 text-[15px] font-semibold [&::-webkit-details-marker]:hidden">{{ $f['q'] }}<span class="text-xl text-gold-light transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                    <p class="px-5 pb-4 leading-8 text-cream/85">{{ $f['a'] }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>
@endif

@endsection
