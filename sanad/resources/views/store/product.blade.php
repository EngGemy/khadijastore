@extends('layouts.store')
@use('App\Support\Seo')
@php
    $minPrice = $product->activeVariants->pluck('price')->filter()->min();
    $seoTitle = $product->meta_title ?: Str::limit($product->name.' — '.site_text('seo_product_suffix'), 55, '');
    $seoDesc = $product->meta_description ?: Seo::plain(
        trim($product->name.' '.($product->subtitle ? '— '.$product->subtitle.'. ' : '. ').Seo::plain($product->description, 110)
        .($minPrice ? ' السعر يبدأ من '.egp($minPrice).'.' : '').' الدفع عند الاستلام والتوصيل لكل مصر.'), 200);
    $faq = Seo::productFaq($product);
@endphp
@section('title', $seoTitle.' | '.setting('store_name'))
@section('description', $seoDesc)
@section('og_image', $product->cover)
@section('og_type', 'product')

@push('alternate')
    <link rel="alternate" type="text/markdown" href="{{ route('product', $product) }}.md" title="{{ $product->name }} (Markdown)">
@endpush
@push('og')
    @if ($minPrice)
        <meta property="product:price:amount" content="{{ $minPrice }}">
        <meta property="product:price:currency" content="EGP">
        <meta property="product:availability" content="in stock">
    @endif
    @if ($product->category)<meta property="product:category" content="{{ $product->category->name }}">@endif
@endpush
@push('jsonld')
    {{ Seo::script(Seo::product($product, $reviews)) }}
    @if ($videoLd = Seo::video($product)){{ Seo::script($videoLd) }}@endif
    {{ Seo::script(Seo::breadcrumbs(array_values(array_filter([
        ['الرئيسية', url('/')],
        ['المتجر', route('shop')],
        $product->category ? [$product->category->name, route('shop', ['category' => $product->category->slug])] : null,
        [$product->name, route('product', $product)],
    ])))) }}
    @if ($faqLd = Seo::faq($faq)){{ Seo::script($faqLd) }}@endif
@endpush

@php
    $weights = product_weight_variants($product);
    $liveOffers = product_live_offers($product);
    $variants = $weights->map(fn ($v) => [
        'id' => $v->id,
        'name' => preg_replace('/\s*\(جملة\)\s*/u', '', $v->name) ?: $v->name,
        'note' => $v->note, 'price' => $v->price, 'old' => $v->old_price,
        'saving' => $v->saving, 'buyable' => $v->buyable, 'free' => $v->free_shipping,
        'wholesale' => variant_is_wholesale($v),
        'quick' => quick_item($product, $v),
        'wa' => wa_link('عايز أطلب '.$product->name.' - '.$v->name),
    ])->values();
    $gallery = $product->images->isNotEmpty()
        ? $product->images->map(fn ($i) => ['src' => $i->url, 'alt' => $i->alt ?: $product->name])->values()
        : collect([['src' => $product->cover, 'alt' => $product->name]]);
    $media = $gallery->map(fn ($i) => ['type' => 'image', 'src' => $i['src'], 'thumb' => $i['src']])->values();
    if ($product->video) {
        $media->splice(1, 0, [['type' => 'video', 'src' => $product->video_url, 'thumb' => $product->poster_url]]);
    }
    $rating = $reviews->avg('rating');
@endphp

