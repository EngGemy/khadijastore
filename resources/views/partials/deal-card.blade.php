@php
    /** @var \App\Models\Variant $d */
    $quick = ['id' => $d->id, 'name' => $d->product->name, 'variant' => $d->name.($d->note ? ' · '.$d->note : ''), 'price' => $d->price, 'image' => $d->image_url, 'wa' => wa_link('عايز أطلب '.$d->label)];
@endphp
<article class="card-lift {{ ($grid ?? false) ? 'w-full' : 'w-[82%] shrink-0 snap-center md:w-auto' }} overflow-hidden rounded-[26px] border {{ ($flat ?? false) ? 'border-cream/15 bg-night-700' : 'border-gold/40 bg-gradient-to-b from-leaf to-night-800' }}">
    <a href="{{ route('product', $d->product) }}" class="relative block h-52 overflow-hidden md:h-56">
        <img src="{{ $d->image_url }}" alt="{{ $d->label }}" width="640" height="448" loading="lazy" decoding="async" class="h-full w-full object-cover transition duration-700 hover:scale-105">
        @if ($d->saving)<span class="absolute right-3.5 top-3.5 rounded-xl bg-clay px-3 py-1.5 text-[13px] font-bold text-white">وفّر {{ number_format($d->saving) }} جنيه</span>@endif
        @if ($d->free_shipping)<span class="absolute left-3.5 top-3.5 rounded-xl bg-gold px-3 py-1.5 text-[13px] font-bold text-night">شحن مجاني</span>@endif
    </a>
    <div class="p-5">
        <p class="text-xs font-bold text-gold-light">{{ $d->product->name }}</p>
        <h3 class="mt-1 font-display text-xl font-bold">{{ $d->name }}</h3>
        @if ($d->note)<p class="mt-1 text-sm text-cream/80">{{ $d->note }}</p>@endif
        <div class="my-4 flex items-baseline gap-2">
            <b class="font-display text-3xl text-gold-light">{{ number_format($d->price) }}</b><span>جنيه</span>
            @if ($d->old_price)<s class="text-cream/50">{{ number_format($d->old_price) }}</s>@endif
        </div>
        @if ($d->offer_ends_at)<p class="-mt-2 mb-3 text-xs text-cream/70">العرض لحد {{ $d->offer_ends_at->translatedFormat('j F') }}</p>@endif
        <div class="flex gap-2">
            <button type="button" x-data @click="$store.quick.show(@js($quick))" class="btn-gold {{ ($flat ?? false) ? '' : 'shine' }} h-12 flex-1">اطلب سريع</button>
            <button type="button" x-data @click="$store.cart.add({{ $d->id }})" :disabled="$store.cart.busy === {{ $d->id }}" aria-label="أضف للسلة" class="btn-ghost h-12 w-12"><x-icon name="plus"/></button>
        </div>
    </div>
</article>
