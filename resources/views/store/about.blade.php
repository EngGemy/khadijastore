@extends('layouts.store')
@use('App\Support\Seo')
@use('App\Support\Llms')
@php
    $name = setting('store_name');
    $productCount = $categories->sum(fn ($c) => $c->products->count());
    $rating = $reviews->avg('rating');
    $facts = Seo::facts();
    $updated = Llms::lastUpdated();
    $intro = site_text('about_intro');
    $steps = setting_list('order_steps');
@endphp
@section('title', site_text('seo_title_about'))
@section('description', Seo::plain($intro.' اعرف الأقسام والأسعار وطريقة الطلب والشحن.', 200))

@push('jsonld')
    {{ Seo::script([
        '@context' => 'https://schema.org',
        '@type' => 'AboutPage',
        'name' => 'من نحن — '.$name,
        'url' => route('about'),
        'inLanguage' => 'ar-EG',
        'description' => $intro,
        'dateModified' => $updated,
        'mainEntity' => ['@id' => Seo::orgId()],
        'isPartOf' => ['@id' => url('/').'/#website'],
    ]) }}
    {{ Seo::script(Seo::breadcrumbs([['الرئيسية', url('/')], ['من نحن', route('about')]])) }}
@endpush

@section('content')
<article class="container max-w-4xl py-8 md:py-12">
    <nav class="mb-4 text-sm text-muted" aria-label="المسار">
        <a href="{{ route('home') }}" class="hover:text-leaf">الرئيسية</a><span class="mx-1">/</span><span aria-current="page" class="text-ink">من نحن</span>
    </nav>

    <p class="eyebrow">من نحن</p>
    <h1 class="h2 mt-1">{{ $name }} — {{ setting('tagline') }}</h1>
    <p class="mt-4 text-lg leading-9 text-ink/90">{{ $intro }}</p>
    <p class="mt-3 leading-8 text-muted">{{ site_text('about_text') }}</p>

    <ul class="mt-6 grid grid-cols-2 gap-3 text-center sm:grid-cols-4">
        <li class="panel px-3 py-4"><b class="block font-display text-3xl text-leaf" x-data="heritageCount(50)" x-text="n">٥٠</b><span class="text-sm text-muted">عام خبرة</span></li>
        <li class="panel px-3 py-4"><b class="block font-display text-3xl text-leaf">{{ $productCount }}</b><span class="text-sm text-muted">منتج</span></li>
        <li class="panel px-3 py-4"><b class="block font-display text-3xl text-leaf">{{ $govCount }}</b><span class="text-sm text-muted">محافظة بنوصلها</span></li>
        <li class="panel px-3 py-4">
            @if ($rating)
                <b class="block font-display text-3xl text-leaf">{{ number_format($rating, 1) }}<span class="text-lg">/5</span></b><span class="text-sm text-muted">من {{ $reviews->count() }} تقييم</span>
            @else
                <b class="block font-display text-3xl text-leaf">كاش</b><span class="text-sm text-muted">عند الاستلام</span>
            @endif
        </li>
    </ul>

    <section class="mt-10" aria-labelledby="why-title">
        <h2 id="why-title" class="font-display text-2xl font-bold">ليه {{ $name }}؟</h2>
        <ul class="mt-4 grid gap-3 sm:grid-cols-3">
            <li class="panel p-4"><p class="font-bold text-gold-light">منشأ أوضح</p><p class="mt-1 text-sm leading-7 text-cream/75">بنكتب المنشأ وملاحظات النقاوة على المنتج لما تكون متاحة.</p></li>
            <li class="panel p-4"><p class="font-bold text-gold-light">دفع عند الاستلام</p><p class="mt-1 text-sm leading-7 text-cream/75">مفيش دفع مقدم — بتأكد الطلب وتدفع لما يوصلك.</p></li>
            <li class="panel p-4"><p class="font-bold text-gold-light">دعم واتساب</p><p class="mt-1 text-sm leading-7 text-cream/75">سؤال عن الجرعة أو العرض؟ رسالة جاهزة من صفحة المنتج.</p></li>
        </ul>
    </section>

    <section class="mt-10" aria-labelledby="pledges-title">
        <h2 id="pledges-title" class="font-display text-2xl font-bold">تعهدات الجودة</h2>
        <p class="mt-1 text-sm text-muted">مستوحاة من شفافية متاجر الأعشاب العالمية — ومتكيّفة مع طريقة شغل سند في مصر.</p>
        <ul class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach (\App\Support\ExperiencePack::qualityPledges() as $p)
                <li class="panel p-4">
                    <p class="font-bold text-gold-light">{{ $p['title'] }}</p>
                    <p class="mt-1 text-sm leading-7 text-cream/75">{{ $p['body'] }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="mt-10" aria-labelledby="mile-title">
        <h2 id="mile-title" class="font-display text-2xl font-bold">خط زمني للثقة</h2>
        <ol class="mt-4 space-y-3">
            @foreach (\App\Support\ExperiencePack::milestones() as $m)
                <li class="panel flex gap-4 p-4">
                    <span class="shrink-0 font-display text-lg font-bold text-gold-light">{{ $m['year'] }}</span>
                    <div>
                        <p class="font-bold">{{ $m['title'] }}</p>
                        <p class="mt-1 text-sm leading-7 text-cream/75">{{ $m['body'] }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- key facts: the same list that feeds llms.txt, so people, Google and AI assistants all read one truth --}}
    <section class="mt-10" aria-labelledby="facts-title">
        <h2 id="facts-title" class="font-display text-2xl font-bold">{{ $name }} في سطور</h2>
        <dl class="panel mt-4 divide-y divide-cream/10 px-5 text-[15px]">
            @foreach ($facts as [$k, $v])
                <div class="grid gap-1 py-3.5 sm:grid-cols-[10rem_1fr] sm:gap-4"><dt class="text-cream/60">{{ $k }}</dt><dd class="font-semibold leading-7">{{ $v }}</dd></div>
            @endforeach
        </dl>
    </section>

    @if ($categories->isNotEmpty())
    <section class="mt-10" aria-labelledby="cats-title">
        <h2 id="cats-title" class="font-display text-2xl font-bold">الأقسام والأسعار</h2>
        <p class="mt-1 text-sm text-cream/60">الأسعار محدّثة بتاريخ <time datetime="{{ $updated }}">{{ \Illuminate\Support\Carbon::parse($updated)->locale('ar')->translatedFormat('j F Y') }}</time></p>
        <div class="mt-4 overflow-hidden rounded-3xl border border-cream/10">
            <table class="w-full text-right text-sm md:text-[15px]">
                <thead class="bg-cream/[.06] text-sm text-cream/70">
                    <tr><th scope="col" class="px-3 py-3 font-semibold md:px-4">القسم</th><th scope="col" class="px-3 py-3 font-semibold md:px-4">المنتجات</th><th scope="col" class="px-3 py-3 font-semibold md:px-4">الأسعار</th></tr>
                </thead>
                <tbody class="divide-y divide-cream/10">
                    @foreach ($categories as $c)
                        @php $prices = $c->products->flatMap(fn ($p) => $p->activeVariants->pluck('price'))->filter(); @endphp
                        <tr class="align-top">
                            <th scope="row" class="w-[5.5rem] px-3 py-3.5 font-bold md:w-auto md:px-4"><a href="{{ route('shop', ['category' => $c->slug]) }}" class="hover:text-gold-light">{{ $c->name }}</a></th>
                            <td class="px-3 py-3.5 leading-7 text-cream/85 md:px-4">
                                @foreach ($c->products as $p)<a href="{{ route('product', $p) }}" class="hover:text-gold-light">{{ $p->name }}</a>@if (! $loop->last)، @endif @endforeach
                            </td>
                            <td class="px-3 py-3.5 font-semibold leading-7 text-gold-light md:whitespace-nowrap md:px-4">
                                @if ($prices->isEmpty()) اسأل واتساب
                                @elseif ($prices->min() === $prices->max()) <span class="whitespace-nowrap">{{ egp($prices->min()) }}</span>
                                @else من <span class="whitespace-nowrap">{{ egp($prices->min()) }}</span> لـ <span class="whitespace-nowrap">{{ egp($prices->max()) }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @endif

    <section class="mt-10" aria-labelledby="how-title">
        <h2 id="how-title" class="font-display text-2xl font-bold">إزاي تطلب من {{ $name }}؟</h2>
        <ol @class(['mt-4 grid gap-3', 'md:grid-cols-2' => count($steps) === 2 || count($steps) >= 4, 'md:grid-cols-3' => count($steps) === 3])>
            @foreach ($steps as $i => $s)
                <li class="panel p-5"><b class="font-display text-3xl text-gold">0{{ $i + 1 }}</b><h3 class="mt-1 font-display text-lg font-bold">{{ $s['title'] ?? '' }}</h3><p class="mt-1 leading-7 text-cream/75">{{ $s['text'] ?? '' }}</p></li>
            @endforeach
        </ol>
    </section>

    @if ($faq->isNotEmpty())
    <section class="mt-10" aria-labelledby="faq-title">
        <h2 id="faq-title" class="font-display text-2xl font-bold">أسئلة بتتسأل كتير</h2>
        <div class="mt-4 space-y-2">
            @foreach ($faq as $f)
                <details class="group rounded-2xl bg-cream/[.06]">
                    <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 px-5 font-semibold [&::-webkit-details-marker]:hidden">{{ $f['q'] }}<span class="text-xl text-gold-light transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                    <p class="px-5 pb-4 leading-8 text-cream/85">{{ $f['a'] }}</p>
                </details>
            @endforeach
        </div>
    </section>
    @endif

    <div class="mt-10 flex flex-wrap gap-3">
        <a href="{{ route('shop') }}" class="btn-gold shine h-14 px-7 font-display">تسوّق المنتجات</a>
        <a href="{{ wa_link() }}" target="_blank" rel="noopener" class="btn-wa h-14 px-6"><x-icon name="wa"/>كلمنا واتساب</a>
    </div>
    <p class="mt-6 text-xs leading-6 text-cream/55">{{ site_text('disclaimer') }}</p>
</article>
@endsection