@section('content')
<div x-data="product(@js($variants), @js($media))" class="container pb-32 pt-4 md:pb-16 md:pt-8">
    <nav class="mb-4 text-sm text-cream/60" aria-label="المسار">
        <a href="{{ route('shop') }}" class="hover:text-gold-light">المتجر</a>
        @if ($product->category) <span class="mx-1">/</span><a href="{{ route('shop', ['category' => $product->category->slug]) }}" class="hover:text-gold-light">{{ $product->category->name }}</a>@endif
        <span class="mx-1">/</span><span aria-current="page" class="text-cream/85">{{ $product->name }}</span>
    </nav>

    <div class="grid gap-8 md:grid-cols-2 md:gap-12">
        {{-- a) gallery / video --}}
        <div class="md:sticky md:top-24 md:self-start">
            <div class="relative aspect-square overflow-hidden rounded-[28px] bg-black" @touchstart="$el._x = $event.touches[0].clientX" @touchend="const dx = $event.changedTouches[0].clientX - $el._x; if (Math.abs(dx) > 40) swipe(dx > 0 ? 1 : -1)">
                @foreach ($gallery as $g)
                    <img src="{{ $g['src'] }}" alt="{{ $g['alt'] }}" width="900" height="900" decoding="async"
                         @if ($loop->first) fetchpriority="high" @else loading="lazy" x-cloak @endif
                         x-show="cur.type === 'image' && cur.src === @js($g['src'])" class="h-full w-full animate-kenburns object-cover">
                @endforeach
                <button type="button" @click="share(@js($product->name), @js(route('product', $product)))" aria-label="مشاركة المنتج" class="tap absolute left-4 top-4 z-10 grid h-10 w-10 place-items-center rounded-full bg-night/60 text-cream backdrop-blur-md"><x-icon name="share" class="h-5 w-5"/></button>
                <template x-if="cur.type === 'video'"><video :src="cur.src" :poster="cur.thumb" controls autoplay muted playsinline class="h-full w-full bg-black object-contain"></video></template>
                @if ($product->badge)<span class="absolute right-4 top-4 rounded-xl bg-clay px-3 py-1.5 text-[13px] font-bold text-white">{{ $product->badge }}</span>@endif
                <div class="absolute bottom-3 left-1/2 flex -translate-x-1/2 gap-1.5 md:hidden">
                    <template x-for="(it, i) in media" :key="i"><span class="h-1.5 rounded-full transition-all" :class="m === i ? 'w-5 bg-gold' : 'w-1.5 bg-cream/50'"></span></template>
                </div>
            </div>
            <div class="no-scrollbar mt-3 flex gap-2.5 overflow-x-auto">
                <template x-for="(it, i) in media" :key="i">
                    <button type="button" @click="m = i" class="relative h-[72px] w-[72px] shrink-0 overflow-hidden rounded-2xl border-2 transition" :class="m === i ? 'border-gold' : 'border-transparent opacity-75 hover:opacity-100'" :aria-label="it.type === 'video' ? 'الفيديو' : 'صورة ' + (i + 1)">
                        <img :src="it.thumb" alt="" class="h-full w-full object-cover">
                        <span x-show="it.type === 'video'" class="absolute inset-0 grid place-items-center bg-black/35"><x-icon name="play" class="h-5 w-5 text-white"/></span>
                    </button>
                </template>
            </div>
        </div>

        {{-- b) name, subtitle, weight chips --}}
        <div>
            @if ($product->category)<p class="eyebrow">{{ $product->category->name }}</p>@endif
            <h1 class="mt-1 font-display text-3xl font-extrabold md:text-[2.75rem] md:leading-tight">{{ $product->name }}</h1>
            @if ($product->subtitle)<p class="mt-1 text-cream/75">{{ $product->subtitle }}</p>@endif
            @if ($rating)
                <a href="#reviews" class="mt-3 inline-flex items-center gap-2 text-sm"><span class="flex text-gold">@for ($i = 0; $i < 5; $i++)<x-icon name="star" class="h-4 w-4 {{ $i < round($rating) ? '' : 'opacity-25' }}"/>@endfor</span><span class="text-cream/80">{{ number_format($rating, 1) }} · {{ $reviews->count() }} تقييم</span></a>
            @endif

            @if ($weights->isNotEmpty())
            <fieldset class="mt-6">
                <legend class="mb-2.5 font-bold">اختار الوزن</legend>
                <div class="flex flex-wrap gap-2">
                    <template x-for="(it, i) in variants" :key="it.id">
                        <button type="button" @click="vi = i"
                                class="inline-flex items-center gap-1.5 rounded-2xl px-3.5 py-2.5 text-[13px] font-semibold transition"
                                :class="vi === i ? 'bg-gold/20 text-cream ring-2 ring-gold' : 'bg-cream/5 text-cream/90 ring-1 ring-cream/15 hover:bg-cream/[.08]'"
                                :aria-pressed="vi === i">
                            <span x-text="it.name"></span>
                            <span x-show="it.wholesale" class="rounded-md bg-gold px-1.5 py-0.5 text-[10px] font-bold text-night">جملة</span>
                            <span class="font-display text-gold-light" x-text="'— ' + egp(it.price)"></span>
                        </button>
                    </template>
                </div>
            </fieldset>

            <div class="mt-5 flex flex-wrap items-baseline gap-2" x-show="variants.length">
                <b class="font-display text-3xl text-gold-light" x-text="egp(v.price)"></b>
                <s class="text-sm text-cream/50" x-show="v.old" x-text="Number(v.old).toLocaleString('en-US') + ' ج'"></s>
                <span class="rounded-md bg-clay px-1.5 py-0.5 text-[11px] font-bold text-white" x-show="v.saving" x-text="'وفّر ' + v.saving"></span>
            </div>
            @endif

            <template x-if="v && v.buyable">
                <div>
                    <div class="mt-5 flex items-center gap-3">
                        <div class="flex h-14 items-center rounded-2xl bg-cream/[.08]">
                            <button type="button" @click="dec" class="grid h-14 w-12 place-items-center" aria-label="قلل الكمية"><x-icon name="minus"/></button>
                            <span class="w-7 text-center font-display text-lg font-bold" x-text="qty" aria-live="polite"></span>
                            <button type="button" @click="inc" class="grid h-14 w-12 place-items-center" aria-label="زود الكمية"><x-icon name="plus"/></button>
                        </div>
                        <button type="button" @click="$store.cart.add(v.id, qty)" :disabled="$store.cart.busy === v.id" class="btn h-14 flex-1 border border-gold text-gold-light hover:bg-gold/10">
                            <x-icon name="cart"/><span x-text="$store.cart.busy === v.id ? 'بنضيف…' : 'أضف للسلة'"></span>
                        </button>
                    </div>
                    <div class="mt-3 hidden gap-2.5 md:flex">
                        <button type="button" @click="$store.quick.show(v.quick); $store.quick.qty = qty" class="btn-gold shine h-14 flex-1 font-display text-lg">اطلب سريع · الدفع عند الاستلام</button>
                        <a :href="v.wa" target="_blank" rel="noopener" class="btn-wa h-14 w-14" aria-label="اطلب واتساب"><x-icon name="wa" class="h-6 w-6"/></a>
                        <a href="tel:{{ setting('phone') }}" class="btn-ghost h-14 w-14" aria-label="اتصل بينا"><x-icon name="phone"/></a>
                    </div>
                </div>
            </template>
            <template x-if="v && !v.buyable">
                <a :href="v.wa" target="_blank" rel="noopener" class="btn-wa mt-5 h-14 w-full font-display text-lg">اسأل عن السعر واطلب واتساب</a>
            </template>

            @php $badges = setting_list('trust_badges'); @endphp
            @if (count($badges))
            <ul @class(['mt-5 grid gap-2 text-center text-xs', 'grid-cols-2' => count($badges) === 2 || count($badges) === 4, 'grid-cols-3' => count($badges) === 3 || count($badges) >= 5, 'grid-cols-1' => count($badges) === 1, 'md:grid-cols-4' => count($badges) === 4])>
                @foreach ($badges as $b)
                    <li class="rounded-2xl bg-cream/[.06] px-2 py-3"><x-icon :name="$b['icon'] ?? 'check'" class="mx-auto mb-1 text-gold-light"/>{{ $b['text'] ?? '' }}</li>
                @endforeach
            </ul>
            @endif
        </div>
    </div>

    {{-- c) عن المنتج --}}
    @if ($product->description)
    <section class="mt-12">
        <h2 class="mb-3 font-display text-2xl font-bold md:text-3xl">عن المنتج</h2>
        <p class="leading-8 text-cream/85 md:max-w-3xl">{{ $product->description }}</p>
    </section>
    @endif

    {{-- d) الفوايد --}}
    @if ($product->benefits)
    <section class="mt-12">
        <h2 class="mb-4 font-display text-2xl font-bold md:text-3xl">الفوايد</h2>
        <ul class="grid gap-3 sm:grid-cols-2">
            @foreach ($product->benefits as $b)
                <li class="flex items-start gap-3 rounded-2xl bg-cream/[.06] px-4 py-3.5 leading-7">
                    <span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-full bg-leaf text-cream"><x-icon name="check" class="h-3.5 w-3.5"/></span>
                    <span>{{ $b }}</span>
                </li>
            @endforeach
        </ul>
    </section>
    @endif

    {{-- e) طريقة الاستخدام --}}
    @if ($product->how_to_use)
    <section class="mt-12">
        <div class="rounded-3xl border border-gold/25 bg-gold/10 p-5 md:p-6">
            <h2 class="mb-3 font-display text-2xl font-bold">طريقة الاستخدام</h2>
            <p class="leading-8 text-cream/90">{{ $product->how_to_use }}</p>
            <a href="{{ wa_link('عندي سؤال عن '.$product->name) }}" target="_blank" rel="noopener" class="mt-4 inline-flex items-center gap-2 font-bold text-wa"><x-icon name="wa"/>عندك سؤال؟ اسألنا واتساب</a>
        </div>
    </section>
    @endif

    {{-- f) عروض فيها المنتج ده --}}
    @if ($liveOffers->isNotEmpty())
    <section class="mt-12">
        <h2 class="mb-4 font-display text-2xl font-bold md:text-3xl">عروض فيها المنتج ده</h2>
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ($liveOffers as $offer)
                @php $oq = quick_item($product, $offer); @endphp
                <article class="rounded-3xl border border-gold/30 bg-gradient-to-b from-leaf/40 to-cream/[.06] p-5">
                    <h3 class="font-display text-xl font-bold">{{ $offer->name }}</h3>
                    @if ($offer->note)<p class="mt-1.5 text-sm leading-7 text-cream/80">{{ $offer->note }}</p>@endif
                    <div class="mt-3 flex flex-wrap items-baseline gap-2">
                        <b class="font-display text-2xl text-gold-light">{{ egp($offer->price) }}</b>
                        @if ($offer->old_price)<s class="text-sm text-cream/50">{{ number_format($offer->old_price) }} ج</s>@endif
                        @if ($offer->saving)<span class="rounded-md bg-clay px-1.5 py-0.5 text-[11px] font-bold text-white">وفّر {{ number_format($offer->saving) }}</span>@endif
                    </div>
                    @if ($offer->offer_ends_at)
                        <p class="mt-2 text-xs text-cream/70">العرض لحد {{ $offer->offer_ends_at->translatedFormat('j F Y') }}</p>
                    @endif
                    @if ($oq)
                    <div class="mt-4 flex gap-2">
                        <button type="button" x-data @click="$store.quick.show(@js($oq))" class="btn-gold h-11 flex-1 text-[13px]">اطلب سريع</button>
                        <button type="button" x-data @click="$store.cart.add({{ $offer->id }})" :disabled="$store.cart.busy === {{ $offer->id }}" aria-label="أضف العرض للسلة" class="btn-ghost h-11 w-11"><x-icon name="plus"/></button>
                    </div>
                    @endif
                </article>
            @endforeach
        </div>
    </section>
    @endif

    {{-- g) disclaimer --}}
    <p class="mt-10 text-xs leading-6 text-cream/55">{{ site_text('disclaimer') }}</p>

    {{-- Q&A --}}
    @if ($faq->isNotEmpty())
    <section class="mt-12" aria-labelledby="faq-title">
        <h2 id="faq-title" class="mb-3 font-display text-2xl font-bold">أسئلة عن {{ $product->name }}</h2>
        <div class="space-y-2 md:max-w-3xl">
            @foreach ($faq as $f)
                <details class="group rounded-2xl bg-cream/[.06]">
                    <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 px-5 font-semibold [&::-webkit-details-marker]:hidden">{{ $f['q'] }}<span class="text-xl text-gold-light transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                    <p class="px-5 pb-4 leading-8 text-cream/85">{{ $f['a'] }}</p>
                </details>
            @endforeach
        </div>
    </section>
    @endif

    {{-- reviews --}}
    <section id="reviews" class="mt-12 scroll-mt-24" x-data="{ form: false }">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
            <h2 class="h2 text-2xl md:text-3xl">تقييمات {{ $product->name }}</h2>
            <button type="button" @click="form = !form" class="btn-ghost h-11 px-5" :aria-expanded="form">اكتب تقييمك</button>
        </div>

        <form x-show="form" x-transition x-cloak method="POST" action="{{ route('reviews.store', $product) }}" class="panel mb-6 grid gap-3 p-5 md:grid-cols-2">
            @csrf
            <div><label class="mb-1 block text-sm" for="r-name">اسمك</label><input id="r-name" name="name" required value="{{ old('name') }}" class="field"></div>
            <div><label class="mb-1 block text-sm" for="r-city">المحافظة</label><input id="r-city" name="city" value="{{ old('city') }}" class="field"></div>
            <div><label class="mb-1 block text-sm" for="r-phone">رقم الطلب (الموبايل) — علشان نعلّم «طلب مؤكد»</label><input id="r-phone" name="phone" type="tel" dir="ltr" value="{{ old('phone') }}" class="field text-right"></div>
            <div x-data="{ r: {{ old('rating', 5) }} }"><span class="mb-1 block text-sm">تقييمك</span><input type="hidden" name="rating" :value="r">
                <div class="flex h-13 items-center gap-1">@for ($i = 1; $i <= 5; $i++)<button type="button" @click="r = {{ $i }}" aria-label="{{ $i }} نجوم" class="text-gold" :class="r >= {{ $i }} ? '' : 'opacity-30'"><x-icon name="star" class="h-8 w-8"/></button>@endfor</div></div>
            <div class="md:col-span-2"><label class="mb-1 block text-sm" for="r-body">رأيك</label><textarea id="r-body" name="body" rows="3" required class="field h-auto py-3">{{ old('body') }}</textarea></div>
            <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
            @if ($errors->any())<p class="text-sm text-[#e8a091] md:col-span-2">{{ $errors->first() }}</p>@endif
            <button class="btn-gold h-12 md:col-span-2">ابعت التقييم</button>
        </form>

        @if ($reviews->isEmpty())
            <div class="panel p-8 text-center text-cream/75">لسه مفيش تقييمات للمنتج ده. لو جربته، اكتب رأيك وساعد غيرك يختار.</div>
        @else
            <div class="grid gap-3 md:grid-cols-3">@foreach ($reviews as $r) @include('partials.review-card', ['r' => $r]) @endforeach</div>
        @endif
    </section>

    {{-- related --}}
    @if ($related->isNotEmpty())
    <section class="mt-12">
        <h2 class="h2 mb-5 text-2xl md:text-3xl">ممكن يعجبك كمان</h2>
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-5">@foreach ($related as $p) @include('partials.product-card', ['p' => $p]) @endforeach</div>
    </section>
    @endif

    {{-- mobile sticky buy bar --}}
    <div class="buybar fixed inset-x-0 z-30 flex gap-2 border-t border-cream/10 bg-night/95 px-3 py-2.5 backdrop-blur-xl md:hidden">
        <template x-if="v && v.buyable">
            <button type="button" @click="$store.quick.show(v.quick); $store.quick.qty = qty" class="btn-gold shine h-13 flex-1 font-display">اطلب سريع · <span x-text="egp(v.price * qty)"></span></button>
        </template>
        <template x-if="v && v.buyable">
            <button type="button" @click="$store.cart.add(v.id, qty)" class="btn-ghost h-13 w-13 px-3" aria-label="أضف للسلة"><x-icon name="cart"/></button>
        </template>
        <template x-if="v">
            <a :href="v.wa" target="_blank" rel="noopener" class="btn-wa h-13 px-4" :class="!v.buyable && 'flex-1'" aria-label="واتساب"><x-icon name="wa" class="h-6 w-6"/><span x-show="!v.buyable">اسأل عن السعر</span></a>
        </template>
    </div>
</div>
@endsection

@push('scripts')
@if (setting('meta_pixel_id'))
<script>window.fbq && fbq('track', 'ViewContent', { content_name: @json($product->name), content_ids: @json($product->activeVariants->pluck('id')->map(fn ($i) => (string) $i)), currency: 'EGP' });</script>
@endif
@endpush
