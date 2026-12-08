@extends('layouts.store')
@section('title', 'السلة | '.setting('store_name'))
@section('robots', 'noindex,nofollow')

@php
    $data = $lines->map(fn ($l) => [
        'id' => $l['variant']->id,
        'product' => $l['variant']->product->name,
        'variant' => $l['variant']->name,
        'image' => $l['variant']->image_url,
        'price' => $l['price'],
        'list_price' => $l['list_price'],
        'qty' => $l['qty'],
        'line' => $l['line'],
        'auto_offer' => $l['auto_offer'],
        'discount_pct' => $l['discount_pct'],
    ])->values();
@endphp

@section('content')
<section class="container max-w-3xl py-8 md:py-12" x-data="cartPage(@js($data))">
    <h1 class="h2 mb-6">السلة</h1>

    <template x-if="!lines.length">
        <div>
            <div class="panel p-10 text-center">
                <x-icon name="cart" class="mx-auto h-12 w-12 text-muted"/>
                <p class="mt-3 text-lg text-ink">السلة فاضية</p>
                <a href="{{ route('offers') }}" class="btn-gold mt-5 h-12 px-6">شوف عروض النهارده</a>
            </div>
            <div class="mt-6">
                @include('partials.smart.empty-guide', ['kind' => 'cart'])
            </div>
        </div>
    </template>

    <ul class="space-y-3">
        <template x-for="l in lines" :key="l.id">
            <li class="flex items-center gap-3 rounded-3xl bg-white p-3 ring-1 ring-cream-400 transition" :class="saving === l.id && 'opacity-60'">
                <img :src="l.image" alt="" class="h-20 w-20 rounded-2xl object-cover">
                <div class="min-w-0 flex-1">
                    <b class="block truncate text-ink" x-text="l.product"></b>
                    <span class="block truncate text-sm text-muted" x-text="l.variant"></span>
                    <span x-show="l.auto_offer" x-cloak class="mt-1 inline-flex rounded-md bg-gold/20 px-1.5 py-0.5 text-[10px] font-bold text-night" x-text="'عرض تكميلي −' + (l.discount_pct || 10) + '%'"></span>
                    <div class="mt-2 flex items-center gap-1">
                        <button type="button" @click="set(l, l.qty - 1)" class="grid h-9 w-9 place-items-center rounded-xl border border-cream-400" aria-label="قلل"><x-icon name="minus" class="h-4 w-4"/></button>
                        <span class="w-8 text-center font-bold" x-text="l.qty"></span>
                        <button type="button" @click="set(l, l.qty + 1)" class="grid h-9 w-9 place-items-center rounded-xl border border-cream-400" aria-label="زود"><x-icon name="plus" class="h-4 w-4"/></button>
                    </div>
                </div>
                <div class="text-left">
                    <b class="font-display text-lg text-leaf" x-text="egp(l.price * l.qty)"></b>
                    <span x-show="l.auto_offer && l.list_price > l.price" x-cloak class="mt-0.5 block text-xs text-muted line-through" x-text="egp(l.list_price * l.qty)"></span>
                    <button type="button" @click="set(l, 0)" class="mt-2 block text-sm text-[#e8a091] hover:underline">حذف</button>
                </div>
            </li>
        </template>
    </ul>

    <template x-if="lines.length">
        <div>
            <div class="panel mt-5 space-y-2 p-5 text-[15px]">
                <div class="flex justify-between text-cream/85"><span>المنتجات</span><span x-text="egp(subtotal)"></span></div>
                <div class="flex justify-between text-cream/85"><span>الشحن</span><span>بيتحسب حسب المحافظة</span></div>
                <div class="flex justify-between border-t border-cream/10 pt-3 font-display text-xl font-extrabold"><span>الإجمالي</span><span class="text-gold-light" x-text="egp(subtotal)"></span></div>
            </div>
            <a href="{{ route('checkout') }}" class="btn-gold shine mt-4 h-14 w-full font-display text-lg">كمّل الطلب · الدفع عند الاستلام</a>
            <a href="{{ route('shop') }}" class="mt-3 block text-center text-sm text-cream/70 hover:text-gold-light">ضيف منتجات تانية</a>

            <div class="smart-panel mt-6 bg-white p-5" x-data="{
                offers: [],
                async init() {
                    try {
                        const { data } = await axios.get(@js(route('smart.cart-offers')));
                        this.offers = data.offers || [];
                    } catch (_) {}
                }
            }">
                <p class="eyebrow">ذكاء سند</p>
                <h2 class="mt-1 font-display text-lg font-bold text-ink">عروض تكمل السلة</h2>
                <ul class="mt-3 space-y-2" x-show="offers.length">
                    <template x-for="o in offers" :key="o.variant_id">
                        <li class="flex items-center justify-between gap-3 rounded-[14px] bg-cream px-3 py-2.5 ring-1 ring-cream-400">
                            <span class="text-sm text-ink" x-text="o.label"></span>
                            <a :href="o.product_slug ? '/p/' + o.product_slug : '{{ route('offers') }}'" class="text-sm font-bold text-leaf">شوف</a>
                        </li>
                    </template>
                </ul>
                <p class="mt-2 text-sm text-muted" x-show="!offers.length">مفيش عرض إضافي مناسب دلوقتي.</p>
            </div>
        </div>
    </template>
</section>
@endsection
