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

{{-- 1) Mobbin-style luxury hero: full-bleed, autoplay + progress --}}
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
                        <a href="{{ route('offers') }}" class="hero-more">كل العروض</a>
                    </div>
                    <ul class="hero-trust" aria-label="مميزات سريعة">
                        <li>خبرة ٥٠ عامًا</li>
                        <li>دفع عند الاستلام</li>
                        <li>توصيل لكل مصر</li>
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
                        <li>خبرة ٥٠ عامًا</li>
                        <li>دفع عند الاستلام</li>
                        <li>توصيل لكل مصر</li>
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

@php($promoBanners = store_banners('home'))
@if ($promoBanners->isNotEmpty())
    <div class="container my-6 space-y-3">
        @foreach ($promoBanners as $banner)
            <div class="overflow-hidden rounded-2xl" style="background: {{ $banner->bg_color ?: '#3A5A2E' }}">
                <div class="flex flex-col gap-4 p-5 md:flex-row md:items-center md:justify-between md:p-6">
                    <div class="text-cream">
                        <h2 class="font-display text-xl font-bold md:text-2xl">{{ $banner->title }}</h2>
                        @if ($banner->subtitle)
                            <p class="mt-1 text-sm text-cream/85 md:text-base">{{ $banner->subtitle }}</p>
                        @endif
                        @if ($banner->cta_label && $banner->cta_url)
                            <a href="{{ url($banner->cta_url) }}" class="mt-3 inline-flex rounded-xl bg-gold px-4 py-2 text-sm font-bold text-ink">{{ $banner->cta_label }}</a>
                        @endif
                    </div>
                    @if ($banner->image_url)
                        <img src="{{ $banner->image_url }}" alt="" class="h-28 w-full rounded-xl object-cover md:h-32 md:w-48" loading="lazy">
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif

{{-- 2) Trust strip --}}
@if ($badges)
<section aria-label="مميزات سند" class="section-cream">
    <div class="container">
        <ul class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($badges as $b)
                <li class="flex min-h-[76px] items-start gap-3.5 rounded-[20px] bg-white p-4 ring-1 ring-cream-300/80 shadow-card">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-leaf/10 text-leaf"><x-icon :name="$b['icon'] ?? 'check'" class="h-5 w-5"/></span>
                    <span>
                        <span class="block font-display text-[15px] font-semibold leading-snug text-ink">{{ $b['text'] ?? '' }}</span>
                    </span>
                </li>
            @endforeach
        </ul>
    </div>
</section>
@endif

{{-- Brand story (raised high under trust) --}}
<section class="section about-story" aria-labelledby="about-title" x-data="aboutStory()">
    <div class="container grid gap-8 md:grid-cols-2 md:gap-12 md:items-center">
        <div class="about-story-copy" :class="{ 'is-in': shown }">
            <p class="eyebrow">مين هو {{ setting('store_name') }}؟</p>
            <h2 id="about-title" class="h2 mt-1">{{ site_text('home_about_title') }}</h2>
            <p class="mt-4 leading-8 text-cream/85">{{ site_text('home_about_text', ['products' => $top->take(6)->pluck('name')->implode('، ') ?: 'الأعشاب والجذور الطبيعية']) }}</p>
            <ul class="about-story-pills" aria-label="أبرز نقاط سند">
                <li>خبرة ٥٠ عامًا</li>
                <li>طب بديل وأعشاب</li>
                <li>من أفضل المستوردين</li>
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
                <span class="about-story-badge">من أفضل المستوردين</span>
                <span class="about-story-years"><b x-text="n">٥٠</b></span>
                <span class="about-story-unit">عامًا من الخبرة</span>
                <span class="about-story-caption">في الأعشاب والطب البديل<br>بمصر والعالم العربي</span>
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
        @elseif ($faq->isNotEmpty())
            <div class="md:col-span-2">
                <h2 class="font-display text-2xl font-bold">أسئلة بتتسأل كتير</h2>
                <div class="mt-4 grid gap-2 md:grid-cols-2">
                    @foreach ($faq->filter(fn ($f) => ($f['home'] ?? true))->take(4) as $f)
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

{{-- Wellness commerce: compare / quiz / guides --}}
<section class="section border-t border-cream/10">
    <div class="container">
        <p class="eyebrow">اختار صح</p>
        <h2 class="h2 mt-1 mb-5">جينسنج ولا تونكات؟ ولا هدوء وتأمل؟</h2>
        <div class="grid gap-3 md:grid-cols-3">
            <a href="{{ route('compare') }}" class="rounded-[22px] border border-gold/30 bg-gold/10 p-5 transition hover:bg-gold/15">
                <x-icon name="root" class="mb-3 h-7 w-7 text-gold-light"/>
                <h3 class="font-display text-xl font-bold">قارن الأعشاب</h3>
                <p class="mt-2 text-sm leading-6 text-cream/75">جدول جنب جنب: طاقة، تركيز، قدرة، هدوء — عشان تشتري وأنت فاهم الفرق.</p>
            </a>
            <a href="{{ route('quiz') }}" class="rounded-[22px] border border-cream/10 bg-cream/[.06] p-5 transition hover:border-gold/35">
                <x-icon name="star" class="mb-3 h-7 w-7 text-gold-light"/>
                <h3 class="font-display text-xl font-bold">إيه المناسب ليك؟</h3>
                <p class="mt-2 text-sm leading-6 text-cream/75">اختبار دقيقة واحدة يرشّحلك منتج حسب هدفك وروتينك.</p>
            </a>
            <a href="{{ route('guides') }}" class="rounded-[22px] border border-cream/10 bg-cream/[.06] p-5 transition hover:border-gold/35">
                <x-icon name="cup" class="mb-3 h-7 w-7 text-gold-light"/>
                <h3 class="font-display text-xl font-bold">أدلة الاستخدام</h3>
                <p class="mt-2 text-sm leading-6 text-cream/75">مقارنات جاهزة، طرق التحضير، وروتين هدوء يكمّل الأعشاب.</p>
            </a>
        </div>
        @if (($comparisons ?? collect())->isNotEmpty())
            <div class="mt-5 flex flex-wrap gap-2">
                @foreach ($comparisons as $c)
                    <a href="{{ route('compare.show', $c) }}" class="rounded-full border border-cream/15 px-4 py-2 text-sm font-semibold hover:border-gold/40">{{ $c->title }}</a>
                @endforeach
            </div>
        @endif
    </div>
</section>

@if (($recent ?? collect())->isNotEmpty())
<section class="section border-t border-cream/10">
    <div class="container">
        <h2 class="h2 mb-5">اتفرجت عليهم قريب</h2>
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-5">
            @foreach ($recent as $p)
                @include('partials.product-card', ['p' => $p])
            @endforeach
        </div>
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

{{-- Blog --}}
@if (($posts ?? collect())->isNotEmpty())
<section class="section border-t border-cream/10" aria-labelledby="blog-title">
    <div class="container">
        <div class="mb-5 flex items-end justify-between gap-3">
            <div>
                <p class="eyebrow">معرفة تبيع صح</p>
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
