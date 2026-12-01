@php
    /** @var \App\Models\Variant $d */
    $quick = ['id' => $d->id, 'name' => $d->product->name, 'variant' => $d->name.($d->note ? ' · '.$d->note : ''), 'price' => $d->price, 'image' => $d->image_url, 'wa' => wa_link('عايز أطلب '.$d->label)];
@endphp
{{-- mobile app-style compact deal card (swipe rail) --}}
<article class="w-[66%] shrink-0 overflow-hidden rounded-[24px] bg-cream/[.07] ring-1 ring-cream/10">
    <a href="{{ route('product', $d->product) }}" class="ah-skel relative block h-36 overflow-hidden">
        <img src="{{ $d->image_url }}" alt="{{ $d->label }}" width="480" height="288" loading="lazy" decoding="async" class="h-full w-full object-cover">
        @if ($d->saving)<span class="absolute right-2.5 top-2.5 rounded-full bg-clay px-2.5 py-1 text-[11px] font-bold text-white">وفّر {{ number_format($d->saving) }}</span>@endif
        @if ($d->free_shipping)<span class="ah-glass absolute bottom-2.5 right-2.5 rounded-full px-2.5 py-1 text-[10.5px] font-bold text-gold-light">شحن مجاني</span>@endif
    </a>
    <div class="flex items-end justify-between gap-2 p-3.5">
        <div class="min-w-0">
            <p class="truncate text-[11px] font-bold text-gold-light">{{ $d->product->name }}</p>
            <h3 class="truncate font-display text-[17px] font-bold leading-tight">{{ $d->name }}</h3>
            <div class="mt-1.5 flex items-baseline gap-1.5">
                <b class="font-display text-[22px] leading-none text-gold-light">{{ number_format($d->price) }}</b><span class="text-[11px]">جنيه</span>
                @if ($d->old_price)<s class="text-[11px] text-cream/40">{{ number_format($d->old_price) }}</s>@endif
            </div>
        </div>
        <button type="button" x-data data-haptic @click="$store.quick.show(@js($quick))" aria-label="اطلب {{ $d->label }} سريع" class="ah-press ah-fab grid h-11 w-11 shrink-0 place-items-center rounded-full bg-gold text-night"><x-icon name="plus" class="h-5 w-5" stroke-width="2.4"/></button>
    </div>
</article>
