@php
    $highlightRows = $highlightRows ?? [];
@endphp
<section class="mt-10 overflow-x-auto rounded-[20px] border border-cream/10" aria-label="جدول المقارنة">
    <table class="min-w-[640px] w-full border-collapse text-sm">
        <thead>
            <tr class="bg-cream/[.06]">
                <th class="sticky right-0 bg-night-700 p-3 text-start font-semibold text-cream/70">المعيار</th>
                @foreach ($products as $p)
                    <th class="p-3 text-start align-bottom">
                        <a href="{{ route('product', $p) }}" class="block">
                            <img src="{{ $p->cover }}" alt="" class="mb-2 h-20 w-20 rounded-[14px] object-cover" loading="lazy">
                            <span class="font-display text-base font-bold text-cream hover:text-gold-light">{{ $p->name }}</span>
                        </a>
                        @if ($p->defaultVariant?->price)
                            <div class="mt-1 font-bold text-gold-light">{{ money($p->defaultVariant->price) }}</div>
                        @endif
                        <button type="button" class="mt-2 text-xs font-semibold text-gold-light underline"
                            x-data @click="$store.wishlist.toggle(@js(['id'=>$p->id,'name'=>$p->name,'slug'=>$p->slug,'cover'=>$p->cover,'price'=>$p->defaultVariant?->price]))">
                            <span x-text="$store.wishlist.has({{ $p->id }}) ? 'في المفضلة' : 'أضف للمفضلة'"></span>
                        </button>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            <tr class="border-t border-cream/10">
                <td class="sticky right-0 bg-night p-3 font-semibold text-cream/70">الشكل</td>
                @foreach ($products as $p)
                    <td class="p-3">{{ $p->form_type ?: '—' }}</td>
                @endforeach
            </tr>
            <tr class="border-t border-cream/10 bg-cream/[.03]">
                <td class="sticky right-0 bg-night-700 p-3 font-semibold text-cream/70">المنشأ</td>
                @foreach ($products as $p)
                    <td class="p-3">{{ $p->origin_country ?: '—' }}</td>
                @endforeach
            </tr>
            <tr class="border-t border-cream/10">
                <td class="sticky right-0 bg-night p-3 font-semibold text-cream/70">أفضل لـ</td>
                @foreach ($products as $p)
                    <td class="p-3">
                        @forelse (($p->best_for ?: []) as $tag)
                            <span class="mb-1 me-1 inline-block rounded-full bg-leaf/30 px-2 py-0.5 text-[11px]">{{ $tag }}</span>
                        @empty
                            —
                        @endforelse
                    </td>
                @endforeach
            </tr>
            @foreach ($dimensions as $key => $meta)
                <tr class="border-t border-cream/10 {{ $loop->even ? 'bg-cream/[.03]' : '' }}">
                    <td class="sticky right-0 {{ $loop->even ? 'bg-night-700' : 'bg-night' }} p-3 font-semibold text-cream/70">
                        <span class="inline-flex items-center gap-1.5"><x-icon :name="$meta['icon']" class="h-4 w-4 text-gold-light"/>{{ $meta['label'] }}</span>
                    </td>
                    @foreach ($products as $p)
                        @php $score = \App\Support\HerbEffects::score($p, $key); @endphp
                        <td class="p-3">
                            @if ($score === null)
                                <span class="text-cream/40">—</span>
                            @else
                                <div class="flex items-center gap-2">
                                    <div class="h-2 w-24 overflow-hidden rounded-full bg-cream/10">
                                        <div class="h-full rounded-full bg-gold" style="width: {{ $score * 10 }}%"></div>
                                    </div>
                                    <b>{{ $score }}/10</b>
                                </div>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
            @foreach ($highlightRows as $row)
                <tr class="border-t border-cream/10">
                    <td class="sticky right-0 bg-night p-3 font-semibold text-cream/70">{{ $row['label'] ?? '' }}</td>
                    @foreach ($products as $i => $p)
                        <td class="p-3">{{ $row['values'][$i] ?? '—' }}</td>
                    @endforeach
                </tr>
            @endforeach
            <tr class="border-t border-cream/10 bg-cream/[.03]">
                <td class="sticky right-0 bg-night-700 p-3 font-semibold text-cream/70">جملة سريعة</td>
                @foreach ($products as $p)
                    <td class="p-3 text-cream/80">{{ $p->compare_blurb ?: \Illuminate\Support\Str::limit($p->subtitle, 60) }}</td>
                @endforeach
            </tr>
            <tr class="border-t border-cream/10">
                <td class="sticky right-0 bg-night p-3"></td>
                @foreach ($products as $p)
                    <td class="p-3">
                        <a href="{{ route('product', $p) }}" class="btn-gold inline-flex h-10 px-4 text-sm">اطلب</a>
                    </td>
                @endforeach
            </tr>
        </tbody>
    </table>
</section>
