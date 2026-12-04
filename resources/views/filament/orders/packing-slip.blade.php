@php
    $isThermal = ($size ?? 'a4') === '80mm';
    $multi = $orders->count() > 1;
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $multi ? 'بوالص تعبئة ('.$orders->count().')' : 'بوليصة تعبئة '.$orders->first()->code }}</title>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --ink:#1a1a1a; --muted:#5c5c5c; --line:#e5e5e5; --brand:#2F4A10; }
        * { box-sizing: border-box; }
        body { margin:0; font-family:'IBM Plex Sans Arabic', Tahoma, sans-serif; color:var(--ink); background:#f3f4f6; }
        .toolbar { position:sticky; top:0; z-index:10; display:flex; flex-wrap:wrap; gap:.5rem; align-items:center; justify-content:space-between; padding:.75rem 1rem; background:#111; color:#fff; }
        .toolbar a, .toolbar button { appearance:none; border:0; border-radius:.6rem; padding:.55rem .9rem; font:inherit; font-weight:700; cursor:pointer; text-decoration:none; color:#111; background:#fff; }
        .toolbar .ghost { background:transparent; color:#fff; border:1px solid rgba(255,255,255,.35); }
        .sheet { width: {{ $isThermal ? '80mm' : '210mm' }}; max-width:100%; margin:1.25rem auto; background:#fff; padding: {{ $isThermal ? '6mm 4mm' : '14mm 16mm' }}; box-shadow:0 8px 30px rgba(0,0,0,.08); }
        .page-break { page-break-after: always; }
        h1 { margin:0; font-size: {{ $isThermal ? '1.1rem' : '1.5rem' }}; color:var(--brand); }
        .meta { color:var(--muted); font-size:.9rem; margin:.35rem 0 1rem; }
        .box { border:1px solid var(--line); border-radius:.75rem; padding:.85rem 1rem; margin-bottom:1rem; }
        .box h3 { margin:0 0 .35rem; font-size:.8rem; color:var(--muted); }
        table { width:100%; border-collapse:collapse; font-size: {{ $isThermal ? '.8rem' : '.95rem' }}; }
        th, td { padding:.55rem .3rem; border-bottom:1px solid var(--line); text-align:right; }
        th { color:var(--muted); font-size:.75rem; }
        .check { width:1.25rem; height:1.25rem; border:2px solid var(--brand); border-radius:.25rem; display:inline-block; }
        .note { margin-top:1rem; padding:.75rem; border:1px dashed var(--line); border-radius:.75rem; color:var(--muted); font-size:.9rem; }
        @media print {
            body { background:#fff; }
            .toolbar { display:none !important; }
            .sheet { margin:0; box-shadow:none; width: {{ $isThermal ? '80mm' : '100%' }}; }
            @page { size: {{ $isThermal ? '80mm auto' : 'A4' }}; margin: {{ $isThermal ? '2mm' : '12mm' }}; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            بوليصة تعبئة
            ·
            <a class="ghost" href="{{ request()->fullUrlWithQuery(['size' => null]) }}">A4</a>
            <a class="ghost" href="{{ request()->fullUrlWithQuery(['size' => '80mm']) }}">80مم</a>
        </div>
        <button type="button" onclick="window.print()">طباعة</button>
    </div>

    @foreach ($orders as $order)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            <h1>بوليصة تعبئة · {{ $order->code }}</h1>
            <div class="meta">{{ $order->created_at?->format('Y-m-d H:i') }} · {{ $order->status->getLabel() }} · {{ $order->sourceLabel() }}</div>

            <div class="box">
                <h3>العميل</h3>
                <strong>{{ $order->customer_name }}</strong><br>
                <span dir="ltr">{{ $order->phone }}</span><br>
                {{ implode('، ', array_filter([$order->governorate?->name, $order->area, $order->address])) }}
            </div>

            <table>
                <thead>
                    <tr>
                        <th style="width:2rem"></th>
                        <th>الصنف</th>
                        <th>الكمية</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td><span class="check"></span></td>
                            <td>{{ $item->product_name }} — {{ $item->variant_name }}</td>
                            <td><strong>× {{ $item->qty }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if (filled($order->notes) || filled($order->admin_notes))
                <div class="note">
                    @if (filled($order->notes)) <div>ملاحظة العميل: {{ $order->notes }}</div> @endif
                    @if (filled($order->admin_notes)) <div>ملاحظة داخلية: {{ $order->admin_notes }}</div> @endif
                </div>
            @endif

            <div class="meta" style="margin-top:1.25rem">الدفع عند الاستلام · الإجمالي {{ number_format($order->total) }} ج (للفاتورة)</div>
        </div>
    @endforeach
</body>
</html>
