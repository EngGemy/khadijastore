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
        :root { --ink:#1c1917; --muted:#78716c; --line:#e7e5e4; --soft:#faf7f0; --brand:#2F4A10; --gold:#E8A33D; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'IBM Plex Sans Arabic', Tahoma, sans-serif;
            color: var(--ink);
            background: linear-gradient(180deg, #f5f5f4, #eceae6);
            line-height: 1.5;
        }
        .toolbar {
            position: sticky; top: 0; z-index: 10;
            display: flex; flex-wrap: wrap; gap: .75rem;
            align-items: center; justify-content: space-between;
            padding: .85rem 1.1rem;
            background: linear-gradient(135deg, #171717, #2F4A10);
            color: #fff;
        }
        .toolbar a, .toolbar button {
            appearance: none; border: 0; border-radius: .75rem;
            padding: .55rem .95rem; font: inherit; font-weight: 700;
            cursor: pointer; text-decoration: none; color: #111; background: #fff;
        }
        .toolbar .ghost {
            background: transparent; color: #fff;
            border: 1px solid rgba(255,255,255,.32);
        }
        .toolbar .ghost.is-active {
            background: rgba(255,255,255,.14);
            border-color: rgba(255,255,255,.55);
        }
        .sheet {
            width: {{ $isThermal ? '80mm' : '210mm' }};
            max-width: 100%;
            margin: 1.35rem auto;
            background: #fff;
            padding: {{ $isThermal ? '6mm 4mm' : '1.25rem 1.5rem' }};
            box-shadow: 0 18px 48px rgba(47,74,16,.12);
            border-radius: 1.15rem;
        }
        .page-break { page-break-after: always; }
        .head {
            display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem;
            padding-bottom: .85rem; margin-bottom: 1rem;
            border-bottom: 2px solid var(--brand);
        }
        h1 {
            margin: 0;
            font-size: {{ $isThermal ? '1.1rem' : '1.45rem' }};
            color: var(--brand);
            letter-spacing: -.02em;
        }
        .badge {
            display: inline-flex; align-items: center;
            padding: .3rem .7rem; border-radius: 999px;
            background: rgba(47,74,16,.08); color: var(--brand);
            font-size: .8rem; font-weight: 700;
        }
        .meta { color: var(--muted); font-size: .9rem; margin: .4rem 0 0; }
        .box {
            border: 1px solid var(--line);
            border-radius: 1rem;
            padding: .9rem 1rem;
            margin-bottom: 1rem;
            background: linear-gradient(180deg, #fff, var(--soft));
        }
        .box h3 { margin: 0 0 .35rem; font-size: .78rem; color: var(--muted); }
        table { width: 100%; border-collapse: collapse; font-size: {{ $isThermal ? '.8rem' : '.95rem' }}; }
        thead th {
            background: rgba(47,74,16,.05);
            color: var(--muted);
            font-size: .75rem;
            font-weight: 700;
        }
        th, td { padding: .6rem .35rem; border-bottom: 1px solid var(--line); text-align: right; }
        .check {
            width: 1.2rem; height: 1.2rem;
            border: 2px solid var(--brand);
            border-radius: .3rem;
            display: inline-block;
        }
        .note {
            margin-top: 1rem; padding: .85rem 1rem;
            border: 1px dashed rgba(232,163,61,.55);
            border-radius: 1rem;
            background: rgba(232,163,61,.08);
            color: #78716c;
            font-size: .9rem;
        }
        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .sheet { margin: 0; box-shadow: none; border-radius: 0; width: {{ $isThermal ? '80mm' : '100%' }}; }
            @page { size: {{ $isThermal ? '80mm auto' : 'A4' }}; margin: {{ $isThermal ? '2mm' : '12mm' }}; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            بوليصة تعبئة
            ·
            <a class="ghost {{ ! $isThermal ? 'is-active' : '' }}" href="{{ request()->fullUrlWithQuery(['size' => null]) }}">A4</a>
            <a class="ghost {{ $isThermal ? 'is-active' : '' }}" href="{{ request()->fullUrlWithQuery(['size' => '80mm']) }}">80مم</a>
        </div>
        <button type="button" onclick="window.print()">طباعة</button>
    </div>

    @foreach ($orders as $order)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            <div class="head">
                <div>
                    <h1>بوليصة تعبئة · {{ $order->code }}</h1>
                    <div class="meta">{{ $order->created_at?->timezone(config('app.timezone'))->translatedFormat('Y/m/d · g:i a') }} · {{ $order->sourceLabel() }}</div>
                </div>
                <span class="badge">{{ $order->status->label() }}</span>
            </div>

            <div class="box">
                <h3>العميل</h3>
                <strong>{{ $order->customer_name }}</strong><br>
                <span dir="ltr" style="font-variant-numeric:tabular-nums">{{ $order->phone }}</span><br>
                {{ implode('، ', array_filter([$order->governorate?->name, $order->area, $order->address])) }}
            </div>

            <table>
                <thead>
                    <tr>
                        <th style="width:2rem"></th>
                        <th>الصنف</th>
                        <th style="width:4rem">الكمية</th>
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
                    @if (filled($order->notes))
                        <div><strong>ملاحظة العميل:</strong> {{ $order->notes }}</div>
                    @endif
                    @if (filled($order->admin_notes))
                        <div style="margin-top:.35rem"><strong>ملاحظة داخلية:</strong> {{ $order->admin_notes }}</div>
                    @endif
                </div>
            @endif
        </div>
    @endforeach
</body>
</html>
