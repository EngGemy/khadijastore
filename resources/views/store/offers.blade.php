@extends('layouts.store')
@use('App\Support\Seo')
@section('title', site_text('seo_title_offers'))
@section('description', 'أحدث عروض '.setting('store_name').($offers->isNotEmpty() ? ': '.$offers->take(4)->map(fn ($o) => $o->label)->implode('، ') : '').'. الدفع عند الاستلام والتوصيل لكل محافظات مصر.')

@push('jsonld')
    {{ Seo::script(Seo::itemList($offers->pluck('product')->unique('id')->values(), 'عروض '.setting('store_name'))) }}
    {{ Seo::script(Seo::breadcrumbs([['الرئيسية', url('/')], ['العروض', route('offers')]])) }}
@endpush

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
