@extends('layouts.store')
@section('title', 'المفضلة | '.setting('store_name'))
@section('robots', 'noindex,follow')

@section('content')
<div class="container min-w-0 pb-24 pt-6 md:pb-16 md:pt-10" x-data>
    <p class="eyebrow">محفوظ عندك</p>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="font-display text-3xl font-bold text-ink">المفضلة</h1>
            <p class="mt-2 text-sm text-muted">محفوظة على جهازك — تقدر ترجع تطلب في أي وقت.</p>
        </div>
        <button type="button" class="btn-ghost h-11 px-4 text-sm" x-show="$store.wishlist.items.length" x-cloak @click="$store.wishlist.share()">مشاركة المفضلة</button>
    </div>

    <div x-show="!$store.wishlist.items.length" x-cloak class="panel mt-8 p-8 text-center text-muted">
        لسه مفيش حاجة في المفضلة.
        <a href="{{ route('shop') }}" class="mt-4 inline-flex text-leaf underline">روح للمتجر</a>
    </div>

    <div class="mt-8 grid grid-cols-2 gap-3 md:grid-cols-4" x-show="$store.wishlist.items.length">
        <template x-for="item in $store.wishlist.items" :key="item.id">
            <div class="min-w-0 rounded-[18px] border border-cream-400 bg-white p-3 shadow-card">
                <a :href="'/p/' + item.slug">
                    <img :src="item.cover" alt="" class="aspect-square w-full rounded-[14px] object-cover">
                    <b class="mt-2 line-clamp-2 block text-sm text-ink" x-text="item.name"></b>
                    <span class="mt-1 block text-xs font-semibold text-leaf" x-text="item.price != null ? egp(item.price) : ''"></span>
                </a>
                <button type="button" class="mt-2 text-xs text-muted underline" @click="$store.wishlist.toggle(item)">شيل</button>
            </div>
        </template>
    </div>
</div>
@endsection
