@extends('layouts.store')
@section('title', 'المفضلة | '.setting('store_name'))
@section('robots', 'noindex,follow')

@section('content')
<div class="container pb-24 pt-6 md:pb-16 md:pt-10" x-data>
    <p class="eyebrow">محفوظ عندك</p>
    <h1 class="font-display text-3xl font-extrabold">المفضلة</h1>
    <p class="mt-2 text-sm text-cream/65">محفوظة على جهازك — تقدر ترجع تطلب في أي وقت.</p>

    <div x-show="!$store.wishlist.items.length" x-cloak class="panel mt-8 p-8 text-center text-cream/70">
        لسه مفيش حاجة في المفضلة.
        <a href="{{ route('shop') }}" class="mt-4 inline-flex text-gold-light underline">روح للمتجر</a>
    </div>

    <div class="mt-8 grid grid-cols-2 gap-3 md:grid-cols-4" x-show="$store.wishlist.items.length">
        <template x-for="item in $store.wishlist.items" :key="item.id">
            <div class="rounded-[18px] border border-cream/10 bg-cream/[.05] p-3">
                <a :href="'/p/' + item.slug">
                    <img :src="item.cover" alt="" class="aspect-square w-full rounded-[14px] object-cover">
                    <b class="mt-2 line-clamp-2 block text-sm" x-text="item.name"></b>
                    <span class="mt-1 block text-xs text-gold-light" x-text="item.price != null ? egp(item.price) : ''"></span>
                </a>
                <button type="button" class="mt-2 text-xs text-cream/60 underline" @click="$store.wishlist.toggle(item)">شيل</button>
            </div>
        </template>
    </div>
</div>
@endsection
