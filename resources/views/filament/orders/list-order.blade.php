@php
    /** @var \App\Models\Order $order */
    $order = $getRecord();
    $placed = $order->created_at?->timezone(config('app.timezone'));
@endphp
<div class="fi-sanad-order-id" dir="rtl">
    <strong dir="ltr">{{ $order->code }}</strong>
    <span>{{ $placed?->translatedFormat('j M Y') }} · {{ $placed?->translatedFormat('g:i a') }}</span>
</div>
