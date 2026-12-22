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
        ? 'الخصم'
        : 'الخصم ' . rtrim(rtrim(number_format($discountValue, 2, '.', ''), '0'), '.') . '%';
    $afterDiscount = max(0, $subtotal - $discount);
    $total = $afterDiscount + $shipping;
    $qtyCount = collect($items)->sum(fn ($i) => max(0, (int) ($i['qty'] ?? 0)));
    $itemCount = collect($items)->filter(fn ($i) => filled($i['product_name'] ?? null) || filled($i['variant_id'] ?? null) || ((int) ($i['price'] ?? 0) > 0))->count();
@endphp

<div class="fi-sanad-totals" dir="rtl">
    <div class="fi-sanad-totals-head">
        <span>حساب الطلب</span>
        <span class="fi-sanad-totals-count">{{ $itemCount }} صنف · {{ $qtyCount }} قطعة</span>
    </div>

    <div class="fi-sanad-totals-row">
        <span>تكلفة المنتجات</span>
        <span class="tabular-nums">{{ money($subtotal) }}</span>
    </div>

    @if ($discount > 0)
        <div class="fi-sanad-totals-row is-discount">
            <span>{{ $discountLabel }}</span>
            <span class="tabular-nums">−{{ money($discount) }}</span>
        </div>
        <div class="fi-sanad-totals-row">
            <span>بعد الخصم</span>
            <span class="tabular-nums">{{ money($afterDiscount) }}</span>
        </div>
    @endif

    <div class="fi-sanad-totals-row">
        <span>تكلفة الشحن</span>
        <span class="tabular-nums {{ $shipping > 0 ? '' : 'is-free' }}">
            {{ $shipping > 0 ? money($shipping) : 'شحن مجاني' }}
        </span>
    </div>

    <div class="fi-sanad-totals-grand">
        <div>
            <span>المبلغ المطلوب عند الاستلام</span>
            <small>الدفع عند الاستلام</small>
        </div>
        <strong class="tabular-nums">{{ money($total) }}</strong>
    </div>
    <p class="fi-sanad-totals-words">{{ \App\Support\ArabicMoney::pounds($total) }}</p>
</div>
