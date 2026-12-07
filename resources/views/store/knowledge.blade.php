@extends('layouts.store')
@use('App\Support\Seo')
@section('title', title_limit('معرفة '.setting('store_name').' — حقائق ومنتجات ومحاور', 60))
@section('description', title_limit('مركز معرفة '.setting('store_name').': حقائق المتجر، الأقسام، المواضيع، والقاموس المختصر لمحركات البحث والمساعدين الذكيين.', 160))

@push('jsonld')
    {{ Seo::script([
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => 'معرفة '.setting('store_name'),
        'url' => route('knowledge'),
        'inLanguage' => 'ar-EG',
        'isPartOf' => ['@id' => url('/').'/#website'],
        'about' => ['@id' => Seo::orgId()],
        'dateModified' => $updated,
    ]) }}
    {{ Seo::script(Seo::breadcrumbs([['الرئيسية', url('/')], ['المعرفة', route('knowledge')]])) }}
@endpush

@section('content')
<article class="container max-w-4xl py-8 md:py-12">
    <nav class="mb-4 text-sm text-muted" aria-label="المسار">
        <a href="{{ route('home') }}" class="hover:text-leaf">الرئيسية</a><span class="mx-1">/</span><span class="text-ink">المعرفة</span>
    </nav>

    <p class="eyebrow">مركز المعرفة</p>
    <h1 class="h2 mt-1">{{ setting('store_name') }} — معرفة سريعة وموثوقة</h1>
    <p class="mt-3 text-lg leading-8 text-ink/85">صفحة واحدة للبشر ومحركات الإجابة: الحقائق، خط الخبرة، المحاور، والقاموس. محدّثة {{ $updated }}.</p>

    <section class="mt-8" aria-labelledby="facts-h">
        <h2 id="facts-h" class="font-display text-2xl font-bold">حقائق المتجر</h2>
        <dl class="panel mt-4 divide-y divide-cream/10 px-5 text-[15px]">
            @foreach ($facts as [$k, $v])
                <div class="grid gap-1 py-3.5 sm:grid-cols-[10rem_1fr] sm:gap-4">
                    <dt class="text-cream/60">{{ $k }}</dt>
                    <dd class="font-semibold leading-7">{{ $v }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="mt-3 text-xs text-muted">نفس الحقائق في <a class="underline" href="{{ url('/feeds/facts.json') }}">feeds/facts.json</a> و<a class="underline" href="{{ url('/llms.txt') }}">llms.txt</a>.</p>
    </section>

    <section class="mt-10" aria-labelledby="mile-h">
        <h2 id="mile-h" class="font-display text-2xl font-bold">خط زمني للثقة</h2>
        <ol class="mt-4 space-y-3">
            @foreach ($milestones as $m)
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

    <section class="mt-10" aria-labelledby="topics-h">
        <h2 id="topics-h" class="font-display text-2xl font-bold">محاور المواضيع</h2>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach ($topics as $t)
                <a href="{{ route('topics.show', $t['slug']) }}" class="panel block p-4 transition hover:ring-1 hover:ring-gold/40">
                    <p class="font-display text-lg font-bold">{{ $t['title'] }}</p>
                    <p class="mt-1 text-sm leading-7 text-cream/75">{{ $t['blurb'] }}</p>
                </a>
            @endforeach
        </div>
    </section>

    <section class="mt-10" aria-labelledby="gloss-h">
        <h2 id="gloss-h" class="font-display text-2xl font-bold">قاموس مختصر</h2>
        <dl class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach ($glossary as $term => $def)
                <div class="rounded-[16px] bg-cream/[.06] p-4 ring-1 ring-cream/10">
                    <dt class="font-bold text-gold-light">{{ $term }}</dt>
                    <dd class="mt-1 text-sm leading-7 text-cream/80">{{ $def }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    @if ($products->isNotEmpty())
        <section class="mt-10" aria-labelledby="prod-h">
            <h2 id="prod-h" class="font-display text-2xl font-bold">منتجات للتعرّف السريع</h2>
            <div class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-4">
                @foreach ($products as $p)
                    @include('partials.product-card', ['p' => $p])
                @endforeach
            </div>
        </section>
    @endif

    <p class="mt-10 text-xs leading-6 text-cream/55">{{ site_text('disclaimer') }} · <a href="{{ route('cite') }}" class="underline">إزاي تقتبس سند</a></p>
</article>
@endsection
