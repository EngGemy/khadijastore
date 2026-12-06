@extends('layouts.store')
@use('App\Support\Seo')
@use('App\Support\Llms')
@php
    $name = setting('store_name');
    $tagline = setting('tagline');
    $updated = Llms::lastUpdated();
    $coverImg = $categories->first()?->products->first()?->cover
        ?: media_url(setting('hero_image'))
        ?: asset('seed/products/hero.jpg');
    $seoDesc = "كتالوج {$name} الكامل: {$productCount} منتج بفوايد وطريقة استخدام وتفاصيل واضحة. مناسب للمشاركة مع العملاء والطباعة PDF.";
@endphp
@section('title', "كتالوج {$name} — المنتجات والفوايد")
@section('description', Seo::plain($seoDesc, 160))
@section('og_image', $coverImg)
@section('og_image_alt', "كتالوج {$name}")

@push('head')
    <link rel="preload" as="image" href="{{ $coverImg }}" fetchpriority="high">
@endpush

@push('jsonld')
    {{ Seo::script([
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => "كتالوج {$name}",
        'url' => route('catalog'),
        'inLanguage' => 'ar-EG',
        'description' => $seoDesc,
        'dateModified' => $updated,
        'isPartOf' => ['@id' => url('/').'/#website'],
        'about' => ['@id' => Seo::orgId()],
    ]) }}
    {{ Seo::script(Seo::breadcrumbs([['الرئيسية', url('/')], ['كتالوج المنتجات', route('catalog')]])) }}
@endpush

@section('content')
<div
    x-data="{
        shared: false,
        async share() {
            const title = @js('كتالوج '.$name.' — '.$tagline);
            const url = @js(route('catalog'));
            if (navigator.share) {
                try { await navigator.share({ title, text: title, url }); return; } catch (_) {}
            }
            try {
                await navigator.clipboard.writeText(url);
                this.shared = true;
                setTimeout(() => this.shared = false, 2200);
            } catch (_) {}
        },
        print() { window.print(); },
    }"
    class="catalog-page pb-24 md:pb-12"
