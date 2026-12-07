@php
    /** @var \App\Models\Variant $d */
    $product = $d->product;
    $options = $product ? product_buy_options($product) : collect([$d])->filter(fn ($v) => $v->buyable);
    $payload = $options->map(fn ($v) => [
        'id' => $v->id,
        'label' => variant_chip_label($v),
        'name' => $v->name,
        'note' => $v->note,
        'items' => offer_note_items($v->note),
        'price' => $v->price,
        'old' => $v->old_price,
        'saving' => $v->saving,
        'is_offer' => (bool) $v->is_offer,
        'wholesale' => variant_is_wholesale($v),
        'tier' => offer_tier_line($v),
        'accent' => $v->is_offer ? offer_accent($v) : '#3A5A2E',
        'days' => offer_days_left($v),
        'image' => $v->image_url ?: $product?->cover,
        'quick' => quick_item($product, $v),
        'wa' => wa_link('عايز أطلب '.($product?->name ?? $v->name).' - '.$v->name),
        'ends' => ($v->offer_ends_at && ! offer_days_left($v))
            ? 'العرض لحد '.$v->offer_ends_at->translatedFormat('j F')
            : null,
    ])->values();
    $initial = $payload->firstWhere('id', $d->id) ?? $payload->first();
    $carousel = $carousel ?? false;
    $grid = $grid ?? false;
    $alt = $d->name.($d->note ? ' — '.$d->note : '');
@endphp
<article
    x-data="{
        options: {{ \Illuminate\Support\Js::from($payload) }},
        selectedId: {{ (int) ($initial['id'] ?? 0) }},
        get s() { return this.options.find(o => o.id === this.selectedId) || this.options[0] || null; },
        pick(id) { this.selectedId = id; },
    }"
    @class([
        'cream-card group flex flex-col overflow-hidden border-t-4',
        'w-[85%] shrink-0 snap-center md:w-auto' => $carousel,
        'w-full' => $grid || ! $carousel,
    ])
    :style="s ? `border-top-color: ${s.accent}` : 'border-top-color: {{ offer_accent($d) }}'"
>
    <a href="{{ $product ? route('product', $product) : '#' }}" class="relative block aspect-[4/3] overflow-hidden bg-cream-200" aria-label="{{ $d->name }}">
        <img :src="s?.image || @js($d->image_url ?: $product?->cover)" alt="{{ $alt }}" width="640" height="480" loading="lazy" decoding="async"
             class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
        <span x-show="s?.saving" x-cloak class="absolute right-3 top-3 rounded-full px-3 py-1 text-[13px] font-bold text-white shadow-card"
              :style="`background: ${s?.accent || '{{ offer_accent($d) }}'}`">وفّر <span x-text="egp(s?.saving)"></span></span>
        <span x-show="s?.days" x-cloak class="absolute left-3 top-3 rounded-full bg-night/80 px-3 py-1 text-[12px] font-bold text-cream backdrop-blur">باقي <span x-text="s?.days"></span> يوم</span>
    </a>
    <div class="flex flex-1 flex-col gap-3 p-4">
        <h3 class="flex items-center gap-2 font-display text-xl font-extrabold text-leaf">
            <span class="h-3 w-3 shrink-0 rounded-full" :style="`background: ${s?.accent || '{{ offer_accent($d) }}'}`" aria-hidden="true"></span>
            <span x-text="s?.name || @js($d->name)"></span>
        </h3>

        @if ($payload->count() > 1)
            <div>
                <p class="mb-2 text-sm font-semibold text-ink">اختار الحجم أو العرض</p>
                <div class="flex flex-wrap gap-2" role="listbox" aria-label="الأحجام والعروض">
                    <template x-for="o in options" :key="o.id">
                        <button type="button" @click="pick(o.id)"
                                role="option" :aria-selected="selectedId === o.id"
                                class="inline-flex items-center gap-1.5 rounded-full px-3 py-2 text-[13px] font-semibold transition"
                                :class="selectedId === o.id
                                    ? 'bg-leaf text-cream ring-2 ring-leaf'
                                    : (o.is_offer ? 'border border-gold/40 bg-gold/15 text-ink' : 'border border-leaf/20 bg-white text-ink hover:bg-cream-200')">
                            <span x-text="o.label"></span>
                            <span x-show="o.wholesale" class="rounded-md bg-gold px-1.5 py-0.5 text-[10px] font-bold text-night">جملة</span>
                        </button>
                    </template>
                </div>
            </div>
        @endif

        <template x-if="s?.items?.length">
            <ul class="flex flex-wrap gap-2" aria-label="محتويات العرض">
                <template x-for="(it, i) in s.items" :key="i">
                    <li class="rounded-full px-3 py-1 text-[13px] font-medium leading-snug"
                        :class="it.gift ? 'border border-gold/40 bg-gold/15 text-ink' : 'border border-leaf/20 bg-white text-ink'">
                        <span x-text="it.text"></span><span x-show="it.gift" aria-hidden="true"> 🎁</span>
                    </li>
                </template>
            </ul>
        </template>
        <p class="text-sm leading-7 text-muted" x-show="s && !s.items?.length && s.note" x-text="s?.note" x-cloak></p>

        <div class="mt-auto space-y-1.5 pt-1">
            <div class="flex flex-wrap items-baseline gap-2">
                <b class="font-display text-3xl text-leaf" x-text="egp(s?.price)"></b>
                <s class="text-sm text-muted" x-show="s?.old" x-text="egp(s?.old)" x-cloak></s>
            </div>
            <p class="inline-block rounded-lg bg-gold/15 px-3 py-1 text-sm font-bold text-ink" x-show="s?.tier" x-text="s?.tier" x-cloak></p>
            <p class="text-xs text-muted" x-show="s?.ends" x-text="s?.ends" x-cloak></p>
        </div>
        <div class="flex gap-2">
            <button type="button" x-show="s?.quick" x-cloak
                    @click="s?.quick && $store.quick.show(s.quick)"
                    class="btn h-12 flex-1 text-cream"
                    :style="`background: ${s?.accent || '{{ offer_accent($d) }}'}`"
                    x-text="s?.is_offer ? 'اطلب العرض' : 'اطلب سريع'"></button>
            <a :href="s?.wa || '#'" target="_blank" rel="noopener" :aria-label="'اطلب ' + (s?.name || '') + ' واتساب'"
               class="btn-icon border-2 border-leaf/25 bg-white text-leaf hover:bg-leaf/5"><x-icon name="wa" class="h-5 w-5"/></a>
        </div>
    </div>
</article>
