@extends('layouts.store')
@section('title', 'طلبك وصلنا | '.setting('store_name'))
@section('robots', 'noindex,nofollow')

@section('content')
<section class="container max-w-xl py-14 text-center md:py-20">
    <div class="relative mx-auto h-28 w-28">
        <span class="absolute inset-0 animate-ping rounded-full border-2 border-gold opacity-40"></span>
        <div class="grid h-full w-full animate-pop place-items-center rounded-full bg-gold shadow-[0_0_70px_rgba(217,164,65,.5)]"><x-icon name="check" class="h-14 w-14 text-night" stroke-width="2.6"/></div>
    </div>
    <h1 class="mt-8 font-display text-4xl font-extrabold">طلبك وصلنا</h1>
    <p class="mt-3 leading-8 text-cream/85">رقم طلبك <b dir="ltr" class="text-gold-light">{{ $order->code }}</b>. هنكلمك على <b dir="ltr">{{ $order->phone }}</b> نأكد الطلب، وبعدها يطلعلك. والدفع لما يوصلك.</p>

    <div class="panel mt-8 p-5 text-right">
        <ul class="space-y-2 text-sm">
            @foreach ($order->items as $i)<li class="flex justify-between"><span>{{ $i->product_name }} ({{ $i->variant_name }}) × {{ $i->qty }}</span><b>{{ egp($i->line_total, $order->currency) }}</b></li>@endforeach
            <li class="flex justify-between text-cream/75"><span>الشحن</span><span>{{ $order->shipping_fee ? egp($order->shipping_fee, $order->currency) : 'مجاني' }}</span></li>
            <li class="flex justify-between border-t border-cream/10 pt-2 font-display text-lg font-extrabold"><span>الإجمالي عند الاستلام</span><span class="text-gold-light">{{ egp($order->total, $order->currency) }}</span></li>
        </ul>
        <ol class="mt-5 space-y-3 border-t border-cream/10 pt-5 text-sm">
            <li class="flex items-center gap-3"><span class="grid h-7 w-7 place-items-center rounded-full bg-gold text-night"><x-icon name="check" class="h-4 w-4"/></span>استلمنا الطلب</li>
            <li class="flex items-center gap-3"><span class="h-7 w-7 rounded-full border-2 border-gold"></span>تأكيد بالتليفون</li>
            <li class="flex items-center gap-3 text-cream/60"><span class="h-7 w-7 rounded-full border-2 border-cream/30"></span>في الطريق ليك @if ($order->governorate?->delivery_time)· {{ $order->governorate->delivery_time }}@endif</li>
        </ol>
    </div>

    <div class="mt-6 flex flex-wrap justify-center gap-3">
        <a href="{{ wa_link('أهلًا سند، طلبي رقم '.$order->code) }}" target="_blank" rel="noopener" class="btn-wa h-14 px-6">تابع طلبك واتساب</a>
        <a href="{{ route('contact', ['type' => 'follow_up', 'order' => $order->code]) }}#callback" class="btn-ghost h-14 px-6">خلّي حد يكلمني</a>
        <a href="{{ route('shop') }}" class="btn-ghost h-14 px-6">كمّل تسوق</a>
    </div>
</section>
@endsection

@push('scripts')
<script>
    if (window.fbq && !sessionStorage.getItem('px_{{ $order->code }}')) {
        fbq('track', 'Purchase', { value: {{ $order->total }}, currency: @json($order->currency ?: currency_code()) }, { eventID: @json($order->code) });
        sessionStorage.setItem('px_{{ $order->code }}', 1);
    }
    (function celebrate() {
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        if (sessionStorage.getItem('xp_cele_{{ $order->code }}')) return;
        sessionStorage.setItem('xp_cele_{{ $order->code }}', '1');
        const layer = document.createElement('div');
        layer.className = 'xp-celebrate';
        layer.setAttribute('aria-hidden', 'true');
        for (let i = 0; i < 28; i++) {
            const d = document.createElement('i');
            d.style.left = Math.random() * 100 + '%';
            d.style.background = ['#B8863A', '#C9A55C', '#3A5A2E', '#F2F0EA'][i % 4];
            d.style.animationDelay = (Math.random() * 0.6) + 's';
            layer.appendChild(d);
        }
        document.body.appendChild(layer);
        setTimeout(() => layer.remove(), 2200);
    })();
</script>
@endpush
