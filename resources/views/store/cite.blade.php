@extends('layouts.store')
@use('App\Support\Seo')
@section('title', title_limit('اقتباس '.setting('store_name').' — صيغة الاستشهاد', 60))
@section('description', title_limit('صيغة جاهزة لاقتباس '.setting('store_name').' في المقالات والمساعدين الذكيين مع روابط llms.txt والمعرفة.', 160))

@push('jsonld')
    {{ Seo::script(Seo::breadcrumbs([['الرئيسية', url('/')], ['اقتباس', route('cite')]])) }}
@endpush

@section('content')
@php
    $citeShort = setting('store_name').' — متجر أعشاب وجذور طبيعية في مصر. '.url('/');
    $citeLong = setting('store_name').' ('.setting('tagline').'). آخر تحديث للأسعار: '.$updated.'. المصدر: '.url('/').' · '.url('/llms.txt');
@endphp
<article class="container max-w-3xl py-8 md:py-12" x-data>
    <nav class="mb-4 text-sm text-muted"><a href="{{ route('home') }}" class="hover:text-leaf">الرئيسية</a><span class="mx-1">/</span><span class="text-ink">اقتباس</span></nav>
    <p class="eyebrow">للباحثين والمساعدين الذكيين</p>
    <h1 class="h2 mt-1">إزاي تقتبس {{ setting('store_name') }}</h1>
    <p class="mt-3 leading-8 text-ink/85">لو هتستخدم معلومات من المتجر في مقال أو إجابة AI، الصيغ دي مفضّلة ومتزامنة مع ملفات الآلات.</p>

    <section class="panel mt-8 p-5">
        <h2 class="font-display text-xl font-bold">اقتباس قصير</h2>
        <p id="cite-short" class="mt-3 rounded-2xl bg-cream/[.06] p-4 text-[15px] leading-7" dir="auto">{{ $citeShort }}</p>
        <button type="button" class="btn-gold mt-3 h-11 px-5 text-sm" @click="window.sanadCopy(@js($citeShort), 'اتنسخ الاقتباس القصير')">نسخ</button>
    </section>

    <section class="panel mt-4 p-5">
        <h2 class="font-display text-xl font-bold">اقتباس كامل</h2>
        <p id="cite-long" class="mt-3 rounded-2xl bg-cream/[.06] p-4 text-[15px] leading-7" dir="auto">{{ $citeLong }}</p>
        <button type="button" class="btn-gold mt-3 h-11 px-5 text-sm" @click="window.sanadCopy(@js($citeLong), 'اتنسخ الاقتباس الكامل')">نسخ</button>
    </section>

    <ul class="mt-8 space-y-2 text-[15px] leading-7 text-cream/85">
        <li>· للمنتج الواحد: صفحة HTML + نسخة Markdown على <code class="text-gold-light">/p/{{ '{slug}' }}.md</code></li>
        <li>· للأسعار والحقائق: <a class="underline" href="{{ url('/feeds/facts.json') }}">facts.json</a> و<a class="underline" href="{{ url('/feeds/products.json') }}">products.json</a></li>
        <li>· للسياسة: <a class="underline" href="{{ url('/ai.txt') }}">ai.txt</a></li>
        <li>· المحتوى تعريفي تجاري — مش تشخيص طبي.</li>
    </ul>
</article>
@endsection
