@php
    $nav = [['home', 'الرئيسية'], ['shop', 'المتجر'], ['compare', 'قارن'], ['quiz', 'اختبار'], ['offers', 'العروض'], ['blog', 'مدونة'], ['guides', 'أدلة'], ['contact', 'تواصل']];
    $isHome = request()->routeIs('home');
@endphp
<header id="appbar" @class([
    'appbar sticky z-30 backdrop-blur-xl transition-[background-color,border-color] duration-300',
    'border-b border-transparent bg-night/25' => $isHome,
    'border-b border-cream/10 bg-night/85' => ! $isHome,
])>
    <div class="container flex h-14 items-center gap-2 md:h-[72px] md:gap-8">
        @unless ($isHome)
            <button type="button" data-back data-fallback="{{ route('shop') }}" aria-label="رجوع" class="tap -me-1 grid h-11 w-11 shrink-0 place-items-center rounded-full hover:bg-cream/5 md:hidden"><x-icon name="back" class="h-6 w-6"/></button>
        @endunless

        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5" aria-label="{{ setting('store_name') }} – الرئيسية">
            <img src="{{ asset('icons/icon-192.png') }}" alt="شعار {{ setting('store_name') }}" width="44" height="44" class="h-9 w-9 rounded-full object-cover ring-1 ring-cream/15 md:h-11 md:w-11">
            <span class="font-display text-xl font-bold max-md:hidden md:text-2xl">{{ setting('store_name') }}</span>
        </a>

        <nav class="hidden flex-1 items-center gap-1 md:flex" aria-label="القائمة الرئيسية">
            @foreach ($nav as [$r, $label])
                <a href="{{ route($r) }}" @class([
                    'rounded-full px-4 py-2 text-[15px] font-semibold transition',
                    'bg-gold/12 text-gold-light ring-1 ring-gold/35' => request()->routeIs($r),
                    'text-cream/80 hover:bg-cream/5 hover:text-cream' => ! request()->routeIs($r),
                ]) @if (request()->routeIs($r)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <form action="{{ route('shop') }}" class="relative hidden shrink-0 lg:block" role="search">
            <label for="q" class="sr-only">دوّر على منتج</label>
            <input id="q" name="q" value="{{ request('q') }}" placeholder="دوّر على منتج" class="h-11 w-56 rounded-full border-cream/15 bg-cream/5 pe-10 text-sm text-cream placeholder:text-cream/40 focus:border-gold focus:ring-gold">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-3 h-5 w-5 text-cream/50"/>
        </form>

        <div class="ms-auto flex shrink-0 items-center gap-1.5 md:gap-2">
            <a href="{{ route('wishlist') }}" x-data aria-label="المفضلة" class="tap relative hidden h-11 w-11 shrink-0 place-items-center rounded-full border border-cream/20 hover:bg-cream/5 md:grid">
                <x-icon name="star"/>
                <span x-cloak x-show="$store.wishlist.items.length" x-text="$store.wishlist.items.length" class="absolute -left-1 -top-1 grid h-5 min-w-[1.25rem] place-items-center rounded-full bg-leaf px-1 text-[11px] font-extrabold leading-none text-cream"></span>
            </a>
            <button type="button" x-data @click="$store.search.show()" aria-label="بحث" class="tap grid h-10 w-10 shrink-0 place-items-center rounded-full border border-cream/20 hover:bg-cream/5 md:h-11 md:w-11 lg:hidden"><x-icon name="search"/></button>
            <a href="tel:{{ setting('phone') }}" aria-label="اتصل بينا" @class(['tap shrink-0 place-items-center rounded-full border border-cream/20 hover:bg-cream/5', 'hidden md:grid h-11 w-11' => $isHome, 'grid h-10 w-10 md:h-11 md:w-11' => ! $isHome])><x-icon name="phone"/></a>
            <a href="{{ wa_link() }}" target="_blank" rel="noopener" aria-label="واتساب" @class(['tap shrink-0 place-items-center rounded-full bg-wa text-white', 'hidden md:grid h-11 w-11' => $isHome, 'grid h-10 w-10 md:h-11 md:w-11' => ! $isHome])><x-icon name="wa"/></a>
            <a href="{{ route('cart') }}" x-data aria-label="السلة" class="relative hidden h-11 w-11 shrink-0 place-items-center rounded-full border border-cream/20 hover:bg-cream/5 md:grid">
                <x-icon name="cart"/>
                <span x-cloak x-show="$store.cart.count" x-text="$store.cart.count" class="absolute -left-1 -top-1 grid h-5 min-w-[1.25rem] place-items-center rounded-full bg-gold px-1 text-[11px] font-extrabold leading-none text-night"></span>
            </a>
            <a x-data :href="$store.cart.count ? '{{ route('cart') }}' : '{{ route('shop') }}'" class="btn-gold hidden h-11 shrink-0 whitespace-nowrap px-5 text-sm md:inline-flex">اطلب دلوقتي</a>
        </div>
    </div>
</header>
