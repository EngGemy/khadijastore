@php
    /** @var \App\Models\Product $p */
    $weights = product_weight_variants($p)->filter(fn ($w) => $w->buyable)->values();
    $v = $weights->first(fn ($w) => $w->id === $p->default_variant?->id) ?? $weights->first() ?? $p->default_variant;
    $options = $weights->map(fn ($w) => [
        'id' => $w->id,
        'label' => variant_chip_label($w),
        'price' => $w->price,
        'old' => $w->old_price,
        'saving' => $w->saving,
        'wholesale' => variant_is_wholesale($w),
        'quick' => quick_item($p, $w),
    ])->values();
    $sizes = product_sizes_line($p);
@endphp
<article
    x-data="{
        options: {{ \Illuminate\Support\Js::from($options) }},
        selectedId: {{ (int) ($v?->id ?? 0) }},
        get s() { return this.options.find(o => o.id === this.selectedId) || this.options[0] || null; },
        pick(id) { this.selectedId = id; },
        async add() {
            if (!this.s || $store.cart.busy === this.s.id) return;
            const ok = await $store.cart.add(this.s.id);
            if (!ok) return;
            this.added = true;
            clearTimeout(this.t);
            this.t = setTimeout(() => { this.added = false; }, 1500);
        },
        added: false, t: null,
    }"
    class="card-lift cream-card group flex flex-col overflow-hidden"
>
    <a href="{{ route('product', $p) }}" class="relative block aspect-[1/0.92] overflow-hidden bg-cream-200">
        <img src="{{ $p->cover }}" alt="{{ $p->name }}" width="600" height="552" loading="lazy" decoding="async" class="h-full w-full object-cover transition duration-700 group-hover:scale-[1.05]">
        @if ($p->badge)<span class="absolute right-2.5 top-2.5 rounded-full bg-clay px-2.5 py-1 text-[11px] font-bold text-white">{{ $p->badge }}</span>@endif
        <span x-show="s?.saving" x-cloak class="absolute left-2.5 top-2.5 rounded-full bg-gold px-2.5 py-1 text-[11px] font-extrabold text-night">وفّر <span x-text="egp(s?.saving)"></span></span>
        @if ($p->video)<span class="absolute bottom-2.5 left-2.5 grid h-8 w-8 place-items-center rounded-full bg-night/70 text-cream" title="فيه فيديو"><x-icon name="play" class="h-3.5 w-3.5"/></span>@endif
    </a>
    <div class="flex flex-1 flex-col p-3 md:p-4">
        <h3 class="font-semibold leading-snug text-ink md:text-[15px]"><a href="{{ route('product', $p) }}" class="hover:text-leaf">{{ $p->name }}</a></h3>
        @if ($p->subtitle)<p class="mt-0.5 line-clamp-1 text-xs text-muted">{{ $p->subtitle }}</p>@endif

        @if ($options->count() > 1)
            <div class="mt-2 flex flex-wrap gap-1.5" role="listbox" aria-label="اختار الوزن">
                <template x-for="o in options" :key="o.id">
                    <button type="button" @click="pick(o.id)"
                            role="option" :aria-selected="selectedId === o.id"
                            class="inline-flex items-center gap-1 rounded-full px-2.5 py-1.5 text-[11px] font-semibold transition"
                            :class="selectedId === o.id ? 'bg-leaf text-cream ring-1 ring-leaf' : 'bg-white text-ink ring-1 ring-cream-400 hover:bg-cream-200'">
                        <span x-text="o.label"></span>
                        <span x-show="o.wholesale" class="rounded bg-gold px-1 text-[9px] font-bold text-night">جملة</span>
                    </button>
                </template>
            </div>
        @elseif ($sizes)
            <p class="mt-1 text-[11px] leading-snug text-muted">{{ $sizes }}</p>
        @endif

        <div class="mb-3 mt-2">
            <div class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
                <b class="font-display text-lg text-leaf" x-text="egp(s?.price)"></b>
                <span class="text-xs text-muted" x-show="s?.label">/ <span x-text="s?.label"></span></span>
                <s class="text-xs text-muted" x-show="s?.old" x-text="egp(s?.old)" x-cloak></s>
            </div>
        </div>
        <div class="mt-auto flex gap-1.5">
            <template x-if="s?.quick">
                <button type="button" @click="$store.quick.show(s.quick)" class="btn-leaf h-11 flex-1 text-[13px]">اطلب سريع</button>
            </template>
            <template x-if="s?.quick">
                <button type="button" @click="add()" :disabled="$store.cart.busy === s?.id" aria-label="أضف للسلة"
                        class="btn-icon h-11 w-11 border border-cream-400 text-leaf hover:bg-cream-200">
                    <x-icon name="cart-plus" class="h-5 w-5" x-show="!added"/>
                    <x-icon name="check" class="h-5 w-5 text-leaf" x-cloak x-show="added"/>
                </button>
            </template>
            @if ($options->isEmpty() && ! $v?->buyable)
                <a href="{{ wa_link('عايز أعرف سعر '.$p->name) }}" target="_blank" rel="noopener" class="btn-wa h-11 flex-1 text-[13px]">اسأل عن السعر</a>
            @endif
        </div>
    </div>
</article>
