@extends('layouts.store')
@section('title', 'قارن الأعشاب | '.setting('store_name'))
@section('description', 'قارن الجينسنج والتونكات والماكا وغيرها جنب بعض: طاقة، تركيز، هدوء وتأمل، الشكل والسعر — عشان تختار بثقة.')

@section('content')
<div class="container pb-24 pt-6 md:pb-16 md:pt-10">
    <p class="eyebrow">اختيار أوضح</p>
    <h1 class="font-display text-3xl font-extrabold md:text-4xl">قارن الأعشاب</h1>
    <p class="mt-2 max-w-2xl text-[15px] leading-7 text-cream/75">اختار لحد 4 منتجات وشوف الفرق في التأثير والشكل والمنشأ. المقارنة للمساعدة في الاختيار — مش تشخيص طبي.</p>

    @if ($presets->isNotEmpty())
    <section class="mt-8" aria-label="مقارنات جاهزة">
        <h2 class="mb-3 font-display text-xl font-bold">مقارنات جاهزة</h2>
        <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-3">
            @foreach ($presets as $preset)
                <a href="{{ route('compare.show', $preset) }}" class="rounded-[20px] border border-cream/10 bg-cream/[.05] p-4 transition hover:border-gold/40 hover:bg-cream/[.08]">
                    <b class="font-display text-lg">{{ $preset->title }}</b>
                    @if ($preset->subtitle)<p class="mt-1 text-sm text-cream/65">{{ $preset->subtitle }}</p>@endif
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
                <h2 class="font-display text-xl font-bold">ابنِ مقارنتك</h2>
                <p class="text-sm text-cream/65">اختار من 2 لـ 4 منتجات</p>
            </div>
            <button type="button" class="btn-gold h-11 px-5" @click="go()" :disabled="ids.length < 2" :class="ids.length < 2 && 'opacity-50'">قارن دلوقتي</button>
        </div>

        <div class="grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-4">
            @foreach ($products as $p)
                <button type="button" @click="toggle({{ $p->id }})"
                    class="rounded-[18px] border p-3 text-start transition"
                    :class="ids.includes({{ $p->id }}) ? 'border-gold bg-gold/10' : 'border-cream/10 bg-cream/[.04] hover:border-cream/25'">
                    <img src="{{ $p->cover }}" alt="" class="mb-2 aspect-square w-full rounded-[14px] object-cover" loading="lazy">
                    <b class="line-clamp-2 text-sm">{{ $p->name }}</b>
                    @if ($p->defaultVariant?->price)
                        <p class="mt-1 text-xs text-gold-light">{{ money($p->defaultVariant->price) }}</p>
                    @endif
                </button>
            @endforeach
        </div>
    </section>

    @if ($compare->count() >= 2)
        @include('partials.compare-table', ['products' => $compare, 'dimensions' => $dimensions])
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('quiz') }}" class="btn-ghost h-11 px-5">مش متأكد؟ جرّب الاختبار</a>
            <a href="{{ route('guides') }}" class="btn-ghost h-11 px-5">أدلة الاستخدام</a>
        </div>
    @endif
</div>
@endsection
