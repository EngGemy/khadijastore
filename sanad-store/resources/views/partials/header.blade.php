@php
    $nav = [['home', 'الرئيسية'], ['shop', 'المتجر'], ['offers', 'العروض'], ['contact', 'تواصل']];
@endphp
<header class="sticky top-0 z-30 border-b border-cream/10 bg-night/85 backdrop-blur-xl">
    <div class="container flex h-16 items-center gap-4 md:h-[72px] md:gap-8">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5" aria-label="سند – الرئيسية">
            <img src="{{ asset('seed/logo.jpg') }}" alt="" class="h-10 w-10 rounded-full object-cover md:h-11 md:w-11">
            <span class="font-display text-xl font-extrabold md:text-2xl">{{ setting('store_name') }}</span>
        </a>

        <nav class="hidden flex-1 items-center gap-1 md:flex" aria-label="القائمة الرئيسية">
            @foreach ($nav as [$r, $label])
                <a href="{{ route($r) }}" @class([
                    'rounded-full px-4 py-2 text-[15px] font-semibold transition',
                    'bg-gold/15 text-gold-light ring-1 ring-gold/50' => request()->routeIs($r),
                    'hover:bg-cream/5' => ! request()->routeIs($r),
                ]) @if (request()->routeIs($r)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <form action="{{ route('shop') }}" class="relative hidden shrink-0 lg:block" role="search">
            <label for="q" class="sr-only">دوّر على منتج</label>
            <input id="q" name="q" value="{{ request('q') }}" placeholder="دوّر على منتج" class="h-11 w-56 rounded-full border-cream/15 bg-cream/5 pe-10 text-sm text-cream placeholder:text-cream/40 focus:border-gold focus:ring-gold">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-3 h-5 w-5 text-cream/50"/>
        </form>

        <div class="ms-auto flex shrink-0 items-center gap-2">
            <a href="tel:{{ setting('phone') }}" aria-label="اتصل بينا" class="grid h-11 w-11 shrink-0 place-items-center rounded-full border border-cream/20 hover:bg-cream/5"><x-icon name="phone"/></a>
            <a href="{{ wa_link() }}" target="_blank" rel="noopener" aria-label="واتساب" class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-wa text-white"><x-icon name="wa"/></a>
            <a href="{{ route('cart') }}" x-data aria-label="السلة" class="relative hidden h-11 w-11 shrink-0 place-items-center rounded-full border border-cream/20 hover:bg-cream/5 md:grid">
                <x-icon name="cart"/>
                <span x-cloak x-show="$store.cart.count" x-text="$store.cart.count" class="absolute -left-1 -top-1 grid h-5 min-w-[1.25rem] place-items-center rounded-full bg-gold px-1 text-[11px] font-extrabold leading-none text-night"></span>
            </a>
            <a href="{{ route('offers') }}" class="btn-gold hidden h-11 shrink-0 whitespace-nowrap px-5 text-sm md:inline-flex">اطلب دلوقتي</a>
        </div>
    </div>
</header>
