@php
    /** @var \App\Models\Order $order */
    $order = $getRecord();
    $tone = match ($order->status->value) {
        'new' => 'warn',
        'confirmed' => 'info',
        'shipped' => 'ship',
        'delivered' => 'ok',
        'returned' => 'bad',
        default => 'mute',
    };
@endphp
<div class="fi-sanad-order-status" dir="rtl">
    <span class="fi-sanad-order-pill is-{{ $tone }}">{{ $order->status->label() }}</span>
    <small>
        @if ($order->status->isFailure())
            {{ $order->fulfillmentHeadline() }}
        @else
            {{ $order->isShipped() ? 'اتشحن' : 'لسه ما اتشحنش' }}
            ·
            {{ $order->isCollected() ? 'تم التحصيل' : ($order->isShipped() ? 'لم يتم التحصيل' : 'التحصيل بعد الشحن') }}
        @endif
    </small>
</div>
