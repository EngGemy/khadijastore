@extends('layouts.store')

@section('content')
{{-- ===================== HERO ===================== --}}
<section class="relative flex min-h-[560px] items-center overflow-hidden md:min-h-[660px]">
    <img src="{{ media_url(setting('hero_image')) }}" alt="" class="absolute inset-0 h-full w-full animate-kenburns object-cover opacity-50" fetchpriority="high">
    <div class="grain absolute inset-0"></div>
    <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_30%_50%,rgba(14,26,7,.15),#0E1A07_78%)]"></div>

    <div class="container relative grid items-center gap-10 py-14 md:grid-cols-[1.4fr_1fr]">
        <div>
            <p class="inline-flex animate-rise rounded-full border border-gold/50 bg-gold/15 px-3.5 py-1.5 text-[13px] font-semibold text-gold-light">جذور ونباتات ومنتجات نحل طبيعية</p>
            <h1 class="mt-4 animate-rise font-display text-[2.4rem] font-extrabold leading-[1.1] [animation-delay:.12s] md:text-7xl">{{ setting('hero_title') }}<br><span class="text-gold-light">{{ setting('hero_highlight') }}</span></h1>
            <p class="mt-4 max-w-xl animate-rise text-base leading-8 text-cream/85 [animation-delay:.24s] md:text-lg">{{ setting('hero_text') }}</p>
            <div class="mt-7 flex animate-rise flex-wrap gap-3 [animation-delay:.3s]">
                <a href="{{ route('offers') }}" class="btn-gold shine h-14 animate-ring px-7 font-display text-base md:text-lg">عروض النهارده</a>
                <a href="{{ route('shop') }}" class="btn-ghost h-14 px-6">كل المنتجات</a>
            </div>
            <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-cream/90">
                <li class="flex items-center gap-2"><x-icon name="cash" class="text-gold-light"/>الدفع عند الاستلام</li>
                <li class="flex items-center gap-2"><x-icon name="truck" class="text-gold-light"/>توصيل لكل مصر</li>
                <li class="flex items-center gap-2"><x-icon name="leaf" class="text-gold-light"/>طبيعي 100%</li>
            </ul>
        </div>

        @if (setting('hero_video'))
        <div class="relative mx-auto hidden w-[280px] md:block">
            <div class="aspect-[9/16] rounded-[38px] bg-gradient-to-br from-[#3a3a2e] to-[#12120d] p-2.5 shadow-[0_40px_90px_rgba(0,0,0,.6)] ring-1 ring-gold/35">
                <video src="{{ media_url(setting('hero_video')) }}" autoplay muted loop playsinline preload="metadata" class="h-full w-full rounded-[30px] bg-black object-cover" aria-label="فيديو العرض"></video>
            </div>
            @if ($deals->first())
                @php $d = $deals->first(); @endphp
                <button type="button" x-data @click="$store.quick.show(@js(['id' => $d->id, 'name' => $d->product->name, 'variant' => $d->name.($d->note ? ' · '.$d->note : ''), 'price' => $d->price, 'image' => $d->image_url, 'wa' => wa_link('عايز أطلب '.$d->label)]))"
                        class="absolute -bottom-5 -right-8 rounded-2xl bg-cream px-4 py-3 text-right text-ink shadow-2xl shadow-black/50 transition hover:-translate-y-1">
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
    <div class="no-scrollbar flex gap-4 overflow-x-auto pb-2">
        @foreach ($categories as $c)
            <a href="{{ route('shop', ['category' => $c->slug]) }}" class="w-20 shrink-0 text-center text-[13px] md:w-24">
                <img src="{{ $c->image_url }}" alt="" loading="lazy" class="mx-auto mb-2 h-[72px] w-[72px] rounded-full border-[3px] border-night object-cover ring-2 ring-gold transition hover:scale-105 md:h-20 md:w-20">
                {{ $c->name }}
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
        @foreach ($deals->take(3) as $d) @include('partials.deal-card', ['d' => $d]) @endforeach
    </div>
</section>
@endif

{{-- ===================== FEATURED PRODUCT VIDEO ===================== --}}
@if ($featured && $featured->video)
<section class="container pb-10 md:pb-16">
    <div class="grain flex flex-col items-center gap-8 rounded-[34px] border border-cream/10 bg-night-700 p-6 md:flex-row md:gap-12 md:p-12">
        <div class="aspect-[9/16] w-56 shrink-0 overflow-hidden rounded-[28px] shadow-2xl shadow-black/50 ring-2 ring-gold/50 md:w-60">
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
                <a href="{{ route('product', $featured) }}" class="btn-gold shine h-14 px-7 font-display">@if ($fv = $featured->default_variant){{ number_format($fv->price ?? 0) }} @if ($fv->old_price) بدل {{ number_format($fv->old_price) }} @endif · @endif شوف المنتج</a>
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
        <h2 class="h2 mb-8 text-center text-leaf">تطلب في 3 خطوات</h2>
        <ol class="grid gap-4 md:grid-cols-3">
            @foreach ([['اختار', 'منتج أو عرض، وضيف أكتر من حاجة في السلة.'], ['اكتب اسمك ورقمك', 'أو اطلب سريع بضغطة، أو ابعتلنا واتساب.'], ['استلم وادفع', 'بنكلمك نأكد، والطلب يوصلك لحد البيت.']] as $i => [$t, $d])
                <li @class(['rounded-3xl p-6', 'bg-white' => $i < 2, 'bg-leaf text-cream' => $i === 2])>
                    <b class="font-display text-4xl {{ $i === 2 ? 'text-gold-light' : 'text-gold' }}">0{{ $i + 1 }}</b>
                    <h3 class="mt-2 font-display text-xl font-bold">{{ $t }}</h3>
                    <p class="mt-1 leading-7 {{ $i === 2 ? 'text-cream/85' : 'text-ink/70' }}">{{ $d }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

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
            <p class="eyebrow">حكاية سند</p>
            <h2 class="h2 mt-2">لكل حد كان سندك</h2>
            <p class="mt-3 text-lg leading-8 text-cream/80">إيده كانت سندك وإنت صغير.. النهارده دورك. منتجات طبيعية تهاديها لأهلك وحبايبك.</p>
        </div>
        <div class="aspect-[9/16] w-52 overflow-hidden rounded-[26px] shadow-[0_0_60px_rgba(244,213,138,.22)]">
            <video src="{{ media_url(setting('brand_video')) }}" controls muted playsinline preload="none" class="h-full w-full object-cover"></video>
        </div>
    </div>
</section>
@endif
@endsection
