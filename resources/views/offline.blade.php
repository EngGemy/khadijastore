<!doctype html>
<html lang="ar-EG" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#0E1A07">
    <title>مفيش إنترنت | {{ setting('store_name') }}</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100dvh;display:grid;place-items:center;padding:24px;background:#0E1A07;color:#F9F0DF;font-family:"IBM Plex Sans Arabic",system-ui,-apple-system,"Segoe UI",Tahoma,sans-serif;text-align:center}
        main{max-width:380px}
        img{width:96px;height:96px;border-radius:50%}
        h1{font-size:1.6rem;margin:20px 0 8px}
        p{line-height:1.9;color:rgba(249,240,223,.78);margin:0 0 24px}
        .btn{display:flex;align-items:center;justify-content:center;gap:8px;height:52px;border-radius:16px;font-weight:700;font-size:1rem;text-decoration:none;border:0;cursor:pointer;width:100%;margin-top:10px}
        .gold{background:#D9A441;color:#0E1A07}
        .wa{background:#25D366;color:#fff}
    </style>
</head>
<body>
<main>
    <img src="{{ asset('icons/icon-192.png') }}" alt="{{ setting('store_name') }}" width="96" height="96">
    <h1>الإنترنت فصل</h1>
    <p>مش قادرين نوصل للموقع دلوقتي. اتأكد من الواي فاي أو البيانات وجرّب تاني. وتقدر تطلب مباشرة على واتساب.</p>
    <button class="btn gold" onclick="location.reload()">جرّب تاني</button>
    <a class="btn wa" href="{{ wa_link() }}">اطلب واتساب</a>
</main>
<script>addEventListener('online', () => location.reload());</script>
</body>
</html>
