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
            --muted: #78716c;
            --line: #e7e5e4;
            --soft: #faf7f0;
            --brand: #2F4A10;
            --brand-deep: #24380c;
            --gold: #E8A33D;
            --paper: #fff;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'IBM Plex Sans Arabic', Tahoma, sans-serif;
            color: var(--ink);
            background:
                radial-gradient(circle at top left, rgba(232,163,61,.12), transparent 28%),
                linear-gradient(180deg, #f5f5f4, #eceae6);
            line-height: 1.5;
        }
        .toolbar {
            position: sticky; top: 0; z-index: 10;
            display: flex; flex-wrap: wrap; gap: .75rem;
            align-items: center; justify-content: space-between;
            padding: .85rem 1.1rem;
            background: linear-gradient(135deg, #171717, #2F4A10);
            color: #fff;
            box-shadow: 0 8px 24px rgba(0,0,0,.18);
        }
        .toolbar .meta-line { opacity: .86; font-size: .92rem; }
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
        .actions { display: flex; flex-wrap: wrap; gap: .5rem; }
        .sheet {
            width: {{ $isThermal ? '80mm' : '210mm' }};
            max-width: 100%;
            margin: 1.35rem auto;
            background: var(--paper);
            padding: {{ $isThermal ? '6mm 4mm' : '0' }};
            box-shadow: 0 18px 48px rgba(47,74,16,.12);
            border-radius: {{ $isThermal ? '.75rem' : '1.15rem' }};
            overflow: hidden;
        }
        .page-break { page-break-after: always; }
        .hero {
            background:
                linear-gradient(135deg, rgba(47,74,16,.96), rgba(36,56,12,.98)),
                radial-gradient(circle at top left, rgba(232,163,61,.35), transparent 42%);
            color: #FBF4E6;
            padding: {{ $isThermal ? '0.9rem 0.85rem 1rem' : '1.35rem 1.5rem 1.2rem' }};
        }
        .brand { display: flex; align-items: center; gap: .85rem; }
        .brand img {
            width: {{ $isThermal ? '42px' : '58px' }};
            height: {{ $isThermal ? '42px' : '58px' }};
            border-radius: .9rem;
            object-fit: cover;
            box-shadow: 0 0 0 2px rgba(255,255,255,.18);
        }
        .brand h1 {
            margin: 0;
            font-size: {{ $isThermal ? '1.3rem' : '1.85rem' }};
            letter-spacing: -.02em;
            font-weight: 800;
        }
        .brand .tag {
            margin-top: .15rem;
            font-size: {{ $isThermal ? '.72rem' : '.86rem' }};
            opacity: .86;
        }
        .hero-meta {
            display: flex; flex-wrap: wrap; gap: .45rem .75rem;
            margin-top: .95rem;
            font-size: {{ $isThermal ? '.78rem' : '.9rem' }};
        }
        .pill {
            display: inline-flex; align-items: center; gap: .35rem;
            padding: .28rem .65rem;
            border-radius: 999px;
            background: rgba(255,255,255,.1);
            border: 1px solid rgba(255,255,255,.14);
        }
        .body { padding: {{ $isThermal ? '0.85rem 0.15rem 0.35rem' : '1.25rem 1.5rem 1.35rem' }}; }
        .meta { font-size: {{ $isThermal ? '.8rem' : '.95rem' }}; color: var(--muted); }
        .meta strong { color: var(--ink); font-weight: 700; }
        .grid-2 {
            display: grid;
            grid-template-columns: {{ $isThermal ? '1fr' : '1fr 1fr' }};
            gap: .85rem;
            margin: 1rem 0 1.2rem;
        }
        .box {
            border: 1px solid var(--line);
            border-radius: 1rem;
            padding: .9rem 1rem;
            background: linear-gradient(180deg, #fff, var(--soft));
        }
        .box h3 {
            margin: 0 0 .45rem;
            font-size: .78rem;
            color: var(--muted);
            font-weight: 700;
            letter-spacing: .02em;
        }
        table { width: 100%; border-collapse: collapse; font-size: {{ $isThermal ? '.78rem' : '.92rem' }}; }
        thead th {
            background: rgba(47,74,16,.05);
            color: var(--muted);
            font-weight: 700;
            font-size: .75rem;
            border-bottom: 1px solid var(--line);
        }
        th, td {
            padding: {{ $isThermal ? '.42rem .2rem' : '.7rem .45rem' }};
            border-bottom: 1px solid var(--line);
            text-align: right;
            vertical-align: middle;
        }
        tbody tr:last-child td { border-bottom: 0; }
        .thumb {
            width: 42px; height: 42px; border-radius: .65rem;
            object-fit: cover; background: var(--soft);
            box-shadow: inset 0 0 0 1px rgba(0,0,0,.06);
        }
        .totals {
            margin-top: 1.1rem;
            width: 100%;
            max-width: {{ $isThermal ? '100%' : '300px' }};
            margin-inline-start: auto;
            border: 1px solid var(--line);
            border-radius: 1rem;
            overflow: hidden;
            background: #fff;
        }
        .totals .row {
            display: flex; justify-content: space-between; align-items: center;
            gap: .75rem; padding: .55rem .95rem;
            font-variant-numeric: tabular-nums;
            border-bottom: 1px solid var(--line);
        }
        .totals .row:last-child { border-bottom: 0; }
        .totals .grand {
            background: linear-gradient(135deg, var(--brand-deep), var(--brand));
            color: #FBF4E6;
            padding: .9rem 1rem;
            font-size: {{ $isThermal ? '1.05rem' : '1.28rem' }};
            font-weight: 800;
        }
        .cod {
            margin: 1rem 0 0;
            text-align: center;
            font-weight: 800;
            color: var(--brand);
            font-size: {{ $isThermal ? '.95rem' : '1.05rem' }};
            letter-spacing: .01em;
        }
        .foot {
            margin-top: 1.15rem;
            display: flex; flex-wrap: wrap; gap: 1rem;
            align-items: center; justify-content: space-between;
            border-top: 1px dashed var(--line);
            padding-top: 1rem;
        }
        .qr {
            width: {{ $isThermal ? '72px' : '96px' }};
            height: auto;
            border-radius: .75rem;
            box-shadow: 0 0 0 1px var(--line);
        }
        .thanks { margin: 0; color: var(--muted); font-size: .9rem; }
        .sheet { position: relative; }
        .watermark {
            position: absolute; inset: 28% 8% auto;
            text-align: center; font-size: 4.4rem; font-weight: 800;
            color: rgba(47,74,16,.045); pointer-events: none; letter-spacing: .08em;
            transform: rotate(-18deg);
        }
        .thermal .watermark { display: none; }
        .copy-tag, .print-meta, .words, .gaps, .terms, .signs {
            font-size: {{ $isThermal ? '.74rem' : '.86rem' }};
        }
        .copy-tag {
            display: inline-flex; margin-top: .55rem;
            padding: .18rem .55rem; border-radius: 999px;
            background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.16);
        }
        .print-meta { margin-top: .45rem; color: var(--muted); }
        .words { margin: .55rem 0 0; color: var(--muted); }
        .gaps {
            margin: .8rem 0 0; padding: .7rem .85rem; border-radius: .85rem;
            background: #fff7ed; color: #9a3412; border: 1px solid #fed7aa;
        }
        .terms { margin: .85rem 0 0; color: var(--muted); }
        .signs {
            display: grid; grid-template-columns: {{ $isThermal ? '1fr' : '1fr 1fr' }};
            gap: .8rem; margin-top: 1rem;
        }
        .signs div {
            border-top: 1px dashed var(--line); padding-top: .55rem; color: var(--muted);
        }
        .page-no { text-align: center; color: var(--muted); font-size: .8rem; margin: .4rem 0 1rem; }
        .code-strong { font-variant-numeric: tabular-nums; letter-spacing: .04em; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .sheet {
                margin: 0; box-shadow: none; border-radius: 0;
                width: {{ $isThermal ? '80mm' : '100%' }};
                padding: {{ $isThermal ? '2mm' : '0' }};
            }
            .hero { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .totals .grand { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .gaps { display: none !important; }
            @page { size: {{ $isThermal ? '80mm auto' : 'A4' }}; margin: {{ $isThermal ? '2mm' : '10mm' }}; }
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
            <button type="button" onclick="window.print()">طباعة</button>
            @unless($multi)
                <a class="ghost" href="{{ url('/admin/orders/'.$order->id.'/edit') }}">رجوع للطلب</a>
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
