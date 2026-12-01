@extends('layouts.store')
@section('title', 'العروض | '.setting('store_name'))

@section('content')
<section class="container py-8 md:py-12">
    <p class="eyebrow">لفترة محدودة</p>
    <h1 class="h2 mt-1">كل العروض</h1>
    <p class="mt-2 text-cream/75">كل عرض تقدر تطلبه لوحده بضغطة، أو تضيفه للسلة مع منتجات تانية.</p>

    @if ($offers->isEmpty())
        <div class="panel mt-8 p-10 text-center">مفيش عروض دلوقتي. <a href="{{ route('shop') }}" class="text-gold-light underline">شوف المنتجات</a></div>
    @else
        <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($offers as $d)
                @include('partials.deal-card', ['d' => $d, 'grid' => true])
            @endforeach
        </div>
    @endif
</section>
@endsection
