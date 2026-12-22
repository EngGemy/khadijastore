@php
    $isThermal = ($size ?? 'a4') === '80mm';
    $orders = isset($orders) ? $orders : collect([$order]);
    $multi = $orders->count() > 1;
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $multi ? 'فواتير ('.$orders->count().')' : 'فاتورة '.$order->code }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --ink: #1c1917;
            --muted: #57534e;
            --line: #d6d3d1;
            --soft: #f6f7f4;
            --brand: #2F4A10;
            --paper: #fff;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'IBM Plex Sans Arabic', Tahoma, sans-serif;
            color: var(--ink);
            background: #f3f4f1;
            line-height: 1.55;
        }
        .toolbar {
            position: sticky; top: 0; z-index: 10;
            display: flex; flex-wrap: wrap; gap: .75rem;
            align-items: center; justify-content: space-between;
            padding: .8rem 1.1rem;
            background: #fff;
            color: var(--ink);
            border-bottom: 1px solid var(--line);
        }
        .toolbar .meta-line { font-size: .92rem; color: var(--muted); }
        .toolbar .meta-line strong { color: var(--ink); }
        .toolbar a, .toolbar button {
            appearance: none; border: 1px solid var(--line); border-radius: .55rem;
            padding: .5rem .9rem; font: inherit; font-weight: 700;
            cursor: pointer; text-decoration: none; color: var(--ink); background: #fff;
        }
        .toolbar .print {
            background: var(--brand); color: #fff; border-color: var(--brand);
        }
        .toolbar .ghost.is-active {
            background: var(--soft);
            border-color: #b7c2a8;
        }
        .actions { display: flex; flex-wrap: wrap; gap: .5rem; }
        .sheet {
            width: {{ $isThermal ? '80mm' : '210mm' }};
            max-width: 100%;
            margin: 1.15rem auto 1.6rem;
            background: var(--paper);
            padding: {{ $isThermal ? '5mm 4mm 6mm' : '12mm 12mm 11mm' }};
            border: 1px solid var(--line);
            position: relative;
        }
        .page-break { page-break-after: always; }
        .doc-head {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            align-items: flex-start;
            padding-bottom: .9rem;
            border-bottom: 2px solid var(--ink);
        }
        .brand { display: flex; align-items: center; gap: .75rem; }
        .brand img {
            width: {{ $isThermal ? '36px' : '48px' }};
            height: {{ $isThermal ? '36px' : '48px' }};
            object-fit: cover;
            border: 1px solid var(--line);
        }
        .brand h1 {
            margin: 0;
            font-size: {{ $isThermal ? '1.15rem' : '1.45rem' }};
            font-weight: 800;
        }
        .brand .tag { margin-top: .1rem; color: var(--muted); font-size: .82rem; }
        .doc-id { text-align: left; }
        .doc-id span { display: block; color: var(--muted); font-size: .75rem; font-weight: 700; }
        .doc-id strong {
            display: block;
            margin-top: .15rem;
            font-size: {{ $isThermal ? '1rem' : '1.2rem' }};
            letter-spacing: .03em;
            font-variant-numeric: tabular-nums;
        }
        .doc-id small { display: block; margin-top: .2rem; color: var(--muted); }
        .status-line {
            margin: .9rem 0 0;
            font-size: {{ $isThermal ? '.95rem' : '1.15rem' }};
            font-weight: 800;
        }
        .meta-strip {
            display: grid;
            grid-template-columns: {{ $isThermal ? '1fr' : 'repeat(3, minmax(0, 1fr))' }};
            gap: .55rem .9rem;
            margin: .85rem 0 1rem;
            padding: .75rem 0;
            border-bottom: 1px solid var(--line);
            font-size: {{ $isThermal ? '.78rem' : '.88rem' }};
        }
        .meta-strip span { display: block; color: var(--muted); font-size: .74rem; font-weight: 700; }
        .meta-strip strong { display: block; margin-top: .12rem; }
        .grid-2 {
            display: grid;
            grid-template-columns: {{ $isThermal ? '1fr' : '1fr 1fr' }};
            gap: 1rem;
            margin: 0 0 1.05rem;
        }
        .box h3 {
            margin: 0 0 .35rem;
            font-size: .74rem;
            color: var(--muted);
            font-weight: 800;
        }
        .box strong { font-weight: 800; }
        .box div { font-size: {{ $isThermal ? '.8rem' : '.92rem' }}; }
        table { width: 100%; border-collapse: collapse; font-size: {{ $isThermal ? '.76rem' : '.9rem' }}; }
        thead th {
            color: var(--muted);
            font-weight: 800;
            font-size: .74rem;
            border-bottom: 1px solid var(--ink);
            background: transparent;
        }
        th, td {
            padding: {{ $isThermal ? '.4rem .15rem' : '.62rem .35rem' }};
            border-bottom: 1px solid var(--line);
            text-align: right;
            vertical-align: top;
        }
        .num { text-align: left; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .thumb {
            width: 40px; height: 40px;
            object-fit: cover; background: var(--soft);
            border: 1px solid var(--line);
        }
        .item-name { font-weight: 800; }
        .item-meta { color: var(--muted); font-size: .8em; margin-top: .1rem; }
        .totals {
            margin-top: 1rem;
            width: 100%;
            max-width: {{ $isThermal ? '100%' : '320px' }};
            margin-inline-start: auto;
        }
        .totals .row {
            display: flex; justify-content: space-between; align-items: baseline;
            gap: .75rem; padding: .38rem 0;
            font-variant-numeric: tabular-nums;
            border-bottom: 1px solid #eceae6;
        }
        .totals .grand {
            margin-top: .35rem;
            padding: .7rem 0 0;
            border-top: 2px solid var(--ink);
            border-bottom: 0;
            font-size: {{ $isThermal ? '1.02rem' : '1.2rem' }};
            font-weight: 800;
        }
        .pay {
            margin: .85rem 0 0;
            padding: .7rem .8rem;
            background: var(--soft);
            border: 1px solid var(--line);
            font-weight: 800;
        }
        .words, .terms, .thanks, .print-meta, .gaps {
            font-size: {{ $isThermal ? '.74rem' : '.84rem' }};
        }
        .words { margin: .55rem 0 0; color: var(--muted); }
        .print-meta { margin: .55rem 0 0; color: var(--muted); }
        .gaps {
            margin: .8rem 0 0; padding: .65rem .75rem;
            background: #fff7ed; color: #9a3412; border: 1px solid #fed7aa;
        }
        .terms { margin: .8rem 0 0; color: var(--muted); }
        .signs {
            display: grid; grid-template-columns: {{ $isThermal ? '1fr' : '1fr 1fr' }};
            gap: 1.2rem; margin-top: 1.2rem;
        }
        .signs div {
            border-top: 1px solid var(--line); padding-top: .5rem; color: var(--muted);
            min-height: 3.2rem;
        }
        .foot {
            margin-top: 1rem;
            display: flex; flex-wrap: wrap; gap: 1rem;
            align-items: center; justify-content: space-between;
            border-top: 1px solid var(--line);
            padding-top: .85rem;
        }
        .qr { width: {{ $isThermal ? '68px' : '84px' }}; height: auto; }
        .thanks { margin: 0; color: var(--muted); }
        .page-no { text-align: center; color: var(--muted); font-size: .8rem; margin: .4rem 0 1rem; }
        .watermark { display: none; }
        @media print {
            body { background: #fff; }
            .toolbar, .sanad-shipping-slip { display: none !important; }
            .sheet {
                margin: 0; border: 0;
                width: {{ $isThermal ? '80mm' : '100%' }};
                padding: {{ $isThermal ? '2mm' : '0' }};
            }
            .gaps { display: none !important; }
            @page { size: {{ $isThermal ? '80mm auto' : 'A4' }}; margin: {{ $isThermal ? '2mm' : '12mm' }}; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div class="meta-line">
            @if ($multi)
                طباعة {{ $orders->count() }} فاتورة
            @else
                فاتورة <strong>{{ $order->code }}</strong>
            @endif
            ·
            <a class="ghost {{ ! $isThermal ? 'is-active' : '' }}" href="{{ request()->fullUrlWithQuery(['size' => null]) }}">A4</a>
            <a class="ghost {{ $isThermal ? 'is-active' : '' }}" href="{{ request()->fullUrlWithQuery(['size' => '80mm']) }}">80مم</a>
        </div>
        <div class="actions">
            <button class="print" type="button" onclick="window.print()">طباعة الفاتورة</button>
            @unless($multi)
                <a href="{{ url('/admin/orders/'.$order->id.'/edit') }}">رجوع للطلب</a>
            @endunless
        </div>
    </div>

    @include('filament.orders.shipping-slip', ['orders' => $orders])

    @foreach ($orders as $ord)
        <div class="{{ ! $loop->last ? 'page-break' : '' }}">
            @include('filament.orders.invoice-body', [
                'order' => $ord,
                'size' => $size,
                'pageNo' => $loop->iteration,
                'pageTotal' => $orders->count(),
                'waUrl' => 'https://wa.me/'.setting('whatsapp').'?text='.rawurlencode('بخصوص طلب '.$ord->code),
            ])
        </div>
    @endforeach

    <script>
        if (new URLSearchParams(location.search).get('autoprint') === '1') {
            window.addEventListener('load', () => setTimeout(() => window.print(), 250));
        }
    </script>
</body>
</html>
