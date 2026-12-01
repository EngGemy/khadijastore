@php
    /** @var \App\Models\Variant $d */
    $quick = quick_item($d->product, $d);
    $accent = offer_accent($d);
    $days = offer_days_left($d);
    $items = offer_note_items($d->note);
    $tier = offer_tier_line($d);
    $img = $d->image_url ?: $d->product?->cover;
    $alt = $d->name.($d->note ? ' — '.$d->note : '');
    $carousel = $carousel ?? false;
    $grid = $grid ?? false;
@endphp
<article @class([
        'cream-card group flex flex-col overflow-hidden border-t-4',
        'w-[85%] shrink-0 snap-center md:w-auto' => $carousel,
        'w-full' => $grid || ! $carousel,
    ]) style="border-top-color: {{ $accent }}">
    <a href="{{ route('product', $d->product) }}" class="relative block aspect-[4/3] overflow-hidden bg-cream-200" aria-label="{{ $d->name }}">
        <img src="{{ $img }}" alt="{{ $alt }}" width="640" height="480" loading="lazy" decoding="async"
             class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
        @if ($d->saving)
            <span class="absolute right-3 top-3 rounded-full px-3 py-1 text-[13px] font-bold text-white shadow-card" style="background: {{ $accent }}">وفّر {{ money($d->saving) }}</span>
        @endif
        @if ($days)
            <span class="absolute left-3 top-3 rounded-full bg-night/80 px-3 py-1 text-[12px] font-bold text-cream backdrop-blur">باقي {{ $days }} يوم</span>
        @endif
    </a>
    <div class="flex flex-1 flex-col gap-3 p-4">
        <h3 class="flex items-center gap-2 font-display text-xl font-extrabold text-leaf">
            <span class="h-3 w-3 shrink-0 rounded-full" style="background: {{ $accent }}" aria-hidden="true"></span>
            {{ $d->name }}
        </h3>
        @if ($items)
            <ul class="flex flex-wrap gap-2" aria-label="محتويات العرض">
                @foreach ($items as $it)
                    <li @class([
                        'rounded-full px-3 py-1 text-[13px] font-medium leading-snug',
                        'border border-gold/40 bg-gold/15 text-ink' => $it['gift'],
                        'border border-leaf/20 bg-white text-ink' => ! $it['gift'],
                    ])>
                        {{ $it['text'] }}@if ($it['gift']) <span aria-hidden="true">🎁</span>@endif
                    </li>
                @endforeach
            </ul>
        @elseif ($d->note)
            <p class="text-sm leading-7 text-muted">{{ $d->note }}</p>
        @endif
        <div class="mt-auto space-y-1.5 pt-1">
            <div class="flex flex-wrap items-baseline gap-2">
                <b class="font-display text-3xl text-leaf">{{ money($d->price) }}</b>
                @if ($d->old_price)<s class="text-sm text-muted">{{ money($d->old_price) }}</s>@endif
            </div>
            @if ($tier)
                <p class="inline-block rounded-lg bg-gold/15 px-3 py-1 text-sm font-bold text-ink">{{ $tier }}</p>
            @endif
            @if ($d->offer_ends_at && ! $days)
                <p class="text-xs text-muted">العرض لحد {{ $d->offer_ends_at->translatedFormat('j F') }}</p>
            @endif
        </div>
        <div class="flex gap-2">
            @if ($quick)
                <button type="button" x-data @click="$store.quick.show(@js($quick))"
                        class="btn h-12 flex-1 text-cream" style="background: {{ $accent }}">اطلب العرض</button>
            @endif
            <a href="{{ wa_link('عايز أطلب '.$d->label) }}" target="_blank" rel="noopener" aria-label="اطلب {{ $d->name }} واتساب"
               class="btn h-12 w-12 border-2 border-leaf/25 bg-white text-leaf hover:bg-leaf/5"><x-icon name="wa" class="h-5 w-5"/></a>
        </div>
    </div>
</article>
