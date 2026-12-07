@extends('layouts.store')
@use('App\Support\Seo')
@section('title', title_limit($topic['title'].' | محاور '.setting('store_name'), 60))
@section('description', title_limit($topic['blurb'].' منتجات مختارة من '.setting('store_name').'.', 160))

@push('jsonld')
    {{ Seo::script(Seo::itemList($products, $topic['title'].' — '.setting('store_name'))) }}
    {{ Seo::script(Seo::breadcrumbs([
        ['الرئيسية', url('/')],
        ['المواضيع', route('topics')],
        [$topic['title'], route('topics.show', $topic['slug'])],
    ])) }}
@endpush

@section('content')
<section class="container max-w-5xl py-8 md:py-12">
    <nav class="mb-4 text-sm text-muted">
        <a href="{{ route('topics') }}" class="hover:text-leaf">المواضيع</a>
        <span class="mx-1">/</span>
        <span class="text-ink">{{ $topic['title'] }}</span>
    </nav>
    <p class="eyebrow">محور</p>
    <h1 class="h2 mt-1">{{ $topic['title'] }}</h1>
    <p class="mt-3 max-w-2xl leading-8 text-ink/85">{{ $topic['blurb'] }}</p>
    <p class="mt-2 text-xs text-muted">{{ site_text('disclaimer') }}</p>

    <div class="mt-8 grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-4">
        @forelse ($products as $p)
            @include('partials.product-card', ['p' => $p])
        @empty
            <p class="col-span-full text-muted">مفيش منتجات مطابقة دلوقتي — <a href="{{ route('shop') }}" class="underline">شوف المتجر</a>.</p>
        @endforelse
    </div>

    @if ($posts->isNotEmpty())
        <section class="mt-12">
            <h2 class="font-display text-2xl font-bold">مقالات قريبة من المحور</h2>
            <ul class="mt-4 space-y-2">
                @foreach ($posts as $post)
                    <li><a href="{{ route('blog.show', $post) }}" class="text-gold-light hover:underline">{{ $post->title }}</a></li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="mt-10 flex flex-wrap gap-3">
        <a href="{{ route('quiz') }}" class="btn-gold h-11 px-5">مش متأكد؟ خُد الاختبار</a>
        <a href="{{ route('smart.goals') }}" class="btn-ghost h-11 px-5">مسارات الأهداف</a>
    </div>
</section>
@endsection
