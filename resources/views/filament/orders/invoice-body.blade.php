@php
    /** @var \App\Models\Order $order */
    $isThermal = ($size ?? 'a4') === '80mm';
    $storePhone = setting('whatsapp') ?: setting('phone');
    $qrData = urlencode($waUrl);
    $logo = asset('seed/logo.jpg');
@endphp
<main class="sheet {{ $isThermal ? 'thermal' : 'a4' }}">
    <header class="brand">
        <img src="{{ $logo }}" alt="سند">
        <div>
            <h1>سند</h1>
            <div class="meta">فاتورة طلب · الدفع عند الاستلام</div>
        </div>
    </header>

    <div class="meta">
        رقم الطلب: <strong>{{ $order->code }}</strong>
        ·
        التاريخ: <strong>{{ $order->created_at?->timezone(config('app.timezone'))->translatedFormat('Y/m/d · g:i a') }}</strong>
        ·
        الحالة: <strong>{{ $order->status->label() }}</strong>
    </div>

    <div class="grid-2">
        <div class="box">
            <h3>العميل</h3>
            <div><strong>{{ $order->customer_name }}</strong></div>
            <div dir="ltr" style="text-align:right">{{ $order->phone }}</div>
            <div>{{ collect([$order->governorate?->name, $order->area, $order->address])->filter()->implode(' · ') }}</div>
            @if ($order->notes)
                <div style="margin-top:.4rem;color:#92400e">ملاحظة: {{ $order->notes }}</div>
            @endif
        </div>
        <div class="box">
            <h3>التواصل</h3>
            <div>واتساب / موبايل المتجر</div>
            <div dir="ltr" style="text-align:right;font-weight:700">{{ $storePhone }}</div>
            <div class="meta" style="margin-top:.35rem">المصدر: {{ $order->sourceLabel() }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                @unless($isThermal)<th style="width:48px"></th>@endunless
                <th>المنتج</th>
                <th style="width:3rem">الكمية</th>
                <th style="width:4.5rem">السعر</th>
                <th style="width:5rem">الإجمالي</th>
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
                    <td>{{ $item->qty }}</td>
                    <td>{{ money((int) $item->price) }}</td>
                    <td><strong>{{ money((int) $item->line_total) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div class="row"><span>المجموع الفرعي</span><span>{{ money((int) $order->subtotal) }}</span></div>
        @if ((int) $order->discount > 0)
            <div class="row">
                <span>{{ $order->discountLabel() }}</span>
                <span>-{{ money((int) $order->discount) }}</span>
            </div>
        @endif
        <div class="row">
            <span>الشحن</span>
            <span>{{ (int) $order->shipping_fee > 0 ? money((int) $order->shipping_fee) : 'شحن مجاني' }}</span>
        </div>
        <div class="row grand"><span>الإجمالي</span><span>{{ money((int) $order->total) }}</span></div>
    </div>

    <p class="cod">الدفع عند الاستلام</p>

    <div class="foot">
        <div>
            <p class="thanks">شكرًا لثقتك في سند 🌿</p>
            <p class="thanks">لو فيه أي استفسار، كلمنا على واتساب.</p>
        </div>
        <img class="qr" src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data={{ $qrData }}" alt="QR واتساب">
    </div>
</main>
