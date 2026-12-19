@extends('layouts.store')
@use('App\Support\Seo')
@php
    $minPrice = $product->activeVariants->pluck('price')->filter()->min();
    $seoTitle = $product->meta_title
        ?: title_limit($product->name.' — '.site_text('seo_product_suffix'), 55);
    if (! str_contains($seoTitle, (string) setting('store_name'))) {
        $seoTitle .= ' | '.setting('store_name');
    }
    $seoDesc = $product->meta_description ?: Seo::plain(
        trim($product->name.' '.($product->subtitle ? '— '.$product->subtitle.'. ' : '. ').Seo::plain($product->description, 110)
        .($minPrice ? ' السعر يبدأ من '.money($minPrice).'.' : '').' الدفع عند الاستلام والتوصيل لكل مصر.'), 160);
    if (\App\Support\ReethaCopy::isProduct($product)) {
        $seoTitle = $product->meta_title ?: title_limit('ريتا هندية شامبو طبيعي من غير سلفات | '.setting('store_name'), 60);
        $seoDesc = $product->meta_description ?: title_limit(\App\Support\ReethaCopy::geoAnswer(), 160);
    }
    $faq = Seo::productFaq($product);
@endphp
@section('title', title_limit($seoTitle, 60))
@section('description', $seoDesc)
@section('og_image', $product->cover)
@section('og_image_alt', $product->name)
@section('og_type', 'product')

@push('alternate')
    <link rel="alternate" type="text/markdown" href="{{ route('product', $product) }}.md" title="{{ $product->name }} (Markdown)">
@endpush
@push('og')
    @if ($minPrice)
        <meta property="product:price:amount" content="{{ $minPrice }}">
        <meta property="product:price:currency" content="{{ currency_code() }}">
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
    @php
        $geoAnswer = Seo::productGeoAnswer($product);
        $howStepsLd = how_to_steps($product->contentFor()['how_to_use'] ?? $product->how_to_use);
    @endphp
    @if ($geoAnswer)
        {{ Seo::script(Seo::answerBox('إيه هو '.$product->name.'؟', $geoAnswer, route('product', $product))) }}
        {{ Seo::script([
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            '@id' => route('product', $product).'#webpage',
            'url' => route('product', $product),
            'name' => $product->name,
            'speakable' => Seo::speakable(['.geo-answer-text', 'h1']),
            'mainEntity' => ['@id' => route('product', $product).'#product'],
        ]) }}
    @endif
    @if ($howToLd = Seo::howTo($product, $product->how_to_use, $howStepsLd)){{ Seo::script($howToLd) }}@endif
@endpush

@php
    $weights = product_weight_variants($product);
    $liveOffers = product_live_offers($product);
    $buyOptions = product_buy_options($product);
    $variants = $buyOptions->map(fn ($v) => [
        'id' => $v->id,
        'name' => variant_chip_label($v),
        'note' => $v->note, 'price' => $v->price, 'old' => $v->old_price,
        'saving' => $v->saving, 'buyable' => $v->buyable, 'free' => $v->free_shipping,
        'wholesale' => variant_is_wholesale($v),
        'is_offer' => (bool) $v->is_offer,
        'items' => offer_note_items($v->note),
        'quick' => quick_item($product, $v),
        'wa' => wa_link('عايز أطلب '.$product->name.' - '.$v->name),
    ])->values();
    $gallery = $product->images->isNotEmpty()
        ? $product->images->map(fn ($i) => ['src' => $i->url, 'alt' => $i->alt ?: $product->name])->values()
        : collect([['src' => $product->cover, 'alt' => $product->name]]);
    $media = $gallery->map(fn ($i) => ['type' => 'image', 'src' => $i['src'], 'thumb' => $i['src'], 'alt' => $i['alt']])->values();
    if ($product->video) {
        $media->splice(1, 0, [['type' => 'video', 'src' => $product->video_url, 'thumb' => $product->poster_url, 'alt' => 'فيديو '.$product->name]]);
    }
    $rating = $reviews->isNotEmpty() ? $reviews->avg('rating') : null;
    $activeAudience = $audience ?? \App\Support\Audience::current() ?? \App\Support\Audience::MALE;
    $isFemaleProductPage = $activeAudience === \App\Support\Audience::FEMALE;
    $audienceContent = $product->contentFor($activeAudience);
    $usageMethods = $audienceContent['usage_methods'] ?? [];
    $usageIntro = $audienceContent['how_to_use'] ?? null;
    $howSteps = how_to_steps($usageIntro);
    $audienceDescription = $audienceContent['description'] ?? $product->description;
    $recentProductPayload = [
        'id' => $product->id,
        'name' => $product->name,
        'slug' => $product->slug,
        'cover' => $product->cover,
    ];
