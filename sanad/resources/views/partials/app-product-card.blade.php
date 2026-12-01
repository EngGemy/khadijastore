@php
    /** @var \App\Models\Product $p */
    $v = $p->default_variant;
    $quick = quick_item($p, $v);
    $sizes = product_sizes_line($p);
@endphp
{{-- mobile app-style product tile: square photo, floating quick-order button, name + price --}}
<article class="ah-up">
    <div class="relative">
        <a href="{{ route('product', $p) }}" class="ah-skel ah-press relative block aspect-square overflow-hidden rounded-[22px]">
            <img src="{{ $p->cover }}" alt="{{ $p->name }}" width="400" height="400" loading="lazy" decoding="async" class="h-full w-full object-cover">
            @if ($p->badge)<span class="absolute right-2 top-2 rounded-full bg-clay px-2.5 py-1 text-[10.5px] font-bold text-white">{{ $p->badge }}</span>@endif
            @if ($v?->saving)<span class="ah-glass absolute left-2 top-2 rounded-full px-2.5 py-1 text-[10.5px] font-bold text-gold-light">وفّر {{ number_format($v->saving) }}</span>@endif
        </a>
        @if ($quick)
            <button type="button" x-data data-haptic @click="$store.quick.show(@js($quick))" aria-label="اطلب {{ $p->name }} سريع" class="ah-press ah-fab absolute bottom-2 left-2 grid h-10 w-10 place-items-center rounded-full bg-gold text-night"><x-icon name="plus" class="h-5 w-5" stroke-width="2.4"/></button>
        @else
            <a href="{{ wa_link('عايز أعرف سعر '.$p->name) }}" target="_blank" rel="noopener" aria-label="اسأل عن سعر {{ $p->name }}" class="ah-press ah-fab absolute bottom-2 left-2 grid h-10 w-10 place-items-center rounded-full bg-wa text-white"><x-icon name="wa" class="h-5 w-5"/></a>
        @endif
    </div>
    <div class="px-1 pt-2.5">
        <h3 class="line-clamp-1 text-[14.5px] font-bold leading-snug"><a href="{{ route('product', $p) }}">{{ $p->name }}</a></h3>
        <div class="mt-0.5 flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
            <b class="font-display text-[17px] text-gold-light">{{ egp($v?->price) }}</b>
            @if ($v?->name && $v->price !== null)<span class="text-[11px] text-cream/45">/ {{ $v->name }}</span>@endif
            @if ($v?->old_price)<s class="text-[11px] text-cream/40">{{ number_format($v->old_price) }}</s>@endif
        </div>
        @if ($sizes)<p class="mt-0.5 text-[10.5px] leading-snug text-cream/45">{{ $sizes }}</p>@endif
    </div>
</article>
