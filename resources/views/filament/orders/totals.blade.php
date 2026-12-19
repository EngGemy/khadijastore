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
    $afterDiscount = max(0, $subtotal - $discount);
    $total = $afterDiscount + $shipping;
    $itemCount = collect($items)->filter(fn ($i) => filled($i['product_name'] ?? null) || filled($i['variant_id'] ?? null) || ((int) ($i['price'] ?? 0) > 0))->count();
@endphp

<div class="fi-sanad-totals" dir="rtl">
    <div class="fi-sanad-totals-head">
        <span>ملخص الفاتورة</span>
        <span class="fi-sanad-totals-count">{{ $itemCount }} صنف</span>
    </div>

    <div class="fi-sanad-totals-row">
        <span>المجموع الفرعي</span>
        <span class="tabular-nums">{{ money($subtotal) }}</span>
    </div>

    @if ($discount > 0)
        <div class="fi-sanad-totals-row is-discount">
            <span>{{ $discountLabel }}</span>
            <span class="tabular-nums">−{{ money($discount) }}</span>
        </div>
    @endif

    <div class="fi-sanad-totals-row">
        <span>الشحن</span>
        <span class="tabular-nums {{ $shipping > 0 ? '' : 'is-free' }}">
            {{ $shipping > 0 ? money($shipping) : 'مجاني' }}
        </span>
    </div>

    <div class="fi-sanad-totals-grand">
        <span>الإجمالي</span>
        <strong class="tabular-nums">{{ money($total) }}</strong>
    </div>
    <div class="fi-sanad-totals-row">
        <span>بالحروف</span>
        <span>{{ \App\Support\ArabicMoney::pounds($total) }}</span>
    </div>
</div>
