@php
    $tabs = [['home', 'الرئيسية', 'home'], ['shop', 'المتجر', 'grid'], ['offers', 'العروض', 'tag'], ['cart', 'السلة', 'cart']];
    $themeLight = $themeLight ?? false;
@endphp
{{-- mobile: app-style tab bar --}}
<nav x-data id="tabbar" aria-label="قائمة التطبيق" class="tabbar pb-safe fixed inset-x-0 bottom-0 z-40 px-3 pt-2 md:hidden">
    <div @class([
        'flex h-16 items-stretch justify-around rounded-[22px] shadow-soft backdrop-blur-xl',
        'border border-cream-400/80 bg-white/95' => $themeLight,
        'border border-cream/12 bg-night/92' => ! $themeLight,
    ])>
        @foreach ($tabs as [$r, $label, $icon])
            @php $on = request()->routeIs($r); @endphp
            <a href="{{ route($r) }}" data-haptic @class([
                'tap relative flex flex-1 flex-col items-center justify-center gap-0.5 text-[11px] font-medium transition-colors',
                'text-leaf' => $on && $themeLight,
                'text-gold-light' => $on && ! $themeLight,
                'text-muted' => ! $on && $themeLight,
                'text-cream/65' => ! $on && ! $themeLight,
            ]) @if ($on) aria-current="page" @endif>
                @if ($on)<span class="absolute inset-x-7 top-0 h-[2px] rounded-b-full bg-gold" aria-hidden="true"></span>@endif
                <span class="relative">
                    <x-icon :name="$icon" @class(['h-[22px] w-[22px]', 'animate-pop' => $on])/>
                    @if ($r === 'cart')
                        <span x-cloak x-show="$store.cart.count" x-text="$store.cart.count" class="absolute -right-2.5 -top-1.5 grid h-[17px] min-w-[17px] place-items-center rounded-full bg-gold px-1 text-[10px] font-bold text-night"></span>
                    @endif
                </span>
                {{ $label }}
            </a>
        @endforeach
        <a href="{{ wa_link() }}" target="_blank" rel="noopener" data-haptic class="tap flex flex-1 flex-col items-center justify-center gap-0.5 text-[11px] font-medium text-wa">
            <x-icon name="wa" class="h-[22px] w-[22px]"/>واتساب
        </a>
    </div>
</nav>
