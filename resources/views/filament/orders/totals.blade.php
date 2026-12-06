@php
    $items = $items ?? [];
    $subtotal = collect($items)->sum(fn ($i) => (int) ($i['price'] ?? 0) * (int) ($i['qty'] ?? 1));
    $shipping = (int) ($shipping_fee ?? 0);
    $discountType = ($discount_type ?? 'percent') === 'fixed' ? 'fixed' : 'percent';
    $discountValue = max(0, (float) ($discount_value ?? 0));
    $discount = $discountType === 'fixed'
        ? (int) min($discountValue, $subtotal)
        : (int) round($subtotal * min($discountValue, 100) / 100);
    $discountLabel = $discountType === 'fixed'
        ? 'خصم'
        : 'خصم ' . rtrim(rtrim(number_format($discountValue, 2, '.', ''), '0'), '.') . '%';
    $total = max(0, $subtotal - $discount) + $shipping;
@endphp

<div class="fi-sanad-totals mt-3" dir="rtl">
    <div class="fi-sanad-totals-row bg-gray-50 dark:bg-white/5">
        <span class="text-sm text-gray-600 dark:text-gray-300">المجموع الفرعي</span>
        <span class="font-semibold tabular-nums">{{ money($subtotal) }}</span>
    </div>
    @if ($discount > 0)
        <div class="fi-sanad-totals-row border-t border-gray-100 dark:border-white/10 text-danger-600 dark:text-danger-400">
            <span class="text-sm">{{ $discountLabel }}</span>
            <span class="font-semibold tabular-nums">-{{ money($discount) }}</span>
        </div>
    @endif
    <div class="fi-sanad-totals-row border-t border-gray-100 dark:border-white/10">
        <span class="text-sm text-gray-600 dark:text-gray-300">الشحن</span>
        <span class="font-semibold tabular-nums">{{ $shipping > 0 ? money($shipping) : 'شحن مجاني' }}</span>
    </div>
    <div class="fi-sanad-totals-grand flex items-center justify-between">
        <span>الإجمالي</span>
        <span class="tabular-nums">{{ money($total) }}</span>
    </div>
</div>
