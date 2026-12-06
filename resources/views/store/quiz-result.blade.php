@extends('layouts.store')
@section('title', 'نتيجة الاختبار | '.setting('store_name'))
@section('robots', 'noindex,follow')

@section('content')
<div class="container max-w-2xl pb-24 pt-6 md:pb-16 md:pt-10">
    <p class="eyebrow">نتيجتك</p>
    <h1 class="font-display text-3xl font-extrabold">ترشيحات مناسبة ليك</h1>
    <p class="mt-2 text-cream/75">{{ $summary }}</p>
    <div class="mt-8 grid gap-3">
        @foreach ($products as $p)
            @include('partials.product-card', ['p' => $p])
        @endforeach
    </div>
    <a href="{{ route('quiz') }}" class="btn-ghost mt-6 inline-flex h-11 px-5">أعد الاختبار</a>
</div>
@endsection
