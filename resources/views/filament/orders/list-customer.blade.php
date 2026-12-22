@php
    /** @var \App\Models\Order $order */
    $order = $getRecord();
    $local = phone_display_local($order->phone, $order->country_code ?: 'EG') ?: $order->phone;
@endphp
<div class="fi-sanad-order-customer" dir="rtl">
    <strong>{{ $order->customer_name }}</strong>
    <span>{{ $order->governorate?->name ?: 'بدون محافظة' }}</span>
    <span dir="ltr">{{ $local }}</span>
</div>
