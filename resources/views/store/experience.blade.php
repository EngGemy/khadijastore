@extends('layouts.store')
@use('App\Support\Seo')
@section('title', title_limit('تجربة '.setting('store_name').' — '.$count.' ميزة للموقع والمحتوى', 60))
@section('description', title_limit('تعرّف على '.$count.' ميزة في تجربة '.setting('store_name').': إتاحة، معرفة، SEO ومحركات الذكاء، ومساعدة أثناء التسوق.', 160))

@push('jsonld')
    {{ Seo::script([
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'name' => 'ميزات تجربة '.setting('store_name'),
        'numberOfItems' => $count,
        'itemListElement' => collect($features)->map(fn ($f, $i) => [
            '@type' => 'ListItem',
            'position' => $i + 1,
            'name' => $f['title_ar'],
            'description' => $f['description_ar'],
        ])->all(),
    ]) }}
    {{ Seo::script(Seo::breadcrumbs([['الرئيسية', url('/')], ['تجربة سند', route('experience')]])) }}
@endpush

@section('content')
<section class="container max-w-5xl py-8 md:py-12">
    <nav class="mb-4 text-sm text-muted"><a href="{{ route('home') }}" class="hover:text-leaf">الرئيسية</a><span class="mx-1">/</span><span class="text-ink">تجربة سند</span></nav>
    <p class="eyebrow">شفافية المنتج</p>
    <h1 class="h2 mt-1">{{ $count }} ميزة تخلّي التعامل مع المتجر أوضح وأذكى</h1>
    <p class="mt-3 max-w-3xl leading-8 text-ink/85">حزمة تجربة سند: محتوى قابل للاقتباس، إتاحة، محاور مواضيع، وشفافية أعشاب مستوحاة من أفضل متاجر العالم (هوية النبات، تخزين، تعهدات جودة) ومتكيّفة مع مصر: واتساب، دفع عند الاستلام، وخبرة ٥٠ عامًا.</p>

    @php
        $groups = collect($features)->groupBy('group');
        $labels = \App\Support\ExperiencePack::groupLabels();
    @endphp
    @foreach ($labels as $key => $label)
        @continue(! isset($groups[$key]))
        <h2 class="mt-10 font-display text-2xl font-bold">{{ $label }} <span class="text-base font-semibold text-gold-light">({{ $groups[$key]->count() }})</span></h2>
        <ol class="mt-4 grid gap-3 md:grid-cols-2">
            @foreach ($groups[$key] as $f)
                <li class="panel p-4">
                    <p class="text-xs font-bold text-gold-light">#{{ $f['id'] }}</p>
                    <p class="mt-1 font-display text-lg font-bold">{{ $f['title_ar'] }}</p>
                    <p class="mt-1 text-sm leading-7 text-cream/75">{{ $f['description_ar'] }}</p>
                </li>
            @endforeach
        </ol>
    @endforeach

    <div class="mt-12 flex flex-wrap gap-3">
        <a href="{{ route('knowledge') }}" class="btn-gold h-11 px-5">مركز المعرفة</a>
        <a href="{{ route('topics') }}" class="btn-ghost h-11 px-5">المواضيع</a>
        <a href="{{ route('smart.hub') }}" class="btn-ghost h-11 px-5">ذكاء سند</a>
    </div>
</section>
@endsection
