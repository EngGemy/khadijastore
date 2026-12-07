@extends('layouts.store')
@section('title', 'ستّاك أعشاب | ذكاء سند | '.setting('store_name'))
@section('description', 'ابنِ مجموعة أعشاب مقترحة حسب هدفك من متجر سند.')

@section('content')
<div class="container max-w-2xl pb-24 pt-6 md:pb-16 md:pt-10" x-data="smartStackPage()" x-init="load()">
    <p class="eyebrow">ذكاء سند</p>
    <h1 class="font-display text-3xl font-extrabold text-ink">ستّاك مقترح</h1>
    <p class="mt-2 text-sm text-muted">ابدأ بمنتج واحد أسبوع قبل ما تضيف التاني.</p>

    <div class="mt-6 flex flex-wrap gap-2">
        @foreach (['energy' => 'طاقة', 'calm' => 'هدوء', 'focus' => 'تركيز', 'libido' => 'حيوية'] as $g => $label)
            <button type="button" @click="goal = @js($g); fetchStack()" class="smart-chip" :class="goal === @js($g) ? 'smart-chip-active' : ''">{{ $label }}</button>
        @endforeach
    </div>

    <div class="smart-panel mt-8 bg-white p-6" x-show="loading">
        <p class="text-center text-muted">بنجهّز الستّاك…</p>
    </div>

    <div class="smart-panel mt-8 bg-white p-6" x-show="!loading && slugs.length" x-cloak>
        <h2 class="font-display text-lg font-bold text-ink">المنتجات في الاقتراح</h2>
        <ul class="mt-4 space-y-3">
            <template x-for="(slug, i) in slugs" :key="slug">
                <li>
                    <a :href="'/p/' + slug" class="flex items-center gap-3 rounded-[14px] bg-cream px-4 py-3 ring-1 ring-cream-400 hover:ring-leaf/40">
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-gold/20 text-sm font-bold text-night" x-text="i + 1"></span>
                        <span class="font-semibold text-ink" x-text="slug"></span>
                    </a>
                </li>
            </template>
        </ul>
        <p class="mt-4 text-sm leading-7 text-muted" x-text="note"></p>
    </div>

</div>
@endsection