@php
    $nav = [['home', 'الرئيسية'], ['shop', 'المتجر'], ['topics', 'مواضيع'], ['smart.hub', 'ذكاء سند'], ['compare', 'قارن'], ['quiz', 'اختبار'], ['offers', 'العروض'], ['blog', 'مدونة'], ['knowledge', 'معرفة'], ['contact', 'تواصل']];
    $isHome = request()->routeIs('home');
    $themeLight = $themeLight ?? false;
@endphp
<header id="appbar" data-look-header @class([
    'appbar sticky z-30 backdrop-blur-xl transition-[background-color,border-color,box-shadow] duration-300',
    'border-b border-transparent bg-night/25' => $isHome,
    'border-b border-cream-400/70 bg-cream/90 text-ink' => ! $isHome && $themeLight,
    'border-b border-cream/10 bg-night/85' => ! $isHome && ! $themeLight,
])>
    <div class="container flex h-14 items-center gap-2 md:h-[72px] md:gap-8">
        @unless ($isHome)
            <button type="button" data-back data-fallback="{{ route('shop') }}" aria-label="رجوع" @class(['tap -me-1 grid h-11 w-11 shrink-0 place-items-center rounded-full md:hidden', 'hover:bg-ink/5' => $themeLight, 'hover:bg-cream/5' => ! $themeLight])><x-icon name="back" class="h-6 w-6"/></button>
        @endunless

        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5" aria-label="{{ setting('store_name') }} – الرئيسية">
            <img src="{{ asset('icons/icon-192.png') }}" alt="شعار {{ setting('store_name') }}" width="44" height="44" @class(['h-9 w-9 rounded-full object-cover md:h-11 md:w-11', 'ring-1 ring-cream-400' => $themeLight, 'ring-1 ring-cream/15' => ! $themeLight])>
            <span class="font-display text-xl font-bold max-md:hidden md:text-2xl">{{ setting('store_name') }}</span>
        </a>

        <nav class="hidden flex-1 items-center gap-1 md:flex" aria-label="القائمة الرئيسية">
            @foreach ($nav as [$r, $label])
                @php $navOn = $r === 'smart.hub' ? request()->routeIs('smart.*') : request()->routeIs($r); @endphp
                <a href="{{ route($r) }}" @class([
                    'rounded-full px-4 py-2 text-[15px] font-semibold transition',
                    'bg-gold/15 text-leaf ring-1 ring-gold/40' => $navOn && $themeLight,
                    'bg-gold/12 text-gold-light ring-1 ring-gold/35' => $navOn && ! $themeLight,
                    'text-ink/70 hover:bg-ink/5 hover:text-ink' => ! $navOn && $themeLight,
                    'text-cream/80 hover:bg-cream/5 hover:text-cream' => ! $navOn && ! $themeLight,
                ]) @if ($navOn) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <form action="{{ route('shop') }}" class="relative hidden shrink-0 lg:block" role="search">
            <label for="q" class="sr-only">دوّر على منتج</label>
            <input id="q" name="q" value="{{ request('q') }}" placeholder="دوّر على منتج" @class([
                'h-11 w-56 rounded-full pe-10 text-sm focus:border-gold focus:ring-gold',
                'border-cream-400 bg-white text-ink placeholder:text-muted' => $themeLight,
                'border-cream/15 bg-cream/5 text-cream placeholder:text-cream/40' => ! $themeLight,
            ])>
            <x-icon name="search" @class(['pointer-events-none absolute left-3.5 top-3 h-5 w-5', 'text-muted' => $themeLight, 'text-cream/50' => ! $themeLight])/>
        </form>

        <div class="ms-auto flex shrink-0 items-center gap-1.5 md:gap-2">
            @php $iconBtn = $themeLight ? 'tap relative hidden h-11 w-11 shrink-0 place-items-center rounded-full border border-cream-400 hover:bg-ink/5 md:grid' : 'tap relative hidden h-11 w-11 shrink-0 place-items-center rounded-full border border-cream/20 hover:bg-cream/5 md:grid'; @endphp
            @php($audienceValue = $audience ?? \App\Support\Audience::current())
            @if (\App\Support\Currency::enabled() && \App\Support\Currency::visitorCountry() !== 'EG')
                <div class="currency-switch" role="group" aria-label="تغيير العملة">
                    <a href="{{ route('currency.switch', 'EGP') }}" @class(['currency-switch__btn', 'is-on' => currency_code() === 'EGP'])>جنيه</a>
                    <a href="{{ route('currency.switch', 'LYD') }}" @class(['currency-switch__btn', 'is-on' => currency_code() === 'LYD'])>دينار</a>
                </div>
            @endif
            <div x-data class="audience-switch" role="group" aria-label="تغيير الجمهور">
                <button type="button" class="audience-switch__btn" :class="{ 'is-on': ($store.audience.value || @js($audienceValue)) === 'male' }" @click="$store.audience.switchTo('male')" aria-label="عرض للرجالة">
                    <x-icon name="man" class="h-4 w-4"/>
                </button>
                <button type="button" class="audience-switch__btn" :class="{ 'is-on': ($store.audience.value || @js($audienceValue)) === 'female' }" @click="$store.audience.switchTo('female')" aria-label="عرض للستات">
                    <x-icon name="woman" class="h-4 w-4"/>
                </button>
            </div>
            <a href="{{ route('wishlist') }}" x-data aria-label="المفضلة" class="{{ $iconBtn }}">
                <x-icon name="star"/>
                <span x-cloak x-show="$store.wishlist.items.length" x-text="$store.wishlist.items.length" class="absolute -left-1 -top-1 grid h-5 min-w-[1.25rem] place-items-center rounded-full bg-leaf px-1 text-[11px] font-bold leading-none text-cream"></span>
            </a>
            <button type="button" x-data @click="$store.search.show()" aria-label="بحث" @class(['tap grid h-10 w-10 shrink-0 place-items-center rounded-full md:h-11 md:w-11 lg:hidden', 'border border-cream-400 hover:bg-ink/5' => $themeLight, 'border border-cream/20 hover:bg-cream/5' => ! $themeLight])><x-icon name="search"/></button>
            <a href="tel:{{ setting('phone') }}" aria-label="اتصل بينا" @class([
                'tap shrink-0 place-items-center rounded-full',
                'border border-cream-400 hover:bg-ink/5' => $themeLight,
                'border border-cream/20 hover:bg-cream/5' => ! $themeLight,
                'hidden md:grid h-11 w-11' => $isHome,
                'grid h-10 w-10 md:h-11 md:w-11' => ! $isHome,
            ])><x-icon name="phone"/></a>
            <a href="{{ wa_link() }}" target="_blank" rel="noopener" aria-label="واتساب" @class(['tap shrink-0 place-items-center rounded-full bg-wa text-white', 'hidden md:grid h-11 w-11' => $isHome, 'grid h-10 w-10 md:h-11 md:w-11' => ! $isHome])><x-icon name="wa"/></a>
            <a href="{{ route('cart') }}" x-data aria-label="السلة" class="{{ $iconBtn }}">
                <x-icon name="cart"/>
                <span x-cloak x-show="$store.cart.count" x-text="$store.cart.count" class="absolute -left-1 -top-1 grid h-5 min-w-[1.25rem] place-items-center rounded-full bg-gold px-1 text-[11px] font-bold leading-none text-night"></span>
            </a>
            <a x-data :href="$store.cart.count ? '{{ route('cart') }}' : '{{ route('shop') }}'" class="btn-gold hidden h-11 shrink-0 whitespace-nowrap px-5 text-sm md:inline-flex">اطلب دلوقتي</a>
        </div>
    </div>
</header>
