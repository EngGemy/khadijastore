@php
    $tabs = [['home', 'الرئيسية', 'home'], ['shop', 'المتجر', 'grid'], ['offers', 'العروض', 'tag'], ['cart', 'السلة', 'cart']];
@endphp
{{-- mobile: app-style tab bar --}}
<nav x-data aria-label="قائمة التطبيق" class="pb-safe fixed inset-x-0 bottom-0 z-40 px-3 pt-2 md:hidden">
    <div class="flex h-16 items-stretch justify-around rounded-[22px] border border-cream/10 bg-night-700/95 shadow-2xl shadow-black/50 backdrop-blur-xl">
        @foreach ($tabs as [$r, $label, $icon])
            <a href="{{ route($r) }}" @class(['relative flex flex-1 flex-col items-center justify-center gap-0.5 text-[11px] font-semibold', 'text-gold-light' => request()->routeIs($r), 'text-cream/70' => ! request()->routeIs($r)]) @if (request()->routeIs($r)) aria-current="page" @endif>
                <span class="relative">
                    <x-icon :name="$icon" class="h-[22px] w-[22px]"/>
                    @if ($r === 'cart')
                        <span x-cloak x-show="$store.cart.count" x-text="$store.cart.count" class="absolute -right-2.5 -top-1.5 grid h-[17px] min-w-[17px] place-items-center rounded-full bg-gold px-1 text-[10px] font-extrabold text-night"></span>
                    @endif
                </span>
                {{ $label }}
            </a>
        @endforeach
        <a href="{{ wa_link() }}" target="_blank" rel="noopener" class="flex flex-1 flex-col items-center justify-center gap-0.5 text-[11px] font-semibold text-wa">
            <x-icon name="wa" class="h-[22px] w-[22px]"/>واتساب
        </a>
    </div>
</nav>
