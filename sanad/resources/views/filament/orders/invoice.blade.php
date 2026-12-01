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
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --ink:#1a1a1a; --muted:#5c5c5c; --line:#e5e5e5; --brand:#2F4A10; --paper:#fff; }
        * { box-sizing: border-box; }
        body { margin:0; font-family:'IBM Plex Sans Arabic', Tahoma, sans-serif; color:var(--ink); background:#f3f4f6; line-height:1.45; }
        .toolbar { position:sticky; top:0; z-index:10; display:flex; flex-wrap:wrap; gap:.5rem; align-items:center; justify-content:space-between; padding:.75rem 1rem; background:#111; color:#fff; }
        .toolbar a, .toolbar button { appearance:none; border:0; border-radius:.6rem; padding:.55rem .9rem; font:inherit; font-weight:700; cursor:pointer; text-decoration:none; color:#111; background:#fff; }
        .toolbar .ghost { background:transparent; color:#fff; border:1px solid rgba(255,255,255,.35); }
        .sheet { width: {{ $isThermal ? '80mm' : '210mm' }}; max-width:100%; margin:1.25rem auto; background:var(--paper); padding: {{ $isThermal ? '6mm 4mm' : '14mm 16mm' }}; box-shadow:0 8px 30px rgba(0,0,0,.08); }
        .page-break { page-break-after: always; }
        .brand { display:flex; align-items:center; gap:.75rem; margin-bottom:1rem; }
        .brand img { width: {{ $isThermal ? '42px' : '56px' }}; height: {{ $isThermal ? '42px' : '56px' }}; border-radius:.75rem; object-fit:cover; }
        .brand h1 { margin:0; font-size: {{ $isThermal ? '1.25rem' : '1.75rem' }}; color:var(--brand); letter-spacing:-.02em; }
        .meta { font-size: {{ $isThermal ? '.8rem' : '.95rem' }}; color:var(--muted); }
        .meta strong { color:var(--ink); }
        .grid-2 { display:grid; grid-template-columns: {{ $isThermal ? '1fr' : '1fr 1fr' }}; gap:1rem; margin:1rem 0 1.25rem; }
        .box { border:1px solid var(--line); border-radius:.75rem; padding:.85rem 1rem; }
        .box h3 { margin:0 0 .4rem; font-size:.8rem; color:var(--muted); font-weight:700; }
        table { width:100%; border-collapse:collapse; font-size: {{ $isThermal ? '.78rem' : '.92rem' }}; }
        th, td { padding: {{ $isThermal ? '.4rem .2rem' : '.65rem .4rem' }}; border-bottom:1px solid var(--line); text-align:right; vertical-align:middle; }
        th { color:var(--muted); font-weight:700; font-size:.75rem; }
        .thumb { width:40px; height:40px; border-radius:.5rem; object-fit:cover; background:#FBF4E6; }
        .totals { margin-top:1rem; width:100%; max-width: {{ $isThermal ? '100%' : '280px' }}; margin-inline-start:auto; }
        .totals .row { display:flex; justify-content:space-between; padding:.35rem 0; font-variant-numeric:tabular-nums; }
        .totals .grand { margin-top:.35rem; padding:.75rem .9rem; border-radius:.75rem; background:var(--brand); color:#FBF4E6; font-size: {{ $isThermal ? '1.1rem' : '1.35rem' }}; font-weight:800; }
        .cod { margin-top:1rem; text-align:center; font-weight:800; color:var(--brand); font-size: {{ $isThermal ? '.95rem' : '1.1rem' }}; }
        .foot { margin-top:1.25rem; display:flex; flex-wrap:wrap; gap:1rem; align-items:center; justify-content:space-between; border-top:1px dashed var(--line); padding-top:1rem; }
        .qr { width: {{ $isThermal ? '72px' : '96px' }}; height:auto; }
        .thanks { margin:0; color:var(--muted); font-size:.9rem; }
        @media print {
            body { background:#fff; }
            .toolbar { display:none !important; }
            .sheet { margin:0; box-shadow:none; width: {{ $isThermal ? '80mm' : '100%' }}; padding: {{ $isThermal ? '2mm' : '0' }}; }
            @page { size: {{ $isThermal ? '80mm auto' : 'A4' }}; margin: {{ $isThermal ? '2mm' : '12mm' }}; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            @if ($multi)
                طباعة {{ $orders->count() }} فاتورة
            @else
                فاتورة <strong>{{ $order->code }}</strong>
            @endif
            ·
            <a class="ghost" href="{{ request()->fullUrlWithQuery(['size' => null]) }}">A4</a>
            <a class="ghost" href="{{ request()->fullUrlWithQuery(['size' => '80mm']) }}">80مم</a>
        </div>
        <div style="display:flex;gap:.5rem">
            <button type="button" onclick="window.print()">طباعة</button>
            @unless($multi)
                <a class="ghost" href="{{ url('/admin/orders/'.$order->id.'/edit') }}">رجوع للطلب</a>
            @endunless
        </div>
    </div>

    @foreach ($orders as $ord)
        <div class="{{ ! $loop->last ? 'page-break' : '' }}">
            @include('filament.orders.invoice-body', [
                'order' => $ord,
                'size' => $size,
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
