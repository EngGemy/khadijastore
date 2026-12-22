@php
    /** @var \App\Models\Order $order */
    $isThermal = ($size ?? 'a4') === '80mm';
    $storePhone = setting('whatsapp') ?: setting('phone');
    $qrData = urlencode($waUrl);
    $logo = asset('seed/logo.jpg');
    $storeName = setting('store_name') ?: 'سند';
    $itemCount = $order->items->count();
    $qtyCount = (int) $order->items->sum('qty');
    $currency = $order->currency ?: 'EGP';
    $unit = \App\Support\Currency::name($currency);
    $cash = fn (int $amount) => number_format($amount).' '.$unit;
    $gaps = collect([
        blank($order->phone) ? 'الموبايل ناقص' : null,
        blank($order->address) && blank($order->area) ? 'العنوان ناقص' : null,
        blank($order->customer_name) ? 'اسم العميل ناقص' : null,
    ])->filter()->values();
    $pageNo = $pageNo ?? 1;
    $pageTotal = $pageTotal ?? 1;
    $order->loadMissing('governorate');
@endphp
<main class="sheet {{ $isThermal ? 'thermal' : 'a4' }}">
    <header class="doc-head">
        <div class="brand">
            <img src="{{ $logo }}" alt="{{ $storeName }}">
            <div>
                <h1>{{ $storeName }}</h1>
                <div class="tag">فاتورة طلب · نسخة العميل</div>
            </div>
        </div>
        <div class="doc-id">
            <span>رقم الطلب</span>
            <strong dir="ltr">{{ $order->code }}</strong>
            <small>{{ $order->created_at?->timezone(config('app.timezone'))->translatedFormat('j F Y · g:i a') }}</small>
        </div>
    </header>

    <p class="status-line">{{ $order->fulfillmentHeadline() }}</p>
    <p class="print-meta">
        {{ $itemCount }} صنف · {{ $qtyCount }} قطعة
        · اتطبعت {{ now()->timezone(config('app.timezone'))->translatedFormat('Y/m/d · g:i a') }}
        @if($pageTotal > 1) · صفحة {{ $pageNo }} من {{ $pageTotal }}@endif
    </p>
    @if ($gaps->isNotEmpty())
        <div class="gaps">راجع قبل التسليم: {{ $gaps->implode(' · ') }}</div>
    @endif

    <div class="meta-strip">
        <div>
            <span>حالة الطلب</span>
            <strong>{{ $order->status->label() }}</strong>
        </div>
        <div>
            <span>طريقة الدفع</span>
            <strong>الدفع عند الاستلام</strong>
        </div>
        <div>
            <span>المبلغ المطلوب</span>
            <strong>{{ $cash((int) $order->total) }}</strong>
        </div>
    </div>

    <div class="grid-2">
        <div class="box">
            <h3>البائع</h3>
            <div><strong>{{ $storeName }}</strong></div>
            <div>واتساب / موبايل المتجر</div>
            <div dir="ltr" style="text-align:right;font-variant-numeric:tabular-nums">{{ $storePhone }}</div>
        </div>
        <div class="box">
            <h3>التوصيل إلى</h3>
            <div><strong>{{ $order->customer_name }}</strong></div>
            <div dir="ltr" style="text-align:right;font-variant-numeric:tabular-nums">{{ $order->phone }}</div>
            <div>{{ $order->deliveryLine() ?: 'العنوان غير مكتمل' }}</div>
            @if ($order->notes)
                <div style="margin-top:.4rem;color:#92400e">ملاحظة العميل: {{ $order->notes }}</div>
            @endif
        </div>
    </div>

    <table>
        <thead>
            <tr>
                @unless($isThermal)<th style="width:48px"></th>@endunless
                <th>المنتج</th>
                <th class="num" style="width:3.4rem">الكمية</th>
                <th class="num" style="width:6.2rem">سعر الوحدة</th>
                <th class="num" style="width:6.4rem">الإجمالي</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                @php
                    $img = $item->variant?->image_url ?: $item->variant?->product?->cover;
                    $note = $item->variant?->note;
                @endphp
                <tr>
                    @unless($isThermal)
                        <td>
                            @if ($img)
                                <img class="thumb" src="{{ $img }}" alt="">
                            @endif
                        </td>
                    @endunless
                    <td>
                        <div class="item-name">{{ $item->product_name }}</div>
                        <div class="item-meta">{{ $item->variant_name }}</div>
                        @if ($note && ! $isThermal)
                            <div class="item-meta">{{ $note }}</div>
                        @endif
                    </td>
                    <td class="num">{{ $item->qty }}</td>
                    <td class="num">{{ $cash((int) $item->price) }}</td>
                    <td class="num"><strong>{{ $cash((int) $item->line_total) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div class="row"><span>تكلفة المنتجات</span><span>{{ $cash((int) $order->subtotal) }}</span></div>
        @if ((int) $order->discount > 0)
            <div class="row">
                <span>{{ $order->discountLabel() }}</span>
                <span>-{{ $cash((int) $order->discount) }}</span>
            </div>
        @endif
        <div class="row">
            <span>تكلفة الشحن</span>
            <span>{{ (int) $order->shipping_fee > 0 ? $cash((int) $order->shipping_fee) : 'شحن مجاني' }}</span>
        </div>
        <div class="row grand"><span>المبلغ المطلوب عند الاستلام</span><span>{{ $cash((int) $order->total) }}</span></div>
    </div>
    <p class="words">{{ \App\Support\ArabicMoney::forCurrency((int) $order->total, $currency) }}</p>
    @if ((int) $order->discount > 0)
        <p class="words">وفّرت {{ $cash((int) $order->discount) }} على الطلب ده.</p>
    @endif

    <div class="pay">الدفع عند الاستلام: {{ $cash((int) $order->total) }}</div>
    <p class="terms">الاستلام بعد المعاينة الظاهرية. لو فيه ملاحظة على الطلب كلمنا واتساب قبل ما المندوب يمشي.</p>

    <div class="signs">
        <div>توقيع المستلم</div>
        <div>توقيع المندوب / المتجر</div>
    </div>

    <div class="foot">
        <div>
            <p class="thanks">شكرًا لثقتك في {{ $storeName }}.</p>
            <p class="thanks">لأي استفسار، كلمنا على واتساب.</p>
        </div>
        <img class="qr" src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data={{ $qrData }}" alt="QR واتساب">
    </div>
</main>
