@php
    /** @var \App\Models\Order $order */
    $order = $getRecord();
    $img = $order->firstItemImage();
    $summary = $order->itemsSummary();
    $qty = (int) $order->items->sum('qty');
@endphp
<div class="fi-sanad-order-items-cell" dir="rtl">
    @if ($img)
        <img src="{{ $img }}" alt="" width="48" height="48" loading="lazy">
    @else
        <span class="fi-sanad-order-items-fallback" aria-hidden="true"></span>
    @endif
    <div>
        <strong>{{ $summary }}</strong>
        <span>{{ $order->items->count() }} صنف · {{ $qty }} قطعة</span>
    </div>
</div>
