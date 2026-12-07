@php
    /** @var \App\Models\Order $order */
    $isThermal = ($size ?? 'a4') === '80mm';
    $storePhone = setting('whatsapp') ?: setting('phone');
    $qrData = urlencode($waUrl);
    $logo = asset('seed/logo.jpg');
    $storeName = setting('store_name') ?: 'سند';
@endphp
<main class="sheet {{ $isThermal ? 'thermal' : 'a4' }}">
    <header class="hero">
        <div class="brand">
            <img src="{{ $logo }}" alt="{{ $storeName }}">
            <div>
                <h1>{{ $storeName }}</h1>
                <div class="tag">فاتورة طلب · الدفع عند الاستلام</div>
            </div>
        </div>
        <div class="hero-meta">
            <span class="pill">رقم الطلب: <strong>{{ $order->code }}</strong></span>
            <span class="pill">{{ $order->created_at?->timezone(config('app.timezone'))->translatedFormat('Y/m/d · g:i a') }}</span>
            <span class="pill">{{ $order->status->label() }}</span>
        </div>
    </header>

    <div class="body">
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
                        <td style="font-variant-numeric:tabular-nums">{{ money((int) $item->price) }}</td>
                        <td style="font-variant-numeric:tabular-nums"><strong>{{ money((int) $item->line_total) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div class="row"><span>المجموع الفرعي</span><span>{{ money((int) $order->subtotal) }}</span></div>
            @if ((int) $order->discount > 0)
                <div class="row" style="color:#b42318">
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
                <p class="thanks">شكرًا لثقتك في {{ $storeName }}.</p>
                <p class="thanks">لو فيه أي استفسار، كلمنا على واتساب.</p>
            </div>
            <img class="qr" src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data={{ $qrData }}" alt="QR واتساب">
        </div>
    </div>
</main>
