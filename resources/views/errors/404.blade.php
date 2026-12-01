@extends('layouts.store')
@section('title', 'الصفحة مش موجودة')
@section('robots', 'noindex,nofollow')

@section('content')
<section class="container max-w-lg py-20 text-center">
    <p class="font-display text-7xl font-extrabold text-gold-light">404</p>
    <h1 class="mt-4 font-display text-2xl font-bold">الصفحة دي مش موجودة</h1>
    <p class="mt-2 text-cream/75">يمكن المنتج اتشال أو الرابط فيه غلطة.</p>
    <div class="mt-6 flex justify-center gap-3">
        <a href="{{ route('shop') }}" class="btn-gold h-12 px-6">روح للمتجر</a>
        <a href="{{ wa_link() }}" target="_blank" rel="noopener" class="btn-wa h-12 px-6">كلمنا واتساب</a>
    </div>
</section>
@endsection
