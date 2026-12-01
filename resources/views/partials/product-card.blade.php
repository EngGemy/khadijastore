@php
    /** @var \App\Models\Product $p */
    $v = $p->default_variant;
    $quick = quick_item($p, $v);
    $sizes = product_sizes_line($p);
@endphp
<article class="card-lift cream-card group flex flex-col overflow-hidden">
    <a href="{{ route('product', $p) }}" class="relative block aspect-[1/0.92] overflow-hidden bg-cream-200">
        <img src="{{ $p->cover }}" alt="{{ $p->name }}" width="600" height="552" loading="lazy" decoding="async" class="h-full w-full object-cover transition duration-700 group-hover:scale-[1.05]">
        @if ($p->badge)<span class="absolute right-2.5 top-2.5 rounded-full bg-clay px-2.5 py-1 text-[11px] font-bold text-white">{{ $p->badge }}</span>@endif
        @if ($v?->saving)<span class="absolute left-2.5 top-2.5 rounded-full bg-gold px-2.5 py-1 text-[11px] font-extrabold text-night">وفّر {{ money($v->saving) }}</span>@endif
        @if ($p->video)<span class="absolute bottom-2.5 left-2.5 grid h-8 w-8 place-items-center rounded-full bg-night/70 text-cream" title="فيه فيديو"><x-icon name="play" class="h-3.5 w-3.5"/></span>@endif
    </a>
    <div class="flex flex-1 flex-col p-3 md:p-4">
        <h3 class="font-bold leading-snug text-ink md:text-[15px]"><a href="{{ route('product', $p) }}" class="hover:text-leaf">{{ $p->name }}</a></h3>
        @if ($p->subtitle)<p class="mt-0.5 line-clamp-1 text-xs text-muted">{{ $p->subtitle }}</p>@endif
        <div class="mb-3 mt-2">
            <div class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
                <b class="font-display text-lg text-leaf">{{ money($v?->price) }}</b>
                @if ($v?->name && $v->price !== null)<span class="text-xs text-muted">/ {{ $v->name }}</span>@endif
                @if ($v?->old_price)<s class="text-xs text-muted">{{ money($v->old_price) }}</s>@endif
            </div>
            @if ($sizes)<p class="mt-1 text-[11px] leading-snug text-muted">{{ $sizes }}</p>@endif
        </div>
        <div class="mt-auto flex gap-1.5">
            @if ($quick)
                <button type="button" x-data @click="$store.quick.show(@js($quick))" class="btn-leaf h-11 flex-1 text-[13px]">اطلب سريع</button>
                <button type="button"
                    x-data="{
                        added: false, t: null,
                        async add() {
                            if ($store.cart.busy === {{ $v->id }}) return;
                            const ok = await $store.cart.add({{ $v->id }});
                            if (!ok) return;
                            this.added = true;
                            clearTimeout(this.t);
                            this.t = setTimeout(() => { this.added = false; }, 1500);
                        }
                    }"
                    @click="add()"
                    :disabled="$store.cart.busy === {{ $v->id }}"
                    aria-label="أضف للسلة"
                    class="btn grid h-11 w-11 shrink-0 place-items-center border border-cream-400 text-leaf hover:bg-cream-200">
                    <x-icon name="cart-plus" class="h-5 w-5" x-show="!added"/>
                    <x-icon name="check" class="h-5 w-5 text-leaf" x-cloak x-show="added"/>
                </button>
            @else
                <a href="{{ wa_link('عايز أعرف سعر '.$p->name) }}" target="_blank" rel="noopener" class="btn-wa h-11 flex-1 text-[13px]">اسأل عن السعر</a>
            @endif
        </div>
    </div>
</article>