>
    {{-- Cover --}}
    <section class="catalog-cover relative isolate overflow-hidden" aria-label="غلاف الكتالوج">
        <div class="absolute inset-0">
            <img src="{{ $coverImg }}" alt="" aria-hidden="true" class="catalog-cover__media h-full w-full object-cover" width="1600" height="900" fetchpriority="high">
            <div class="absolute inset-0 bg-gradient-to-b from-night/55 via-night/75 to-night"></div>
            <div class="absolute inset-0 grain opacity-40" aria-hidden="true"></div>
        </div>

        <div class="container relative flex min-h-[78vh] flex-col justify-end pb-10 pt-24 md:min-h-[70vh] md:pb-14 md:pt-28">
            <p class="eyebrow animate-rise">كتالوج المنتجات</p>
            <h1 class="mt-2 max-w-3xl font-display text-[clamp(2.4rem,8vw,4.6rem)] font-extrabold leading-[1.05] animate-rise" style="animation-delay:.08s">
                {{ $name }}
            </h1>
            <p class="mt-3 max-w-xl text-lg leading-8 text-cream/85 animate-rise" style="animation-delay:.16s">{{ $tagline }} — كل منتج بنفس الهيكل: صورة، تفاصيل، فوايد، وطريقة استخدام.</p>

            <ul class="mt-6 flex flex-wrap gap-2 text-sm animate-rise" style="animation-delay:.22s">
                <li class="rounded-full bg-cream/10 px-3.5 py-1.5 font-semibold ring-1 ring-cream/15">{{ $productCount }} منتج</li>
                <li class="rounded-full bg-cream/10 px-3.5 py-1.5 font-semibold ring-1 ring-cream/15">{{ $categories->count() }} أقسام</li>
                <li class="rounded-full bg-cream/10 px-3.5 py-1.5 font-semibold ring-1 ring-cream/15">محدّث {{ \Illuminate\Support\Carbon::parse($updated)->locale('ar')->translatedFormat('j F Y') }}</li>
            </ul>

            <div class="catalog-actions mt-7 flex flex-wrap gap-2.5 animate-rise" style="animation-delay:.28s">
                <button type="button" @click="share()" class="btn-gold shine h-12 px-6">
                    <x-icon name="share" class="h-5 w-5"/>
                    <span x-text="shared ? 'تم نسخ الرابط' : 'شارك الكتالوج'"></span>
                </button>
                <button type="button" @click="print()" class="btn-ghost h-12 px-5">
                    <x-icon name="download" class="h-5 w-5"/>تحميل PDF / طباعة
                </button>
                <a href="{{ wa_link('أبعتلي كتالوج سند والمنتجات المتاحة') }}" target="_blank" rel="noopener" class="btn-wa h-12 px-5"><x-icon name="wa" class="h-5 w-5"/>ابعت واتساب</a>
            </div>
        </div>
    </section>

    {{-- TOC --}}
    @if ($categories->isNotEmpty())
    <nav class="chips-sticky catalog-toc border-b border-cream/10 bg-night/90 py-3 backdrop-blur-xl" aria-label="أقسام الكتالوج">
        <div class="container">
            <div class="no-scrollbar flex gap-2 overflow-x-auto pb-0.5">
                @foreach ($categories as $c)
                    <a href="#cat-{{ $c->slug }}" class="shrink-0 rounded-full bg-cream/[.07] px-4 py-2.5 text-[13.5px] font-semibold ring-1 ring-cream/12 transition hover:bg-gold/15 hover:text-gold-light hover:ring-gold/40">{{ $c->name }} · {{ $c->products->count() }}</a>
                @endforeach
                @if ($offers->isNotEmpty())
                    <a href="#catalog-offers" class="shrink-0 rounded-full bg-gold px-4 py-2.5 text-[13.5px] font-bold text-night">العروض</a>
                @endif
            </div>
        </div>
    </nav>
    @endif

    <div class="container space-y-14 py-10 md:space-y-16 md:py-14">
        @php $running = 0; @endphp
        @forelse ($categories as $category)
            <section id="cat-{{ $category->slug }}" class="scroll-mt-28" aria-labelledby="cat-title-{{ $category->slug }}">
                <header class="mb-6 flex flex-wrap items-end justify-between gap-3 border-b border-cream/10 pb-4">
                    <div>
                        <p class="eyebrow">القسم</p>
                        <h2 id="cat-title-{{ $category->slug }}" class="h2 mt-1">{{ $category->name }}</h2>
                    </div>
                    <p class="text-sm text-cream/55">{{ $category->products->count() }} منتجات بنفس التفاصيل</p>
                </header>

                <div class="space-y-8 md:space-y-10">
                    @foreach ($category->products as $product)
                        @php $running++; @endphp
                        @include('partials.catalog-product', ['product' => $product, 'index' => $running])
                    @endforeach
                </div>
            </section>
        @empty
            <div class="panel p-10 text-center text-cream/75">
                <p class="font-display text-xl font-bold">الكتالوج فاضي دلوقتي</p>
                <p class="mt-2">رجّع المنتجات من لوحة التحكم أو شغّل الـ seeder.</p>
                <a href="{{ route('shop') }}" class="btn-gold mt-5 inline-flex">روح للمتجر</a>
            </div>
        @endforelse

        @if ($offers->isNotEmpty())
        <section id="catalog-offers" class="scroll-mt-28" aria-labelledby="offers-title">
            <header class="mb-6 border-b border-cream/10 pb-4">
                <p class="eyebrow">باقات جاهزة</p>
                <h2 id="offers-title" class="h2 mt-1">عروض مختارة</h2>
            </header>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($offers as $d)
                    @include('partials.deal-card', ['d' => $d, 'grid' => true])
                @endforeach
            </div>
        </section>
        @endif

        {{-- Closing CTA --}}
        <section class="catalog-close relative overflow-hidden rounded-[24px] border border-gold/25 bg-gradient-to-br from-leaf/40 via-night-700 to-night p-7 md:p-10">
            <div class="absolute -left-16 -top-16 h-48 w-48 rounded-full bg-gold/15 blur-3xl" aria-hidden="true"></div>
            <div class="relative max-w-2xl">
                <h2 class="font-display text-2xl font-extrabold md:text-3xl">جاهز تطلب أو تبعت الكتالوج لعميل؟</h2>
                <p class="mt-3 leading-8 text-cream/80">شارك الرابط، اطبع PDF، أو ابعتلنا على واتساب نجهّزلك عرض سعر. الدفع عند الاستلام والتوصيل لكل مصر.</p>
                <div class="catalog-actions mt-6 flex flex-wrap gap-2.5">
                    <button type="button" @click="share()" class="btn-gold h-12 px-6"><x-icon name="share" class="h-5 w-5"/>شارك الرابط</button>
                    <button type="button" @click="print()" class="btn-ghost h-12 px-5">طباعة / PDF</button>
                    <a href="{{ wa_link() }}" target="_blank" rel="noopener" class="btn-wa h-12 px-5"><x-icon name="wa" class="h-5 w-5"/>واتساب سند</a>
                    <a href="{{ route('shop') }}" class="btn-leaf h-12 px-5">تسوّق من المتجر</a>
                </div>
            </div>
        </section>

        <p class="text-center text-xs leading-6 text-cream/50">{{ site_text('disclaimer') }}</p>
    </div>
</div>
@endsection
