@extends('layouts.store')
@section('title', 'مسارات الأهداف | ذكاء سند | '.setting('store_name'))
@section('description', 'مسارات جاهزة لطاقة الصبح، هدوء المساء، والحيوية — من متجر سند.')

@section('content')
<div class="container pb-24 pt-6 md:pb-16 md:pt-10" x-data="smartGoalsPage()" x-init="load()">
    <p class="eyebrow">ذكاء سند</p>
    <h1 class="font-display text-3xl font-extrabold text-ink">مسارات حسب هدفك</h1>
    <p class="mt-2 text-sm text-muted">اختر اتجاه — وهنشوفلك منتج قوي في البيانات عندنا.</p>

    <div x-show="loading" class="smart-panel mt-8 p-8 text-center text-muted">بنجهّز المسارات…</div>

    <div class="mt-8 grid gap-4 md:grid-cols-3" x-show="paths.length" x-cloak>
        <template x-for="p in paths" :key="p.goal">
            <article class="smart-panel bg-white p-6">
                <h2 class="font-display text-xl font-bold text-ink" x-text="p.title"></h2>
                <p class="mt-2 text-sm text-muted">هدف: <span class="font-semibold text-leaf" x-text="p.goal"></span></p>
                <a
                    x-show="p.product_slug"
                    :href="'/p/' + p.product_slug"
                    class="btn-leaf mt-5 inline-flex h-11 px-5 text-sm"
                >شوف المنتج المقترح</a>
                <button
                    type="button"
                    x-show="!p.product_slug"
                    class="btn-ghost mt-5 h-11 border-cream-400 text-ink"
                    disabled
                >لسه بنحدّث الكتالوج</button>
            </article>
        </template>
    </div>

    <p class="mt-8 text-xs text-muted">للمساعدة في الاختيار فقط — مش علاج.</p>
</div>
@endsection