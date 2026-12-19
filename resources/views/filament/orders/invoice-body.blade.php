@php
    /** @var \App\Models\Order $order */
    $isThermal = ($size ?? 'a4') === '80mm';
    $storePhone = setting('whatsapp') ?: setting('phone');
    $qrData = urlencode($waUrl);
    $logo = asset('seed/logo.jpg');
    $storeName = setting('store_name') ?: 'سند';
    $itemCount = $order->items->count();
    $qtyCount = (int) $order->items->sum('qty');
    $gaps = collect([
        blank($order->phone) ? 'الموبايل ناقص' : null,
        blank($order->address) && blank($order->area) ? 'العنوان ناقص' : null,
        blank($order->customer_name) ? 'اسم العميل ناقص' : null,
    ])->filter()->values();
    $pageNo = $pageNo ?? 1;
    $pageTotal = $pageTotal ?? 1;
@endphp
<main class="sheet {{ $isThermal ? 'thermal' : 'a4' }}">
    @unless($isThermal)<div class="watermark" aria-hidden="true">{{ $storeName }}</div>@endunless
    <header class="hero">
        <div class="brand">
            <img src="{{ $logo }}" alt="{{ $storeName }}">
            <div>
                <h1>{{ $storeName }}</h1>
                <div class="tag">فاتورة طلب · الدفع عند الاستلام</div>
                <div class="copy-tag">نسخة العميل</div>
            </div>
        </div>
        <div class="hero-meta">
            <span class="pill">رقم الطلب: <strong class="code-strong">{{ $order->code }}</strong></span>
            <span class="pill">{{ $order->created_at?->timezone(config('app.timezone'))->translatedFormat('Y/m/d · g:i a') }}</span>
            <span class="pill">{{ $order->status->label() }}</span>
            <span class="pill">{{ $itemCount }} صنف · {{ $qtyCount }} قطعة</span>
        </div>
    </header>

    <div class="body">
        <p class="print-meta">اتطبعت {{ now()->timezone(config('app.timezone'))->translatedFormat('Y/m/d · g:i a') }}@if($pageTotal > 1) · صفحة {{ $pageNo }} من {{ $pageTotal }}@endif</p>
        @if ($gaps->isNotEmpty())
            <div class="gaps">تنبيه داخلي قبل التسليم: {{ $gaps->implode(' · ') }}</div>
        @endif

        <div class="grid-2">
            <div class="box">
                <h3>العميل</h3>
                <div><strong>{{ $order->customer_name }}</strong></div>
                <div dir="ltr" style="text-align:right;font-variant-numeric:tabular-nums">{{ $order->phone }}</div>
                <div>{{ collect([$order->governorate?->name, $order->area, $order->address])->filter()->implode(' · ') }}</div>
                @if ($order->notes)
                    <div style="margin-top:.45rem;color:#92400e;font-size:.9em">ملاحظة: {{ $order->notes }}</div>
                @endif
            </div>
            <div class="box">
                <h3>التواصل</h3>
                <div>واتساب / موبايل المتجر</div>
                <div dir="ltr" style="text-align:right;font-weight:700;font-variant-numeric:tabular-nums">{{ $storePhone }}</div>
                <div class="meta" style="margin-top:.4rem">المصدر: {{ $order->sourceLabel() }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    @unless($isThermal)<th style="width:52px"></th>@endunless
                    <th>المنتج</th>
                    <th style="width:3.2rem">الكمية</th>
                    <th style="width:4.8rem">السعر</th>
                    <th style="width:5.2rem">الإجمالي</th>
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
                            <strong>{{ $item->product_name }}</strong>
                            <div class="meta">{{ $item->variant_name }}</div>
                            @if ($note && ! $isThermal)
                                <div class="meta">{{ $note }}</div>
                            @endif
                        </td>
                        <td style="font-variant-numeric:tabular-nums">{{ $item->qty }}</td>
                        <td style="font-variant-numeric:tabular-nums">{{ money((int) $item->price, $order->currency) }}</td>
                        <td style="font-variant-numeric:tabular-nums"><strong>{{ money((int) $item->line_total, $order->currency) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div class="row"><span>المجموع الفرعي</span><span>{{ money((int) $order->subtotal, $order->currency) }}</span></div>
            @if ((int) $order->discount > 0)
                <div class="row" style="color:#b42318">
                    <span>{{ $order->discountLabel() }}</span>
                    <span>-{{ money((int) $order->discount, $order->currency) }}</span>
                </div>
            @endif
            <div class="row">
                <span>الشحن</span>
                <span>{{ (int) $order->shipping_fee > 0 ? money((int) $order->shipping_fee, $order->currency) : 'شحن مجاني' }}</span>
            </div>
            <div class="row grand"><span>الإجمالي</span><span>{{ money((int) $order->total, $order->currency) }}</span></div>
        </div>
        <p class="words">{{ \App\Support\ArabicMoney::forCurrency((int) $order->total, $order->currency) }}</p>
        @if ((int) $order->discount > 0)
            <p class="words" style="color:#2F4A10;font-weight:700">وفّرت {{ money((int) $order->discount, $order->currency) }} على الطلب ده.</p>
        @endif

        <p class="cod">الدفع عند الاستلام</p>
        <p class="terms">الاستلام بعد المعاينة الظاهرية. لو فيه ملاحظة على الطلب كلمنا واتساب قبل ما المندوب يمشي.</p>

        <div class="signs">
            <div>توقيع المستلم</div>
            <div>توقيع المندوب / المتجر</div>
        </div>

        <div class="foot">
            <div>
                <p class="thanks">شكرًا لثقتك في {{ $storeName }}.</p>
                <p class="thanks">لو فيه أي استفسار، كلمنا على واتساب.</p>
            </div>
            <img class="qr" src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data={{ $qrData }}" alt="QR واتساب">
        </div>
    </div>
</main>
