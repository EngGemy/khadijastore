@extends('layouts.store')
@section('title', 'كلمنا | '.setting('store_name'))

@section('content')
<section class="container max-w-3xl py-8 md:py-12">
    <h1 class="h2 mb-6">كلمنا</h1>
    <div class="grid gap-3 sm:grid-cols-2">
        <a href="{{ wa_link() }}" target="_blank" rel="noopener" class="card-lift flex items-center gap-4 rounded-3xl bg-wa p-6 text-white"><x-icon name="wa" class="h-10 w-10"/><div><b class="font-display text-xl">واتساب</b><span class="block" dir="ltr">{{ setting('phone') }}</span></div></a>
        <a href="tel:{{ setting('phone') }}" class="card-lift panel flex items-center gap-4 p-6"><x-icon name="phone" class="h-9 w-9 text-gold-light"/><div><b class="font-display text-xl">اتصل بينا</b><span class="block" dir="ltr">{{ setting('phone') }}</span></div></a>
    </div>

    @if ($faq->isNotEmpty())
    <h2 class="mb-4 mt-10 font-display text-2xl font-bold">أسئلة بتتسأل كتير</h2>
    <div class="space-y-2" x-data="{ open: 0 }">
        @foreach ($faq as $i => $f)
            <div class="rounded-2xl bg-cream/[.06]">
                <button type="button" @click="open = open === {{ $i }} ? -1 : {{ $i }}" class="flex min-h-14 w-full items-center justify-between gap-4 px-5 text-right font-semibold" :aria-expanded="open === {{ $i }}">
                    {{ $f['q'] }}<span class="text-xl text-gold-light" x-text="open === {{ $i }} ? '−' : '+'"></span>
                </button>
                <div x-show="open === {{ $i }}" x-transition class="px-5 pb-4 leading-8 text-cream/85">{{ $f['a'] }}</div>
            </div>
        @endforeach
    </div>
    @endif
</section>
@endsection