@endphp

@section('content')
<div x-data="product(@js($variants), @js($media))" class="product-page pb-40 md:pb-16"
     data-recent-product='@json($recentProductPayload)'>
<div class="container min-w-0 overflow-x-clip pt-4 md:pt-8">
    <nav class="mb-4 flex flex-wrap items-center gap-x-1 gap-y-1 text-sm text-muted" aria-label="المسار">
        <a href="{{ route('shop') }}" class="hover:text-leaf">المتجر</a>
        @if ($product->category) <span>/</span><a href="{{ route('shop', ['category' => $product->category->slug]) }}" class="hover:text-leaf">{{ $product->category->name }}</a>@endif
        <span>/</span><span aria-current="page" class="line-clamp-1 min-w-0 text-ink">{{ $product->name }}</span>
    </nav>

    <div class="grid min-w-0 grid-cols-1 gap-6 md:grid-cols-2 md:gap-12">
        {{-- Gallery --}}
        <div class="min-w-0 w-full md:sticky md:top-24 md:self-start">
            <div class="relative aspect-[5/4] w-full max-h-[52vh] overflow-hidden rounded-[20px] bg-cream-200 sm:aspect-square sm:max-h-none" @touchstart="$el._x = $event.touches[0].clientX" @touchend="const dx = $event.changedTouches[0].clientX - $el._x; if (Math.abs(dx) > 40) swipe(dx > 0 ? 1 : -1)">
                @foreach ($gallery as $g)
                    <img src="{{ $g['src'] }}" alt="{{ $g['alt'] }}" width="900" height="900" decoding="async"
                         @if ($loop->first) fetchpriority="high" @else loading="lazy" x-cloak @endif
                         x-show="cur.type === 'image' && cur.src === @js($g['src'])" class="absolute inset-0 h-full w-full max-w-full object-cover">
                @endforeach
                <button type="button" @click="share(@js($product->name), @js(route('product', $product)))" aria-label="مشاركة المنتج" class="tap absolute left-3 top-3 z-10 grid h-10 w-10 place-items-center rounded-full bg-night/55 text-cream backdrop-blur-md"><x-icon name="share" class="h-5 w-5"/></button>
                <template x-if="cur.type === 'video'">
                    <video :src="cur.src" :poster="cur.thumb" controls playsinline class="absolute inset-0 h-full w-full bg-black object-contain"></video>
                </template>
                @if ($product->badge)<span class="absolute right-3 top-3 rounded-full bg-clay px-3 py-1.5 text-[13px] font-bold text-white">{{ $product->badge }}</span>@endif
                <div class="absolute bottom-3 left-1/2 flex -translate-x-1/2 gap-1.5 md:hidden">
                    <template x-for="(it, i) in media" :key="i"><span class="h-1.5 rounded-full transition-all" :class="m === i ? 'w-5 bg-gold' : 'w-1.5 bg-white/70'"></span></template>
                </div>
            </div>
            <div class="no-scrollbar mt-3 hidden gap-2.5 overflow-x-auto md:flex">
                <template x-for="(it, i) in media" :key="i">
                    <button type="button" @click="m = i" class="relative h-[72px] w-[72px] shrink-0 overflow-hidden rounded-[14px] border-2 transition" :class="m === i ? 'border-gold' : 'border-cream-400 opacity-80 hover:opacity-100'" :aria-label="it.type === 'video' ? 'الفيديو' : 'صورة ' + (i + 1)">
                        <img :src="it.thumb" :alt="it.alt || ''" class="h-full w-full object-cover">
                        <span x-show="it.type === 'video'" class="absolute inset-0 grid place-items-center bg-black/35"><x-icon name="play" class="h-5 w-5 text-white"/></span>
                    </button>
                </template>
            </div>
        </div>

        {{-- Title + weight chips (SSR) --}}
        <div class="min-w-0">
            @if ($product->category)
                <a href="{{ route('shop', ['category' => $product->category->slug]) }}" class="inline-flex rounded-full bg-leaf/10 px-3 py-1 text-sm font-semibold text-leaf ring-1 ring-leaf/20">{{ $product->category->name }}</a>
            @endif
            <h1 class="mt-2 font-display text-[1.65rem] font-bold leading-snug text-ink sm:text-3xl md:text-[2.5rem] md:leading-tight">{{ $product->name }}</h1>
            @if ($product->subtitle)<p class="mt-1 text-[15px] text-muted">{{ $product->subtitle }}</p>@endif
            @if (! empty($geoAnswer))
                <div class="mt-4" x-data>
                    @include('partials.geo-answer', [
                        'question' => 'إيه هو '.$product->name.'؟',
                        'answer' => $geoAnswer,
                        'citeUrl' => route('product', $product),
                    ])
                </div>
            @endif
            <p class="mt-3 text-[12px] text-muted">آخر تحديث للأسعار في المتجر: <time datetime="{{ \App\Support\Llms::lastUpdated() }}">{{ \App\Support\Llms::lastUpdated() }}</time> · <a href="{{ route('cite') }}" class="underline">صيغة الاقتباس</a></p>
            @if ($rating)
                <a href="#reviews" class="mt-3 inline-flex items-center gap-2 text-sm"><span class="flex text-gold">@for ($i = 0; $i < 5; $i++)<x-icon name="star" class="h-4 w-4 {{ $i < round($rating) ? '' : 'opacity-25' }}"/>@endfor</span><span class="text-muted">{{ number_format($rating, 1) }} · {{ $reviews->count() }} تقييم</span></a>
            @endif

            @if ($buyOptions->isNotEmpty())
            <fieldset class="mt-6">
                <legend class="mb-2.5 text-[15px] font-semibold text-ink">اختار الوزن أو العرض</legend>
                <div class="no-scrollbar -mx-1 flex gap-2 overflow-x-auto px-1 pb-1 md:mx-0 md:flex-wrap md:overflow-visible md:px-0">
                    @foreach ($buyOptions as $i => $w)
                        @php
                            $label = variant_chip_label($w);
                            $ws = variant_is_wholesale($w);
                        @endphp
                        <button type="button" @click="vi = {{ $i }}"
                                class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full px-3.5 py-2.5 text-[13px] font-semibold transition sm:text-[14px]"
                                :class="vi === {{ $i }}
                                    ? 'bg-leaf text-cream ring-2 ring-leaf'
                                    : ({{ $w->is_offer ? 'true' : 'false' }} ? 'bg-gold/15 text-ink ring-1 ring-gold/45 hover:bg-gold/25' : 'bg-white text-ink ring-1 ring-cream-400 hover:bg-cream-200')"
                                :aria-pressed="vi === {{ $i }}">
                            <span>{{ $label }}</span>
                            @if ($ws)<span class="rounded-full bg-gold px-1.5 py-0.5 text-[10px] font-bold text-night">جملة</span>@endif
                            <span class="font-display opacity-90">— {{ money($w->price) }}</span>
                        </button>
                    @endforeach
                </div>
            </fieldset>

            <div class="mt-5 flex flex-wrap items-baseline gap-2" x-show="variants.length">
                <b class="font-display text-3xl text-leaf" x-text="egp(v?.price)"></b>
                <s class="text-sm text-muted" x-show="v?.old" x-text="egp(v?.old)"></s>
            </div>
            <ul class="mt-3 flex flex-wrap gap-2" x-show="v?.items?.length" x-cloak aria-label="محتويات العرض">
                <template x-for="(it, i) in (v?.items || [])" :key="i">
                    <li class="rounded-full px-3 py-1 text-[13px] font-medium leading-snug"
                        :class="it.gift ? 'border border-gold/40 bg-gold/15 text-ink' : 'border border-cream-400 bg-white text-ink'">
                        <span x-text="it.text"></span><span x-show="it.gift" aria-hidden="true"> 🎁</span>
                    </li>
                </template>
            </ul>
            @endif

            <template x-if="v && v.buyable">
                <div>
                    <div class="mt-5 flex items-center gap-3">
                        <div class="flex h-12 items-center rounded-full bg-white ring-1 ring-cream-400">
                            <button type="button" @click="dec" class="grid h-12 w-12 place-items-center" aria-label="قلل الكمية"><x-icon name="minus"/></button>
                            <span class="w-7 text-center font-display text-lg font-bold" x-text="qty" aria-live="polite"></span>
                            <button type="button" @click="inc" class="grid h-12 w-12 place-items-center" aria-label="زود الكمية"><x-icon name="plus"/></button>
                        </div>
                        <button type="button" @click="$store.cart.add(v.id, qty)" :disabled="$store.cart.busy === v.id" class="btn h-12 flex-1 border border-leaf text-leaf hover:bg-leaf/10">
                            <x-icon name="cart"/><span x-text="$store.cart.busy === v.id ? 'بنضيف…' : 'أضف للسلة'"></span>
                        </button>
                    </div>
                    <div class="mt-3 hidden gap-2.5 md:flex">
                        <button type="button" @click="$store.quick.show(v.quick); $store.quick.qty = qty" class="btn-gold shine h-12 flex-1 font-display text-lg" x-text="v?.is_offer ? 'اطلب العرض · الدفع عند الاستلام' : 'اطلب سريع · الدفع عند الاستلام'"></button>
                        <a :href="v.wa" target="_blank" rel="noopener" class="btn-wa btn-icon" aria-label="اطلب واتساب"><x-icon name="wa" class="h-6 w-6"/></a>
                    </div>
                </div>
            </template>
            <template x-if="v && !v.buyable">
                <a :href="v.wa" target="_blank" rel="noopener" class="btn-wa mt-5 h-12 w-full font-display text-lg">اسأل عن السعر واطلب واتساب</a>
            </template>

            @if ($product->urgency_label)
                <p class="mt-4 rounded-[14px] border border-gold/35 bg-gold/10 px-3 py-2 text-sm font-semibold text-leaf">{{ $product->urgency_label }}</p>
            @endif

            @if ($product->origin_country || $product->purity_note || $product->form_type)
            <ul class="mt-4 flex flex-wrap gap-2 text-[12px]">
                @if ($product->form_type)<li class="rounded-full bg-white px-3 py-1 ring-1 ring-cream-400">{{ $product->form_type }}</li>@endif
                @if ($product->origin_country)<li class="rounded-full bg-white px-3 py-1 ring-1 ring-cream-400">منشأ: {{ $product->origin_country }}</li>@endif
                @if ($product->purity_note)<li class="rounded-full bg-white px-3 py-1 ring-1 ring-cream-400">{{ $product->purity_note }}</li>@endif
            </ul>
            @endif

            @if ($product->best_for)
            <div class="mt-3 flex flex-wrap gap-1.5">
                @foreach ($product->best_for as $tag)
                    <span class="rounded-full bg-leaf/10 px-2.5 py-1 text-[11px] font-semibold text-leaf">أفضل لـ {{ $tag }}</span>
                @endforeach
            </div>
            @endif

            <div class="mt-4 flex flex-wrap gap-2">
                <button type="button" class="btn-ghost h-10 px-4 text-sm"
                    x-data
                    @click="$store.wishlist.toggle(@js(['id'=>$product->id,'name'=>$product->name,'slug'=>$product->slug,'cover'=>$product->cover,'price'=>$product->defaultVariant?->price]))">
                    <x-icon name="star" class="h-4 w-4"/><span x-text="$store.wishlist.has({{ $product->id }}) ? 'في المفضلة' : 'المفضلة'"></span>
                </button>
                <a href="{{ route('compare', ['ids' => $product->id]) }}" class="btn-ghost h-10 px-4 text-sm"><x-icon name="root" class="h-4 w-4"/>قارن</a>
                @if ($compareCandidates->isNotEmpty())
                    <a href="{{ route('compare', ['ids' => $product->id.','.$compareCandidates->first()->id]) }}" class="btn-ghost h-10 px-4 text-sm">مع {{ $compareCandidates->first()->name }}</a>
                @endif
                <button type="button" class="btn-ghost h-10 px-4 text-sm" x-data
                    @click="window.sanadCopy(@js(($geoAnswer ?: $product->name).' — '.route('product', $product)), 'اتنسخ اقتباس المنتج')">نسخ اقتباس</button>
                <button type="button" class="btn-ghost h-10 px-4 text-sm print:hidden" onclick="window.print()">طباعة</button>
            </div>

            <p class="mt-3 text-[12px] leading-6 text-muted">التوافر: الطلب بيتأكد بالتليفون قبل الشحن — لو الحجم خلص هنقولك بديل مناسب. مش بنستخدم عدّاد وهمي.</p>
            <div class="mt-3 flex flex-wrap gap-2 text-[12px]">
                <a href="#herb-passport" class="rounded-full bg-white px-3 py-1 font-semibold text-leaf ring-1 ring-cream-400">هوية العشب</a>
                <a href="#faq" class="rounded-full bg-white px-3 py-1 font-semibold text-leaf ring-1 ring-cream-400">الأسئلة</a>
                <a href="#usage-methods" class="rounded-full bg-white px-3 py-1 font-semibold text-leaf ring-1 ring-cream-400">طريقة الاستخدام</a>
                <a href="#reviews" class="rounded-full bg-white px-3 py-1 font-semibold text-leaf ring-1 ring-cream-400">التقييمات</a>
                <a href="{{ route('smart.goals') }}" class="rounded-full bg-gold/15 px-3 py-1 font-semibold text-ink ring-1 ring-gold/35">مسار هدف مناسب</a>
            </div>
            <p class="mt-3 text-[12px] text-muted">موعد التوصيل التقريبي بيتحسب حسب محافظتك في السلة/الطلب السريع · <a class="underline" href="{{ wa_link('سؤال عن '.$product->name.' من صفحة المنتج') }}" target="_blank" rel="noopener">واتساب بسياق المنتج</a></p>

            @php $badges = setting_list('trust_badges'); @endphp
            @if (count($badges))
            <ul class="mt-5 grid grid-cols-2 gap-2 text-center text-xs md:grid-cols-4">
                @foreach (array_slice($badges, 0, 4) as $b)
                    <li class="rounded-[20px] bg-white px-2 py-3 ring-1 ring-cream-400"><x-icon :name="$b['icon'] ?? 'check'" class="mx-auto mb-1 text-leaf"/>{{ $b['text'] ?? '' }}</li>
                @endforeach
            </ul>
            @endif
        </div>
    </div>

    {{-- Semantic product stack: عن المنتج → الفوايد → طريقة الاستخدام (same order as /catalog) --}}
    @if (filled($audienceDescription))
    <section id="about" class="mt-12 scroll-mt-24" aria-labelledby="about-title">
        <p class="eyebrow">التفاصيل</p>
        <h2 id="about-title" class="mb-4 mt-1 font-display text-2xl font-bold md:text-3xl">{{ $isFemaleProductPage ? 'ليه يناسبكِ' : 'عن المنتج' }}</h2>
        <div class="cream-card grid items-center gap-5 overflow-hidden p-5 md:grid-cols-[200px_1fr] md:p-6">
            <img src="{{ $product->cover }}" alt="{{ $product->name }}" width="400" height="400" loading="lazy" decoding="async" class="aspect-square w-full rounded-[16px] object-cover transition duration-700 hover:scale-[1.03]">
            <div class="text-[15px] leading-8 text-ink/90" data-glossary-scope>{{ $audienceDescription }}</div>
        </div>
        <p class="mt-3 text-sm">
            <a href="{{ route('compare', ['ids' => $product->id]) }}" class="font-bold text-gold-light hover:underline">قارن {{ $product->name }} مع منتجات قريبة من فوايده ←</a>
        </p>
    </section>
    @endif

    @include('partials.product-benefits', ['product' => $product])

    @include('partials.herb-passport', ['product' => $product])

    @if (\App\Support\HerbEffects::hasAny($product))
    <section class="mt-12 scroll-mt-24" aria-labelledby="effects-title">
        <p class="eyebrow">بروفايل التأثير</p>
        <h2 id="effects-title" class="mb-4 mt-1 font-display text-2xl font-bold md:text-3xl">إزاي بيحسّس؟</h2>
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ($dimensions as $key => $meta)
                @php $score = \App\Support\HerbEffects::score($product, $key); @endphp
                @continue($score === null)
                <div class="rounded-[16px] bg-white p-4 ring-1 ring-cream-400">
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-2 font-semibold text-ink"><x-icon :name="$meta['icon']" class="h-4 w-4 text-leaf"/>{{ $meta['label'] }}</span>
                        <b class="text-leaf">{{ $score }}/10</b>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-cream-200"><div class="h-full rounded-full bg-gold" style="width:{{ $score * 10 }}%"></div></div>
                    <p class="mt-1.5 text-[12px] text-muted">{{ $meta['hint'] }}</p>
                </div>
            @endforeach
        </div>
        <a href="{{ route('compare', ['ids' => $product->id]) }}" class="mt-4 inline-flex text-sm font-bold text-gold-light hover:underline">قارن مع أعشاب تانية ←</a>
    </section>
    @endif

    @if (\App\Support\ReethaCopy::isProduct($product))
        @include('partials.reetha-prep')
    @else
        <div class="mt-12">
            <x-brew-guide-animation :product="$product" :sync-id="$product->slug" />
        </div>
    @endif

    @if (!empty($usageMethods))
    <section id="usage-methods" class="mt-12 scroll-mt-24" aria-labelledby="usage-methods-title">
        <p class="eyebrow">{{ $isFemaleProductPage ? '٨ طرق تحضير واستخدام' : 'أكتر من طريقة' }}</p>
        <h2 id="usage-methods-title" class="mt-1 font-display text-2xl font-bold md:text-3xl">{{ $isFemaleProductPage ? 'طرق التحضير والاستخدام' : 'طرق الاستخدام' }}</h2>
        @if (!empty($usageIntro))
            <p class="mt-3 max-w-3xl text-[15px] leading-8 text-ink/85">{{ $usageIntro }}</p>
        @endif
        <p class="mt-2 text-sm text-muted">
            <span class="font-bold text-leaf">{{ count($usageMethods) }}</span>
            {{ $isFemaleProductPage ? 'طرق جاهزة تختاري منها وتلتزمي بروتين يناسبك' : 'طرق عملية للاستخدام اليومي' }}
        </p>
        <ol class="mt-5 grid list-none gap-4 md:grid-cols-2">
            @foreach ($usageMethods as $i => $method)
                <li @class([
                    'relative flex gap-4 rounded-[20px] border p-4 md:p-5',
                    'border-rose-soft/50 bg-gradient-to-br from-rose-blush/40 to-white' => $isFemaleProductPage,
                    'border-cream-400 bg-white' => ! $isFemaleProductPage,
                ])>
                    <span @class([
                        'grid h-11 w-11 shrink-0 place-items-center rounded-2xl font-display text-lg font-extrabold',
                        'bg-rose text-cream' => $isFemaleProductPage,
                        'bg-leaf text-cream' => ! $isFemaleProductPage,
                    ]) aria-hidden="true">{{ $i + 1 }}</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="font-display text-lg font-bold text-ink">{{ $method['title'] ?? 'طريقة' }}</h3>
                        <p class="mt-2 text-[15px] leading-7 text-ink/85">{{ $method['body'] ?? '' }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
        <a href="{{ wa_link((\App\Support\ReethaCopy::isProduct($product) ? 'عايز أستفسر عن طريقة شامبو ' : 'عايز أستفسر عن طريقة استخدام ').$product->name) }}" target="_blank" rel="noopener" class="btn-wa mt-5 inline-flex h-11 items-center gap-2 px-4 text-sm"><x-icon name="wa" class="h-5 w-5"/>{{ \App\Support\ReethaCopy::isProduct($product) ? ($isFemaleProductPage ? 'اسألي عن طريقة الشامبو' : 'اسأل عن طريقة الشامبو') : ($isFemaleProductPage ? 'اسألي عن الجرعة المناسبة' : 'اسأل عن الجرعة المناسبة') }}</a>
    </section>
    @elseif ($howSteps)
    <section id="how-to-use" class="mt-12 scroll-mt-24" aria-labelledby="how-title">
        <div class="rounded-[20px] border border-gold/25 bg-gold/10 p-5 md:p-6">
            <div class="mb-4 flex items-center gap-3">
                <span class="grid h-11 w-11 place-items-center rounded-full bg-gold text-night"><x-icon name="cup" class="h-6 w-6"/></span>
                <div>
                    <p class="text-[13px] font-semibold text-gold-light">الاستخدام</p>
                    <h2 id="how-title" class="font-display text-2xl font-bold">طريقة الاستخدام</h2>
                </div>
            </div>
            <ol class="space-y-3">
                @foreach ($howSteps as $i => $step)
                    <li class="flex gap-3 text-[15px] leading-7">
                        <b class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-leaf font-display text-sm text-cream">{{ $i + 1 }}</b>
                        <span class="pt-0.5 text-ink/90">{{ $step }}</span>
                    </li>
                @endforeach
            </ol>
            <a href="{{ wa_link('عندي سؤال عن '.$product->name) }}" target="_blank" rel="noopener" class="mt-4 inline-flex min-h-11 items-center gap-2 font-bold text-wa"><x-icon name="wa"/>عندك سؤال؟ اسألنا واتساب</a>
        </div>
    </section>
    @endif

    @if ($product->show_dose_calculator && $product->dose_grams && ! \App\Support\ReethaCopy::isProduct($product))
    <section class="mt-12" x-data="{ days: {{ max(7, (int) $product->take_days ?: 7) }}, dose: {{ (float) $product->dose_grams }} }">
        <div class="rounded-[20px] border border-cream-400 bg-white p-5 md:p-6">
            <h2 class="font-display text-xl font-bold text-ink md:text-2xl">حاسبة الكمية التقريبية</h2>
            <p class="mt-1 text-sm text-muted">{{ $isFemaleProductPage ? 'حسب الجرعة الافتراضية للمنتج — استشيرينا لو عندك حالة خاصة.' : 'حسب الجرعة الافتراضية للمنتج — استشرنا لو عندك حالة خاصة.' }}</p>
            <label class="mt-4 block text-sm" for="dose-days">{{ $isFemaleProductPage ? 'كام يوم هتستخدمي؟' : 'كام يوم هتستخدم؟' }}</label>
            <input id="dose-days" type="range" min="7" max="60" step="1" x-model.number="days" class="mt-2 w-full accent-[#B8863A]">
            <p class="mt-3 text-[15px]">{{ $isFemaleProductPage ? 'هتحتاجي تقريبًا' : 'هتحتاج تقريبًا' }} <b class="text-gold-light" x-text="Math.ceil(days * dose) + ' جرام'"></b>
                · حوالي <b x-text="egp(Math.ceil(days * dose) * {{ (float) (shop_amount((float) ($product->price_per_gram ?: 0)) ?: 0) }})"></b></p>
        </div>
    </section>
    @endif

    @include('partials.smart.product-tools', ['product' => $product])

    {{-- عروض فيها المنتج ده --}}
    @if ($liveOffers->isNotEmpty())
    <section class="mt-12">
        <h2 class="mb-4 font-display text-2xl font-bold md:text-3xl">عروض فيها المنتج ده</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($liveOffers as $offer)
                @include('partials.deal-card', ['d' => $offer, 'grid' => true])
            @endforeach
        </div>
    </section>
    @endif

    <p class="mt-10 text-xs leading-6 text-cream/55">{{ site_text('disclaimer') }} المحتوى هنا للتعريف بالمنتج وطريقة الطلب — مش تشخيص أو علاج طبي.</p>

    @if (($boughtWith ?? collect())->isNotEmpty() || ($paired ?? collect())->isNotEmpty())
    <section class="mt-12">
        <h2 class="h2 mb-4 text-2xl md:text-3xl">{{ ($boughtWith ?? collect())->isNotEmpty() ? 'بيتطلب معاه كتير' : 'يكمل معاه حلو' }}</h2>
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-5">
            @foreach (($boughtWith->isNotEmpty() ? $boughtWith : $paired) as $p)
                @include('partials.product-card', ['p' => $p])
            @endforeach
        </div>
    </section>
    @endif

    {{-- FAQ --}}
    @if ($faq->isNotEmpty())
    <section id="faq" class="mt-12 scroll-mt-24" aria-labelledby="faq-title">
        <h2 id="faq-title" class="mb-3 font-display text-2xl font-bold">أسئلة عن {{ $product->name }}</h2>
        <div class="space-y-2 md:max-w-3xl">
            @foreach ($faq as $f)
                <details class="group rounded-[20px] bg-cream/[.06]">
                    <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 px-5 text-[15px] font-semibold [&::-webkit-details-marker]:hidden">{{ $f['q'] }}<span class="text-xl text-gold-light transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                    <p class="px-5 pb-4 leading-8 text-cream/85">{{ $f['a'] }}</p>
                </details>
            @endforeach
        </div>
    </section>
    @endif

    <section class="mt-12" aria-labelledby="ask-title">
        <h2 id="ask-title" class="mb-3 font-display text-2xl font-bold">اسأل عن المنتج</h2>
        @if (session('ok'))
            <p class="mb-3 rounded-[14px] bg-leaf/30 px-4 py-3 text-sm">{{ session('ok') }}</p>
        @endif
        @if (($questions ?? collect())->isNotEmpty())
            <div class="mb-5 space-y-2 md:max-w-3xl">
                @foreach ($questions as $q)
                    <details class="group rounded-[20px] bg-cream/[.06]">
                        <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 px-5 text-[15px] font-semibold [&::-webkit-details-marker]:hidden">{{ $q->question }}<span class="text-xl text-gold-light transition group-open:rotate-45">+</span></summary>
                        <p class="px-5 pb-4 leading-8 text-cream/85">{{ $q->answer }}</p>
                    </details>
                @endforeach
            </div>
        @endif
        <form method="POST" action="{{ route('product.ask', $product) }}" class="panel grid gap-3 p-5 md:max-w-2xl md:grid-cols-2">
            @csrf
            <div><label class="mb-1 block text-sm" for="ask-name">اسمك</label><input id="ask-name" name="name" required class="field" value="{{ old('name') }}"></div>
            <div><label class="mb-1 block text-sm" for="ask-phone">موبايل (اختياري)</label><input id="ask-phone" name="phone" type="tel" dir="ltr" class="field text-right" value="{{ old('phone') }}"></div>
            <div class="md:col-span-2"><label class="mb-1 block text-sm" for="ask-q">سؤالك</label><textarea id="ask-q" name="question" rows="3" required class="field h-auto py-3" maxlength="500">{{ old('question') }}</textarea></div>
            <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
            <button class="btn-gold h-12 md:col-span-2">ابعت السؤال</button>
        </form>
    </section>

    {{-- Reviews --}}
    <section id="reviews" class="mt-12 scroll-mt-24" x-data="{ form: false }">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
            <h2 class="h2 text-2xl md:text-3xl">تقييمات {{ $product->name }}</h2>
            <button type="button" @click="form = !form" class="btn-ghost h-11 px-5" :aria-expanded="form">اكتب تقييمك</button>
        </div>

        <form x-show="form" x-transition x-cloak method="POST" action="{{ route('reviews.store', $product) }}" class="panel mb-6 grid gap-3 p-5 md:grid-cols-2">
            @csrf
            <div><label class="mb-1 block text-sm" for="r-name">اسمك</label><input id="r-name" name="name" required value="{{ old('name') }}" class="field"></div>
            <div><label class="mb-1 block text-sm" for="r-city">المحافظة</label><input id="r-city" name="city" value="{{ old('city') }}" class="field"></div>
            <div><label class="mb-1 block text-sm" for="r-phone">رقم الطلب (الموبايل)</label><input id="r-phone" name="phone" type="tel" dir="ltr" value="{{ old('phone') }}" class="field text-right"></div>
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

    @if ($related->isNotEmpty())
    <section class="mt-12">
        <h2 class="h2 mb-5 text-2xl md:text-3xl">ممكن يعجبك كمان</h2>
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-5">@foreach ($related as $p) @include('partials.product-card', ['p' => $p]) @endforeach</div>
    </section>
    @endif

</div>{{-- /.container --}}

    {{-- Sticky mobile buy bar (above tabbar) --}}
    <div class="buybar fixed inset-x-0 z-40 border-t border-cream-400/80 bg-white/96 px-3 py-2.5 shadow-[0_-8px_24px_rgba(20,31,22,.08)] backdrop-blur-xl md:hidden">
        <div class="mb-1.5 flex items-center justify-between gap-3 text-[13px] text-muted" x-show="v">
            <span class="truncate font-medium text-ink" x-text="v?.name"></span>
            <b class="shrink-0 font-display text-leaf" x-text="egp(v?.price)"></b>
        </div>
        <div class="flex gap-2">
            <template x-if="v && v.buyable">
                <button type="button" @click="$store.cart.add(v.id, qty)" class="btn h-12 flex-1 border border-cream-400 bg-white text-[14px] font-semibold text-ink hover:bg-cream-200"><x-icon name="cart"/>أضف للسلة</button>
            </template>
            <template x-if="v && v.buyable">
                <button type="button" @click="$store.quick.show(v.quick); $store.quick.qty = qty" class="btn-gold shine h-12 flex-[1.35] font-display text-[14px]" x-text="v?.is_offer ? 'اطلب العرض' : 'اطلب سريع'"></button>
            </template>
            <template x-if="v && !v.buyable">
                <a :href="v.wa" target="_blank" rel="noopener" class="btn-wa h-12 flex-1">اسأل عن السعر</a>
            </template>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if (setting('meta_pixel_id'))
<script>window.fbq && fbq('track', 'ViewContent', { content_name: @json($product->name), content_ids: @json($product->activeVariants->pluck('id')->map(fn ($i) => (string) $i)), currency: @json(currency_code()) });</script>
@endif
@endpush
