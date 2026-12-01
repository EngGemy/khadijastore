@php
    /** @var \App\Models\Order $order */
    $order = $getRecord();
    $img = $order->firstItemImage();
    $summary = $order->itemsSummary();
@endphp
<div class="flex min-w-0 items-center gap-2.5" dir="rtl">
    @if ($img)
        <img src="{{ $img }}" alt="{{ $summary }}" width="40" height="40" class="h-10 w-10 shrink-0 rounded-lg object-cover" loading="lazy">
    @endif
    <span class="truncate text-sm">{{ $summary }}</span>
</div>
