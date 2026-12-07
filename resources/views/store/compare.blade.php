@extends('layouts.store')
@section('title', 'قارن الأعشاب | '.setting('store_name'))
@section('description', 'قارن الجينسنج والتونكات والماكا وغيرها جنب بعض: طاقة، تركيز، هدوء وتأمل، الشكل والسعر — عشان تختار بثقة.')

@section('content')
<div class="container pb-24 pt-6 md:pb-16 md:pt-10">
    <p class="eyebrow">اختيار أوضح</p>
    <h1 class="font-display text-3xl font-bold md:text-4xl">قارن الأعشاب</h1>
    <p class="mt-2 max-w-2xl text-[15px] leading-7 text-muted">اختار لحد 4 منتجات وشوف الفرق في التأثير والشكل والمنشأ. المقارنة للمساعدة في الاختيار — مش تشخيص طبي.</p>

    @if ($presets->isNotEmpty())
    <section class="mt-8" aria-label="مقارنات جاهزة">
        <h2 class="mb-3 font-display text-xl font-bold text-ink">مقارنات جاهزة</h2>
        <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-3">
            @foreach ($presets as $preset)
                <a href="{{ route('compare.show', $preset) }}" class="rounded-[20px] border border-cream-400 bg-white p-4 shadow-card transition hover:border-gold/50">
                    <b class="font-display text-lg text-ink">{{ $preset->title }}</b>
                    @if ($preset->subtitle)<p class="mt-1 text-sm text-muted">{{ $preset->subtitle }}</p>@endif
                </a>
            @endforeach
        </div>
    </section>
    @endif

    <section class="mt-10" x-data="{
        ids: @js($compare->pluck('id')->values()),
        toggle(id) {
            id = Number(id);
            if (this.ids.includes(id)) this.ids = this.ids.filter(x => x !== id);
            else if (this.ids.length < 4) this.ids.push(id);
        },
        go() {
            if (this.ids.length < 2) return;
            window.location = '{{ route('compare') }}?ids=' + this.ids.join(',');
        }
    }">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="font-display text-xl font-bold text-ink">ابنِ مقارنتك</h2>
                <p class="text-sm text-muted">اختار من 2 لـ 4 منتجات</p>
            </div>
            <button type="button" class="btn-gold h-11 px-5" @click="go()" :disabled="ids.length < 2" :class="ids.length < 2 && 'opacity-50'">قارن دلوقتي</button>
        </div>

        <div class="grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-4">
            @foreach ($products as $p)
                <button type="button" @click="toggle({{ $p->id }})"
                    class="min-w-0 rounded-[18px] border p-3 text-start transition"
                    :class="ids.includes({{ $p->id }}) ? 'border-gold bg-gold/10' : 'border-cream-400 bg-white hover:border-gold/40'">
                    <img src="{{ $p->cover }}" alt="" class="mb-2 aspect-square w-full rounded-[14px] object-cover" loading="lazy">
                    <b class="line-clamp-2 text-sm text-ink">{{ $p->name }}</b>
                    @if ($p->defaultVariant?->price)
                        <p class="mt-1 text-xs font-semibold text-leaf">{{ money($p->defaultVariant->price) }}</p>
                    @endif
                </button>
            @endforeach
        </div>
    </section>

    @if ($compare->count() >= 2)
        @include('partials.compare-table', ['products' => $compare, 'dimensions' => $dimensions])

        <section class="smart-panel mt-8 bg-white p-5 md:p-6" x-data="{
            loading: false,
            verdict: '',
            winner: '',
            async load() {
                this.loading = true;
                try {
                    const { data } = await axios.post(@js(route('smart.compare-verdict')), {
                        product_ids: @js($compare->pluck('id')->values()),
                        goal: 'energy',
                    });
                    this.verdict = data.verdict || '';
                    this.winner = data.winner_slug || '';
                } finally {
                    this.loading = false;
                }
            }
        }" x-init="load()">
            <p class="eyebrow">ذكاء سند</p>
            <h2 class="mt-1 font-display text-xl font-bold text-ink md:text-2xl">حكم المقارنة الذكي</h2>
            <p class="mt-3 text-[15px] leading-7 text-ink/90" x-show="!loading" x-text="verdict"></p>
            <p class="mt-3 text-sm text-muted" x-show="loading">بنحلّل الفروقات…</p>
            <a x-show="winner" :href="'/p/' + winner" class="mt-4 inline-flex text-sm font-bold text-leaf hover:underline">شوف المنتج الأنسب ←</a>
        </section>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('quiz') }}" class="btn-ghost h-11 px-5">مش متأكد؟ جرّب الاختبار</a>
            <a href="{{ route('guides') }}" class="btn-ghost h-11 px-5">أدلة الاستخدام</a>
            <a href="{{ route('smart.hub') }}" class="btn-ghost h-11 px-5">مركز ذكاء سند</a>
        </div>
    @endif
</div>
@endsection
