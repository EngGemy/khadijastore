@extends('layouts.store')
@use('App\Support\Seo')
@section('title', title_limit('محاور '.setting('store_name').' — طاقة وهضم وهدوء وأكثر', 60))
@section('description', title_limit('تصفّح منتجات '.setting('store_name').' حسب الهدف: طاقة، هضم، مناعة، هدوء، عناية رجالي ونسائي.', 160))

@push('jsonld')
    {{ Seo::script(Seo::breadcrumbs([['الرئيسية', url('/')], ['المواضيع', route('topics')]])) }}
@endpush

@section('content')
<section class="container max-w-4xl py-8 md:py-12">
    <nav class="mb-4 text-sm text-muted"><a href="{{ route('home') }}" class="hover:text-leaf">الرئيسية</a><span class="mx-1">/</span><span class="text-ink">المواضيع</span></nav>
    <p class="eyebrow">محاور دلالية</p>
    <h1 class="h2 mt-1">اختار هدفك… وسنرشّحلك من الكتالوج</h1>
    <p class="mt-3 max-w-2xl leading-8 text-ink/85">صفحات مواضيع تساعد البحث التقليدي ومحركات الذكاء تفهم علاقة المنتجات بالأهداف — من غير ادعاءات طبية.</p>

    <div class="mt-8 grid gap-3 sm:grid-cols-2">
        @foreach ($topics as $t)
            <a href="{{ route('topics.show', $t['slug']) }}" class="cream-card block p-5 transition hover:-translate-y-0.5">
                <p class="font-display text-xl font-bold text-ink">{{ $t['title'] }}</p>
                <p class="mt-2 text-sm leading-7 text-muted">{{ $t['blurb'] }}</p>
                <p class="mt-3 text-xs font-semibold text-leaf">{{ $t['count'] }} منتج مرتبط</p>
            </a>
        @endforeach
    </div>
</section>
@endsection
