@php
    /** @var \App\Models\Order $order */
    /** @var array $schedule */
    /** @var array $coach */
    /** @var array $plan */
    $logo = asset('seed/logo.jpg');
    $storePhone = setting('whatsapp') ?: setting('phone');
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
    $customerName = $plan['customer_name'] ?? $order->customer_name;
    $customerPhone = $plan['customer_phone'] ?? $order->phone;
    $customerNotes = trim((string) ($plan['customer_notes'] ?? ''));
    $fileName = 'Sanad-'.$order->code.'-'.str($customerName)->slug('_');
    $weekdays = ['سبت', 'أحد', 'اثنين', 'ثلاثاء', 'أربعاء', 'خميس', 'جمعة'];
    $primaryGoal = $intake['goals'][0] ?? $intake['goal'] ?? 'sexual_power';
    $accent = match ($primaryGoal) {
        'immunity', 'energy' => '#1B6B4F',
        'focus' => '#2C4F6E',
        default => '#355A28',
    };
    $doseCount = count($coach['product_doses'] ?? []);
    $blendCount = count($coach['blends'] ?? []);
    $prepCount = collect($coach['preparation_by_product'] ?? [])->sum(fn ($p) => count($p['methods'] ?? []));
    if ($prepCount === 0) {
        $prepCount = count($coach['usage_methods'] ?? []);
    }
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $customerName }} · {{ $order->code }} · خطة سند</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700;800&family=Amiri:wght@700&display=swap" rel="stylesheet">
    <style>
        :root {
            --ink: #1A2418;
            --soft: #5B6758;
            --line: #D8DED2;
            --line-soft: #E8EDE3;
            --brand: {{ $accent }};
            --brand-deep: color-mix(in srgb, {{ $accent }} 78%, #0B1608);
            --brand-soft: color-mix(in srgb, {{ $accent }} 10%, #FFFFFF);
            --brand-mid: color-mix(in srgb, {{ $accent }} 18%, #FFFFFF);
            --use: #2F6B3A;
            --rest: #A07B3F;
            --paper: #FFFEFA;
            --wash: #F3F6EF;
            --warn: #8B3A1C;
            --gold: #B58A3C;
            --shadow: 0 14px 40px rgba(26, 36, 24, .07);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'IBM Plex Sans Arabic', Tahoma, sans-serif;
            color: var(--ink);
            background:
                radial-gradient(900px 420px at 100% -8%, color-mix(in srgb, var(--brand) 12%, transparent), transparent 55%),
                radial-gradient(700px 360px at 0% 8%, rgba(181,138,60,.10), transparent 50%),
                #E6EBE1;
            line-height: 1.6;
            font-size: 14.5px;
            -webkit-font-smoothing: antialiased;
        }
        .toolbar {
            position: sticky; top: 0; z-index: 20;
            display: flex; flex-wrap: wrap; gap: .55rem; align-items: center; justify-content: space-between;
            padding: .8rem 1rem; background: rgba(18, 24, 16, .95); color: #fff;
            backdrop-filter: blur(10px);
        }
        .toolbar a, .toolbar button {
            appearance: none; border: 0; border-radius: .75rem; padding: .55rem 1rem;
            font: inherit; font-weight: 700; cursor: pointer; text-decoration: none;
            color: #122012; background: #fff;
        }
        .toolbar .ghost { background: transparent; color: #fff; border: 1px solid rgba(255,255,255,.32); }

        .sheet {
            width: 210mm; max-width: 100%; margin: 1.15rem auto; background: var(--paper);
            padding: 11mm 12mm 12mm; box-shadow: var(--shadow); border-radius: 1.15rem;
            position: relative; overflow: hidden;
        }
        .sheet::before {
            content: ""; position: absolute; inset: 0 0 auto; height: 7px;
            background: linear-gradient(90deg, var(--brand), var(--gold), var(--brand));
        }
        .sheet::after {
            content: ""; position: absolute; inset: auto 0 0; height: 3px;
            background: linear-gradient(90deg, transparent, var(--brand-mid), transparent);
        }

        .mast {
            display: grid; grid-template-columns: 1.35fr .85fr; gap: 1rem; align-items: stretch;
            margin: .15rem 0 1rem; padding-bottom: 1rem;
            border-bottom: 1px solid var(--line-soft);
        }
        .brand-row { display: flex; align-items: center; gap: .85rem; }
        .brand-row img {
            width: 56px; height: 56px; border-radius: 14px; object-fit: cover;
            box-shadow: 0 8px 18px color-mix(in srgb, var(--brand) 22%, transparent);
        }
        .brand-name {
            margin: 0; font-family: Amiri, 'IBM Plex Sans Arabic', serif;
            font-size: 2rem; line-height: 1; color: var(--brand-deep); letter-spacing: -.02em;
        }
        .brand-sub { margin: .2rem 0 0; color: var(--soft); font-size: .82rem; font-weight: 600; }
        .headline {
            margin: .85rem 0 .35rem;
            font-size: 1.42rem; font-weight: 800; letter-spacing: -.02em; line-height: 1.35;
            color: var(--ink);
        }
        .lede { margin: 0; color: var(--soft); font-size: .92rem; }
        .lede strong { color: var(--ink); font-weight: 700; }

        .id-card {
            border-radius: 1.05rem; padding: 1rem 1.05rem;
            background: linear-gradient(155deg, var(--brand-soft), #fff 58%), var(--wash);
            border: 1px solid color-mix(in srgb, var(--brand) 16%, var(--line));
            display: flex; flex-direction: column; justify-content: center;
        }
        .id-k { margin: 0; font-size: .7rem; color: var(--soft); font-weight: 700; }
        .id-v { margin: .1rem 0 0; font-size: 1.18rem; font-weight: 800; }
        .id-v.phone { direction: ltr; unicode-bidi: plaintext; font-variant-numeric: tabular-nums; }
        .id-meta { margin: .55rem 0 0; font-size: .82rem; color: var(--soft); }
        .id-meta strong { color: var(--ink); }

        .insight {
            display: grid; grid-template-columns: auto 1fr; gap: .85rem; align-items: start;
            margin: 0 0 .95rem; padding: .9rem 1rem; border-radius: 1rem;
            background: var(--brand-soft);
            border: 1px solid color-mix(in srgb, var(--brand) 18%, transparent);
        }
        .insight-mark {
            width: 2.4rem; height: 2.4rem; border-radius: .75rem;
            display: grid; place-items: center;
            background: var(--brand); color: #F8F4E8; font-weight: 800; font-size: .85rem;
        }
        .insight p { margin: 0; font-size: .98rem; font-weight: 600; }

        .notes {
            margin: 0 0 .95rem; padding: .85rem 1rem; border-radius: 1rem;
            border: 1.5px dashed #D2C29A; background: #FFFCF4;
        }
        .notes h3, .sec-label { margin: 0 0 .4rem; font-size: .72rem; color: var(--soft); font-weight: 800; letter-spacing: .03em; }
        .notes-body { white-space: pre-wrap; font-size: .98rem; font-weight: 600; }

        .warn {
            margin: 0 0 .95rem; padding: .85rem 1rem; border-radius: 1rem;
            background: #FFF6EF; border: 1px solid #F0C9AE; color: var(--warn);
            page-break-inside: avoid;
        }
        .warn strong { display: block; margin-bottom: .25rem; }
        .warn ul { margin: .2rem 0 0; padding-inline-start: 1.05rem; }

        .kpi {
            display: grid; grid-template-columns: repeat(4, 1fr); gap: .55rem;
            margin: 0 0 1.15rem;
        }
        .kpi-item {
            text-align: center; padding: .75rem .5rem .7rem;
            border-radius: .9rem; background: var(--wash);
            border: 1px solid var(--line-soft);
        }
        .kpi-item .n {
            margin: 0; font-size: 1.22rem; font-weight: 800; color: var(--brand-deep);
            font-variant-numeric: tabular-nums; line-height: 1.15;
        }
        .kpi-item .l { margin: .22rem 0 0; font-size: .72rem; color: var(--soft); font-weight: 700; }

        .block { margin: 0 0 1.15rem; page-break-inside: avoid; }
        .block-head {
            display: flex; align-items: baseline; justify-content: space-between; gap: .75rem;
            margin: 0 0 .65rem; padding-bottom: .4rem;
            border-bottom: 2px solid var(--brand-mid);
        }
        .block-head h2 { margin: 0; font-size: 1.05rem; font-weight: 800; color: var(--brand-deep); }
        .block-head .hint { font-size: .78rem; color: var(--soft); font-weight: 600; }

        .dose-stack { display: flex; flex-direction: column; gap: .55rem; }
        .dose-card {
            display: grid; grid-template-columns: 1.4fr repeat(4, .7fr); gap: 0;
            border: 1px solid var(--line); border-radius: 1rem; overflow: hidden;
            background: #fff;
        }
        .dose-main {
            padding: .75rem .9rem;
            background: linear-gradient(135deg, var(--brand-soft), #fff 70%);
            border-left: 1px solid var(--line-soft);
        }
        .dose-main strong { display: block; font-size: .98rem; }
        .dose-main .meta { margin-top: .2rem; font-size: .78rem; color: var(--soft); font-weight: 600; }
        .dose-metric {
            padding: .65rem .45rem; text-align: center;
            border-left: 1px solid var(--line-soft);
            display: flex; flex-direction: column; justify-content: center;
        }
        .dose-metric:last-child { border-left: 0; }
        .dose-metric .k { font-size: .68rem; color: var(--soft); font-weight: 700; }
        .dose-metric .v { margin-top: .15rem; font-size: .92rem; font-weight: 800; color: var(--ink); }

        .benefits { display: grid; grid-template-columns: repeat(2, 1fr); gap: .5rem; }
        .benefit {
            display: grid; grid-template-columns: auto 1fr; gap: .55rem; align-items: start;
            padding: .7rem .8rem; border-radius: .85rem;
            background: var(--wash); border: 1px solid var(--line-soft);
        }
        .benefit .i {
            width: 1.55rem; height: 1.55rem; border-radius: 999px;
            display: grid; place-items: center;
            background: var(--brand); color: #F8F4E8; font-size: .72rem; font-weight: 800;
        }
        .benefit p { margin: 0; font-size: .9rem; font-weight: 700; line-height: 1.45; }

        .timeline { position: relative; padding-inline-start: .35rem; }
        .timeline::before {
            content: ""; position: absolute; top: .4rem; bottom: .4rem; right: .72rem;
            width: 2px; background: linear-gradient(var(--brand), var(--brand-mid));
        }
        .tl-item {
            display: grid; grid-template-columns: 6.8rem 1fr; gap: .75rem;
            padding: .35rem 0 .55rem; position: relative;
        }
        .tl-phase {
            position: relative; z-index: 1;
            text-align: center; font-size: .78rem; font-weight: 800; color: var(--brand-deep);
            background: var(--paper); border: 1.5px solid var(--brand-mid);
            border-radius: 999px; padding: .35rem .45rem; align-self: start;
        }
        .tl-body {
            padding: .45rem .7rem; border-radius: .75rem;
            background: var(--wash); font-size: .92rem; font-weight: 600;
        }

        .blend {
            border: 1px solid var(--line); border-radius: 1rem; overflow: hidden;
            margin-bottom: .6rem; background: #fff;
        }
        .blend-top {
            display: flex; justify-content: space-between; gap: .75rem; align-items: baseline;
            padding: .7rem .9rem .55rem;
            background: linear-gradient(90deg, var(--brand-soft), #fff 75%);
            border-bottom: 1px solid var(--line-soft);
        }
        .blend-top h3 { margin: 0; font-size: 1rem; color: var(--brand-deep); }
        .blend-top .when { font-size: .78rem; font-weight: 700; color: var(--soft); white-space: nowrap; }
        .blend-body { padding: .7rem .9rem .85rem; }
        .blend-body .purpose { margin: 0 0 .45rem; color: var(--soft); font-size: .88rem; }
        .chips { display: flex; flex-wrap: wrap; gap: .35rem; margin: 0 0 .5rem; }
        .chip {
            background: var(--brand-soft);
            border: 1px solid color-mix(in srgb, var(--brand) 18%, var(--line));
            border-radius: .5rem; padding: .2rem .55rem;
            font-size: .8rem; font-weight: 700; color: var(--brand-deep);
        }
        .blend-how { font-size: .92rem; font-weight: 600; }

        .prep-product { margin-bottom: 1rem; }
        .prep-product:last-child { margin-bottom: 0; }
        .prep-product > h3 {
            margin: 0 0 .55rem; font-size: .98rem; color: var(--brand-deep);
            display: flex; align-items: center; gap: .45rem;
        }
        .prep-product > h3 .count {
            font-size: .72rem; font-weight: 800; color: var(--soft);
            background: var(--wash); border-radius: 999px; padding: .15rem .5rem;
        }
        .prep-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; }
        .prep-card {
            border: 1px solid var(--line-soft); border-radius: .85rem;
            padding: .7rem .8rem; background: #fff;
            border-inline-start: 3px solid var(--brand);
        }
        .prep-card h4 {
            margin: 0 0 .3rem; font-size: .9rem; display: flex; align-items: center; gap: .4rem;
        }
        .prep-card .num {
            flex: 0 0 auto;
            width: 1.3rem; height: 1.3rem; border-radius: 999px;
            display: inline-grid; place-items: center;
            background: var(--brand); color: #F8F4E8; font-size: .7rem; font-weight: 800;
        }
        .prep-card p { margin: 0; font-size: .84rem; color: var(--ink); line-height: 1.5; }

        .tips { display: grid; grid-template-columns: 1fr 1fr; gap: .45rem; }
        .tip {
            display: grid; grid-template-columns: auto 1fr; gap: .5rem; align-items: start;
            padding: .6rem .7rem; border-radius: .75rem; background: var(--wash);
        }
        .tip .mark {
            width: 1.35rem; height: 1.35rem; border-radius: .4rem;
            display: grid; place-items: center;
            background: var(--brand-mid); color: var(--brand-deep);
            font-size: .72rem; font-weight: 800;
        }
        .tip p { margin: 0; font-size: .88rem; font-weight: 600; }

        .cal-head {
            display: flex; align-items: flex-end; justify-content: space-between; gap: 1rem;
            margin-bottom: .65rem;
        }
        .legend { display: flex; gap: .75rem; flex-wrap: wrap; font-size: .84rem; }
        .pill { display: inline-flex; align-items: center; gap: .35rem; font-weight: 700; }
        .dot { width: .7rem; height: .7rem; border-radius: 999px; display: inline-block; }
        .dot.use { background: var(--use); }
        .dot.rest { background: var(--rest); }

        .week {
            margin-bottom: .85rem; page-break-inside: avoid;
            border: 1px solid var(--line); border-radius: 1rem; overflow: hidden; background: #fff;
        }
        .week-title {
            margin: 0; padding: .55rem .85rem; font-size: .88rem; font-weight: 800;
            color: var(--brand-deep);
            background: linear-gradient(90deg, var(--brand-soft), #fff);
            border-bottom: 1px solid var(--line-soft);
        }
        .cal-grid { display: grid; grid-template-columns: repeat(7, 1fr); }
        .cal-dow {
            text-align: center; font-size: .68rem; font-weight: 800; color: var(--soft);
            padding: .4rem .15rem; background: var(--wash); border-bottom: 1px solid var(--line-soft);
        }
        .cal-cell {
            min-height: 72px; padding: .4rem .35rem .45rem;
            border-left: 1px solid var(--line-soft); border-bottom: 1px solid var(--line-soft);
        }
        .cal-cell:nth-child(7n) { border-left: 0; }
        .cal-cell.empty { background: #FAFBF8; }
        .cal-cell.pad { background: #F0F2EC; }
        .cal-cell.take {
            background: linear-gradient(165deg, color-mix(in srgb, var(--use) 13%, white), #fff 72%);
        }
        .cal-cell.rest {
            background: linear-gradient(165deg, color-mix(in srgb, var(--rest) 14%, white), #fff 72%);
        }
        .cal-num { font-size: .92rem; font-weight: 800; line-height: 1; }
        .cal-tag {
            display: inline-block; margin-top: .3rem; font-size: .66rem; font-weight: 800;
            padding: .1rem .35rem; border-radius: .35rem;
        }
        .cal-cell.take .cal-tag { background: color-mix(in srgb, var(--use) 15%, white); color: var(--use); }
        .cal-cell.rest .cal-tag { background: color-mix(in srgb, var(--rest) 16%, white); color: #6E5224; }
        .cal-dose { margin-top: .22rem; font-size: .7rem; color: var(--soft); font-weight: 700; }
        .cal-note {
            margin-top: .25rem; padding: .75rem .9rem; border-radius: .85rem;
            background: var(--wash); font-size: .88rem; color: var(--soft); font-weight: 600;
        }
        .cal-note strong { color: var(--ink); }

        .encourage {
            margin: 1rem 0 0; padding: 1rem 1.1rem; border-radius: 1rem;
            background: linear-gradient(135deg, var(--brand), var(--brand-deep));
            color: #F8F4E8; font-weight: 700; font-size: 1rem;
            box-shadow: 0 10px 28px color-mix(in srgb, var(--brand) 26%, transparent);
        }
        .foot {
            margin-top: 1.1rem; padding-top: .9rem;
            border-top: 1px dashed var(--line);
            color: var(--soft); font-size: .84rem;
            display: grid; gap: .35rem;
        }
        .foot strong { color: var(--ink); }
        .disclaimer { margin: 0; font-size: .74rem; line-height: 1.5; }
        .reply-box {
            margin: 0 0 .95rem; padding: .85rem 1rem; border-radius: 1rem;
            background: #fff; border: 1px solid var(--line);
        }

        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .sheet {
                margin: 0; box-shadow: none; width: 100%; max-width: none;
                padding: 0; border-radius: 0;
            }
            .sheet::before, .sheet::after { display: none; }
            .cal-cell { min-height: 58px; }
            .dose-card, .blend, .week, .prep-card, .benefit, .tl-item { break-inside: avoid; }
            @page { size: A4; margin: 9mm; }
        }
        @media (max-width: 760px) {
            .mast, .kpi, .benefits, .prep-grid, .tips, .dose-card, .tl-item { grid-template-columns: 1fr; }
            .dose-main, .dose-metric { border-left: 0; border-top: 1px solid var(--line-soft); }
            .sheet { margin: .7rem; padding: 1rem; border-radius: .9rem; }
            .cal-dose { display: none; }
            .kpi { grid-template-columns: 1fr 1fr; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>خطة · <strong>{{ $customerName }}</strong> · {{ $order->code }}</div>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap">
            <button type="button" onclick="window.print()">تحميل PDF / طباعة</button>
            <a class="ghost" href="{{ url('/admin/orders/'.$order->id.'/edit') }}">رجوع للطلب</a>
        </div>
    </div>

    <main class="sheet">
        <header class="mast">
            <div>
                <div class="brand-row">
                    <img src="{{ $logo }}" alt="سند">
                    <div>
                        <h1 class="brand-name">سند</h1>
                        <p class="brand-sub">عطارة · خطة أعشاب شخصية</p>
                    </div>
                </div>
                <h2 class="headline">{{ $coach['headline'] ?? 'خطتك من سند' }}</h2>
                <p class="lede">
                    البداية <strong>{{ \Carbon\Carbon::parse($schedule['start_date'])->locale('ar')->translatedFormat('l j F Y') }}</strong>
                    · الجرعة الأساسية <strong>{{ $fmt($schedule['dose_grams']) }} ج · {{ $schedule['timing'] }}</strong>
                </p>
            </div>
            <aside class="id-card">
                <p class="id-k">الخطة باسم</p>
                <p class="id-v">{{ $customerName }}</p>
                <p class="id-k" style="margin-top:.5rem">رقم الموبايل</p>
                <p class="id-v phone">{{ $customerPhone }}</p>
                <p class="id-meta">طلب <strong>{{ $order->code }}</strong></p>
            </aside>
        </header>

        @if (!empty($coach['goal_summary']))
            <div class="insight">
                <div class="insight-mark">تحليل</div>
                <p>{{ $coach['goal_summary'] }}</p>
            </div>
        @endif

        @if ($customerNotes !== '')
            <div class="notes">
                <h3>ملاحظات مخصوصة ليك</h3>
                <div class="notes-body">{{ $customerNotes }}</div>
            </div>
        @endif

        @if (!empty($coach['warnings']))
            <div class="warn">
                <strong>تنبيه مهم</strong>
                <ul>
                    @foreach ($coach['warnings'] as $w)
                        <li>{{ $w }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (!empty($coach['competitor_reply']))
            <div class="reply-box">
                <h3 class="sec-label">بخصوص تجربتك السابقة</h3>
                <div>{{ $coach['competitor_reply'] }}</div>
            </div>
        @endif

        <section class="kpi" aria-label="ملخص الخطة">
            <div class="kpi-item">
                <p class="n">{{ $schedule['take_days'] }}@if($schedule['rest_days'] > 0)+{{ $schedule['rest_days'] }}@endif</p>
                <p class="l">إيقاع الاستخدام</p>
            </div>
            <div class="kpi-item">
                <p class="n">{{ $schedule['total_take_days'] }}</p>
                <p class="l">يوم استخدام</p>
            </div>
            <div class="kpi-item">
                <p class="n">{{ $doseCount ?: '—' }}</p>
                <p class="l">منتج بجرعة</p>
            </div>
            <div class="kpi-item">
                <p class="n">{{ \Carbon\Carbon::parse($schedule['end_date'])->locale('ar')->translatedFormat('j M') }}</p>
                <p class="l">نهاية الكمية</p>
            </div>
        </section>

        @if (!empty($coach['product_doses']))
            <section class="block">
                <div class="block-head">
                    <h2>جرعات المنتجات</h2>
                    <span class="hint">كمية · جرعة يومية · ميعاد · دورة</span>
                </div>
                <div class="dose-stack">
                    @foreach ($coach['product_doses'] as $dose)
                        @php
                            $fromOffer = collect($plan['items'] ?? [])->first(
                                fn ($item) => ($item['name'] ?? null) === ($dose['name'] ?? null) && ! empty($item['from_offer'])
                            );
                        @endphp
                        <article class="dose-card">
                            <div class="dose-main">
                                <strong>{{ $dose['name'] }}</strong>
                                @if (!empty($dose['note']))
                                    <div class="meta">{{ $dose['note'] }}</div>
                                @endif
                                @if (! empty($fromOffer['from_offer']))
                                    <div class="meta">من العرض: {{ $fromOffer['from_offer'] }}</div>
                                @endif
                            </div>
                            <div class="dose-metric">
                                <span class="k">الكمية</span>
                                <span class="v">{{ $fmt($dose['grams_total']) }} ج</span>
                            </div>
                            <div class="dose-metric">
                                <span class="k">الجرعة</span>
                                <span class="v">{{ $fmt($dose['dose_grams']) }} ج</span>
                            </div>
                            <div class="dose-metric">
                                <span class="k">الميعاد</span>
                                <span class="v">{{ $dose['timing'] }}</span>
                            </div>
                            <div class="dose-metric">
                                <span class="k">الدورة</span>
                                <span class="v">{{ $dose['take_days'] }}/{{ $dose['rest_days'] }}</span>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if (!empty($coach['sexual_benefits']))
            <section class="block">
                <div class="block-head">
                    <h2>الفوايد اللي هتركّز عليها الخطة</h2>
                </div>
                <div class="benefits">
                    @foreach ($coach['sexual_benefits'] as $i => $benefit)
                        <div class="benefit">
                            <span class="i">{{ $i + 1 }}</span>
                            <p>{{ $benefit }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if (!empty($coach['expected_effects']))
            <section class="block">
                <div class="block-head">
                    <h2>مسار النتائج مع الانتظام</h2>
                    <span class="hint">من أول أيام لحد ما الكمية تخلّص</span>
                </div>
                <div class="timeline">
                    @foreach ($coach['expected_effects'] as $effect)
                        <div class="tl-item">
                            <div class="tl-phase">{{ $effect['phase'] }}</div>
                            <div class="tl-body">{{ $effect['effect'] }}</div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if (!empty($coach['blends']))
            <section class="block">
                <div class="block-head">
                    <h2>الخلطات</h2>
                    <span class="hint">{{ $blendCount }} خلطة</span>
                </div>
                @foreach ($coach['blends'] as $blend)
                    <article class="blend">
                        <div class="blend-top">
                            <h3>{{ $blend['title'] }}</h3>
                            @if (!empty($blend['when']))
                                <span class="when">{{ $blend['when'] }}</span>
                            @endif
                        </div>
                        <div class="blend-body">
                            @if (!empty($blend['purpose']))
                                <p class="purpose">{{ $blend['purpose'] }}</p>
                            @endif
                            @if (!empty($blend['ingredients']))
                                <div class="chips">
                                    @foreach ($blend['ingredients'] as $ing)
                                        <span class="chip">{{ $ing }}</span>
                                    @endforeach
                                </div>
                            @endif
                            @if (!empty($blend['how']))
                                <div class="blend-how">{{ $blend['how'] }}</div>
                            @endif
                        </div>
                    </article>
                @endforeach
            </section>
        @endif

        @if (!empty($coach['preparation_by_product']))
            <section class="block">
                <div class="block-head">
                    <h2>طرق التحضير</h2>
                    <span class="hint">{{ $prepCount }} طريقة عملية</span>
                </div>
                @foreach ($coach['preparation_by_product'] as $prep)
                    <div class="prep-product">
                        <h3>{{ $prep['product'] }} <span class="count">{{ count($prep['methods']) }} طرق</span></h3>
                        <div class="prep-grid">
                            @foreach ($prep['methods'] as $i => $method)
                                <div class="prep-card">
                                    <h4><span class="num">{{ $i + 1 }}</span>{{ $method['title'] }}</h4>
                                    <p>{!! nl2br(e($method['body'])) !!}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </section>
        @elseif (!empty($coach['usage_methods']))
            <section class="block">
                <div class="block-head">
                    <h2>طرق التحضير</h2>
                </div>
                <div class="prep-grid">
                    @foreach ($coach['usage_methods'] as $i => $method)
                        <div class="prep-card">
                            <h4><span class="num">{{ $i + 1 }}</span>{{ $method['title'] }}</h4>
                            <p>{!! nl2br(e($method['body'])) !!}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if (!empty($coach['tips']))
            <section class="block">
                <div class="block-head">
                    <h2>نصائح سريعة</h2>
                </div>
                <div class="tips">
                    @foreach ($coach['tips'] as $i => $tip)
                        <div class="tip">
                            <span class="mark">{{ $i + 1 }}</span>
                            <p>{{ $tip }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="block">
            <div class="cal-head">
                <div>
                    <div class="block-head" style="margin:0;border:0;padding:0">
                        <h2>تقويم الاستخدام</h2>
                    </div>
                    <div class="lede" style="margin-top:.2rem">كل خانة = يوم · أخضر استخدام · بني راحة</div>
                </div>
                <div class="legend">
                    <span class="pill"><span class="dot use"></span> استخدام</span>
                    <span class="pill"><span class="dot rest"></span> راحة</span>
                </div>
            </div>

            @foreach (($schedule['calendar_weeks'] ?? $schedule['weeks']) as $week)
                <section class="week">
                    <h3 class="week-title">{{ $week['title'] }}</h3>
                    <div class="cal-grid">
                        @foreach ($weekdays as $dow)
                            <div class="cal-dow">{{ $dow }}</div>
                        @endforeach
                        @foreach ($week['cells'] as $cell)
                            @if ($cell === null)
                                <div class="cal-cell pad"></div>
                            @elseif (($cell['type'] ?? '') === 'empty')
                                <div class="cal-cell empty">
                                    <div class="cal-num" style="opacity:.35">{{ $cell['day_num'] }}</div>
                                </div>
                            @else
                                <div class="cal-cell {{ $cell['type'] }}">
                                    <div class="cal-num">{{ $cell['day_num'] }}</div>
                                    <div class="cal-tag">{{ $cell['type'] === 'take' ? 'استخدام' : 'راحة' }}</div>
                                    @if ($cell['type'] === 'take' && $cell['dose'])
                                        <div class="cal-dose">{{ $fmt($cell['dose']) }} ج</div>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </div>
                </section>
            @endforeach

            @if (!empty($schedule['calendar_truncated']))
                <div class="cal-note">
                    عرضنا أول {{ count($schedule['calendar_weeks']) }} أسابيع للوضوح.
                    نفس إيقاع الاستخدام/الراحة يتكرر لحد ما تخلّص الكمية حوالي
                    <strong>{{ \Carbon\Carbon::parse($schedule['end_date'])->locale('ar')->translatedFormat('j F Y') }}</strong>
                    (إجمالي تقريبي {{ $schedule['calendar_total_weeks'] }} أسبوع).
                </div>
            @endif
        </section>

        @if (!empty($coach['encouragement']))
            <p class="encourage">{{ $coach['encouragement'] }}</p>
        @endif

        <footer class="foot">
            <div>سند · واتساب <strong dir="ltr">{{ $storePhone }}</strong> · خطة لـ <strong>{{ $customerName }}</strong> · <span dir="ltr">{{ $customerPhone }}</span></div>
            <p class="disclaimer">المحتوى للتوعية وتنظيم استخدام الأعشاب حسب الكمية المشتراة، ومش بديل لاستشارة طبية أو صيدلانية.</p>
        </footer>
    </main>

    <script>document.title = @json($fileName);</script>
</body>
</html>
