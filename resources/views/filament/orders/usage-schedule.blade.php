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
    $accent = match (($intake['goals'][0] ?? $intake['goal'] ?? 'sexual_power')) {
        'immunity', 'energy' => '#1F6B4A',
        'focus' => '#2F4A6E',
        default => '#2F4A10',
    };
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $customerName }} · {{ $order->code }} · خطة سند</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --ink:#172015;
            --muted:#667066;
            --line:#e4e7df;
            --brand: {{ $accent }};
            --brand-soft: color-mix(in srgb, {{ $accent }} 12%, white);
            --use:#2F4A10;
            --rest:#9A7B45;
            --paper:#fff;
            --wash:#F7F3E8;
            --warn:#9A3412;
            --shadow: 0 18px 50px rgba(24, 36, 16, .08);
        }
        * { box-sizing: border-box; }
        body {
            margin:0;
            font-family:'IBM Plex Sans Arabic', Tahoma, sans-serif;
            color:var(--ink);
            background:
                radial-gradient(1200px 500px at 100% -10%, rgba(47,74,16,.08), transparent 55%),
                radial-gradient(900px 420px at 0% 0%, rgba(154,123,69,.10), transparent 50%),
                #eef1ea;
            line-height:1.55;
        }
        .toolbar {
            position:sticky; top:0; z-index:10;
            display:flex; flex-wrap:wrap; gap:.5rem; align-items:center; justify-content:space-between;
            padding:.75rem 1rem; background:rgba(17,17,17,.94); color:#fff; backdrop-filter: blur(8px);
        }
        .toolbar a, .toolbar button {
            appearance:none; border:0; border-radius:.7rem; padding:.55rem .95rem;
            font:inherit; font-weight:700; cursor:pointer; text-decoration:none; color:#111; background:#fff;
        }
        .toolbar .ghost { background:transparent; color:#fff; border:1px solid rgba(255,255,255,.35); }
        .sheet {
            width:210mm; max-width:100%; margin:1.25rem auto; background:var(--paper);
            padding:12mm 13mm 14mm; box-shadow:var(--shadow); border-radius:1.1rem; overflow:hidden;
            position:relative;
        }
        .sheet::before {
            content:""; position:absolute; inset:0 0 auto 0; height:6px;
            background: linear-gradient(90deg, var(--brand), #C4A35A, var(--brand));
        }
        .hero {
            display:grid; grid-template-columns: 1.3fr .9fr; gap:1rem; align-items:stretch;
            margin: .4rem 0 1.1rem;
        }
        .brand-main { display:flex; align-items:center; gap:.85rem; }
        .brand-main img {
            width:58px; height:58px; border-radius:1rem; object-fit:cover;
            box-shadow:0 8px 20px rgba(47,74,16,.18);
        }
        .brand-main h1 { margin:0; font-size:1.85rem; color:var(--brand); letter-spacing:-.03em; }
        .eyebrow { margin:0; font-size:.78rem; letter-spacing:.08em; color:var(--muted); font-weight:700; }
        .customer-card {
            border:1px solid var(--line); border-radius:1rem; padding:1rem 1.05rem;
            background: linear-gradient(160deg, var(--wash), #fff 65%);
        }
        .customer-card .k { margin:0; font-size:.72rem; color:var(--muted); font-weight:700; }
        .customer-card .v { margin:.12rem 0 0; font-size:1.2rem; font-weight:800; }
        .customer-card .phone { direction:ltr; unicode-bidi:plaintext; font-variant-numeric:tabular-nums; }
        .meta { font-size:.9rem; color:var(--muted); }
        .meta strong { color:var(--ink); }
        .title { margin:.2rem 0 .35rem; font-size:1.45rem; font-weight:800; letter-spacing:-.02em; }
        .goal, .notes-card, .warn, .box {
            margin:0 0 .9rem; padding: .95rem 1.05rem; border-radius:1rem; border:1px solid var(--line);
            page-break-inside:avoid;
        }
        .goal { background: var(--brand-soft); border-color: color-mix(in srgb, var(--brand) 20%, var(--line)); }
        .notes-card {
            background: #fffdf7;
            border-style: dashed;
            border-color: #d6c7a3;
        }
        .notes-card h3, .box h3, .cal-head h3 { margin:0 0 .55rem; font-size:.78rem; color:var(--muted); font-weight:800; letter-spacing:.04em; }
        .notes-body { white-space:pre-wrap; font-size:1rem; font-weight:600; }
        .warn { background:#fff7ed; border-color:#fdba74; color:var(--warn); }
        .warn ul { margin:.35rem 0 0; padding-inline-start:1.1rem; }
        .grid-3 { display:grid; grid-template-columns:repeat(3,1fr); gap:.7rem; margin:0 0 1rem; }
        .stat {
            border:1px solid var(--line); border-radius:1rem; padding:.85rem 1rem;
            background:#fff; box-shadow: inset 0 1px 0 rgba(255,255,255,.8);
        }
        .stat .k { margin:0; font-size:.74rem; color:var(--muted); font-weight:700; }
        .stat .v { margin:.18rem 0 0; font-size:1.05rem; font-weight:800; }
        .blend {
            border:1px solid var(--line); border-radius:.9rem; padding:.85rem 1rem;
            margin-bottom:.65rem; background:linear-gradient(180deg,#fff,#fafaf7);
        }
        .blend h4 { margin:0 0 .2rem; color:var(--brand); font-size:1.02rem; }
        .blend .purpose { margin:0 0 .45rem; color:var(--muted); font-size:.9rem; }
        .chips { display:flex; flex-wrap:wrap; gap:.35rem; margin:.35rem 0 .5rem; }
        .chip {
            background:var(--brand-soft); border:1px solid color-mix(in srgb, var(--brand) 18%, var(--line));
            border-radius:.55rem; padding:.22rem .55rem; font-size:.84rem; font-weight:700; color:var(--brand);
        }
        .benefits-grid { display:grid; grid-template-columns:1fr 1fr; gap:.55rem; }
        .benefit-item {
            border:1px solid color-mix(in srgb, var(--brand) 18%, var(--line));
            background: linear-gradient(160deg, var(--brand-soft), #fff 72%);
            border-radius:.8rem; padding:.7rem .8rem; font-weight:700; font-size:.92rem;
        }
        .effect-row {
            display:grid; grid-template-columns: 7.5rem 1fr; gap:.65rem; padding:.55rem 0;
            border-bottom:1px dashed var(--line); align-items:start;
        }
        .effect-row:last-child { border-bottom:0; }
        .effect-phase {
            font-size:.78rem; font-weight:800; color:var(--brand);
            background:var(--brand-soft); border-radius:.55rem; padding:.28rem .45rem; text-align:center;
        }
        .prep-product { margin-bottom:1rem; }
        .prep-product h4 {
            margin:0 0 .55rem; font-size:1.02rem; color:var(--brand);
            padding-bottom:.35rem; border-bottom:1px solid var(--line);
        }
        .prep-grid { display:grid; grid-template-columns:1fr 1fr; gap:.55rem; }
        .prep-card {
            border:1px solid var(--line); border-radius:.85rem; padding:.75rem .85rem;
            background:linear-gradient(180deg,#fff,#fafaf7); min-height:100%;
        }
        .prep-card .num {
            display:inline-flex; align-items:center; justify-content:center;
            width:1.35rem; height:1.35rem; border-radius:999px; margin-left:.35rem;
            background:var(--brand); color:#FBF4E6; font-size:.72rem; font-weight:800;
        }
        .prep-card h5 { margin:0 0 .35rem; font-size:.95rem; display:flex; align-items:center; }
        .prep-card p { margin:0; font-size:.88rem; color:var(--ink); }
        @media (max-width:760px) {
            .benefits-grid, .prep-grid, .effect-row { grid-template-columns:1fr; }
        }
        table.doses { width:100%; border-collapse:separate; border-spacing:0; font-size:.9rem; overflow:hidden; border-radius:.8rem; }
        table.doses th, table.doses td { padding:.65rem .5rem; border-bottom:1px solid var(--line); text-align:right; }
        table.doses th { background:#f6f7f2; color:var(--muted); font-weight:700; font-size:.72rem; }
        table.doses tr:last-child td { border-bottom:0; }

        /* Calendar */
        .cal-wrap { margin: 1.1rem 0 0.4rem; }
        .cal-head {
            display:flex; align-items:flex-end; justify-content:space-between; gap:1rem; margin-bottom:.7rem;
        }
        .legend { display:flex; gap:.7rem; flex-wrap:wrap; font-size:.86rem; }
        .pill { display:inline-flex; align-items:center; gap:.35rem; font-weight:700; }
        .dot { width:.65rem; height:.65rem; border-radius:999px; display:inline-block; }
        .dot.use { background:var(--use); }
        .dot.rest { background:var(--rest); }
        .week {
            margin-bottom:1rem; page-break-inside:avoid;
            border:1px solid var(--line); border-radius:1.05rem; overflow:hidden; background:#fff;
        }
        .week-title {
            margin:0; padding:.65rem .9rem; font-size:.92rem; font-weight:800; color:var(--brand);
            background: linear-gradient(90deg, var(--brand-soft), #fff);
            border-bottom:1px solid var(--line);
        }
        .cal-grid {
            display:grid;
            grid-template-columns: repeat(7, 1fr);
            gap:0;
        }
        .cal-dow {
            text-align:center; font-size:.72rem; font-weight:800; color:var(--muted);
            padding:.45rem .2rem; background:#f7f8f3; border-bottom:1px solid var(--line);
        }
        .cal-cell {
            min-height:78px; padding:.45rem .4rem .5rem;
            border-left:1px solid var(--line); border-bottom:1px solid var(--line);
            position:relative;
        }
        .cal-cell:nth-child(7n) { border-left:0; }
        .cal-cell.empty { background:#fafafa; }
        .cal-cell.pad { background:#f3f4f0; }
        .cal-cell.take {
            background: linear-gradient(160deg, color-mix(in srgb, var(--use) 14%, white), #fff 70%);
        }
        .cal-cell.rest {
            background: linear-gradient(160deg, rgba(154,123,69,.14), #fff 70%);
        }
        .cal-num { font-size:.95rem; font-weight:800; line-height:1; }
        .cal-tag {
            display:inline-block; margin-top:.35rem; font-size:.68rem; font-weight:800;
            padding:.12rem .4rem; border-radius:.4rem;
        }
        .cal-cell.take .cal-tag { background: color-mix(in srgb, var(--use) 16%, white); color:var(--use); }
        .cal-cell.rest .cal-tag { background: rgba(154,123,69,.16); color:#6f5324; }
        .cal-dose { margin-top:.28rem; font-size:.72rem; color:var(--muted); font-weight:600; }

        .encourage {
            margin:1rem 0 0; padding:1rem 1.1rem; border-radius:1rem;
            background: linear-gradient(135deg, var(--brand), color-mix(in srgb, var(--brand) 70%, #0b1a08));
            color:#FBF4E6; font-weight:700; box-shadow: 0 12px 30px color-mix(in srgb, var(--brand) 28%, transparent);
        }
        .foot { margin-top:1.15rem; border-top:1px dashed var(--line); padding-top:1rem; color:var(--muted); font-size:.88rem; }
        .disclaimer { margin-top:.7rem; font-size:.78rem; color:var(--muted); }

        @media print {
            body { background:#fff; }
            .toolbar { display:none !important; }
            .sheet { margin:0; box-shadow:none; width:100%; padding:0; border-radius:0; }
            .cal-cell { min-height:64px; }
            @page { size: A4; margin:10mm; }
        }
        @media (max-width:760px) {
            .hero, .grid-3 { grid-template-columns:1fr; }
            .sheet { margin:.75rem; padding:1rem; border-radius:.9rem; }
            .cal-cell { min-height:64px; }
            .cal-dose { display:none; }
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
        <section class="hero">
            <div>
                <div class="brand-main">
                    <img src="{{ $logo }}" alt="سند">
                    <div>
                        <p class="eyebrow">عطارة · طب بديل</p>
                        <h1>سند</h1>
                        <div class="meta">خطة أعشاب شخصية</div>
                    </div>
                </div>
                <h2 class="title">{{ $coach['headline'] ?? 'خطتك من سند' }}</h2>
                <p class="meta">
                    البداية <strong>{{ \Carbon\Carbon::parse($schedule['start_date'])->locale('ar')->translatedFormat('l j F Y') }}</strong>
                    ·
                    الجرعة الأساسية <strong>{{ $fmt($schedule['dose_grams']) }} ج · {{ $schedule['timing'] }}</strong>
                </p>
            </div>
            <aside class="customer-card">
                <p class="k">الخطة باسم</p>
                <p class="v">{{ $customerName }}</p>
                <p class="k" style="margin-top:.55rem">رقم الموبايل</p>
                <p class="v phone">{{ $customerPhone }}</p>
                <p class="meta" style="margin-top:.45rem">طلب <strong>{{ $order->code }}</strong></p>
            </aside>
        </section>

        @if (!empty($coach['goal_summary']))
            <div class="goal"><strong>تحليل سريع:</strong> {{ $coach['goal_summary'] }}</div>
        @endif

        @if ($customerNotes !== '')
            <div class="notes-card">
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
            <div class="box">
                <h3>بخصوص تجربتك السابقة</h3>
                <div>{{ $coach['competitor_reply'] }}</div>
            </div>
        @endif

        <div class="grid-3">
            <div class="stat">
                <p class="k">إيقاع الدورة</p>
                <p class="v">{{ $schedule['take_days'] }} استخدام@if($schedule['rest_days'] > 0) + {{ $schedule['rest_days'] }} راحة@endif</p>
            </div>
            <div class="stat">
                <p class="k">أيام الاستخدام</p>
                <p class="v">{{ $schedule['total_take_days'] }} يوم</p>
            </div>
            <div class="stat">
                <p class="k">نهاية الكمية الأساسية</p>
                <p class="v">{{ \Carbon\Carbon::parse($schedule['end_date'])->locale('ar')->translatedFormat('j M Y') }}</p>
            </div>
        </div>

        @if (!empty($coach['product_doses']))
            <div class="box">
                <h3>جرعات المنتجات</h3>
                <table class="doses">
                    <thead>
                        <tr>
                            <th>المنتج</th>
                            <th>الكمية</th>
                            <th>الجرعة</th>
                            <th>الميعاد</th>
                            <th>الدورة</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($coach['product_doses'] as $dose)
                            <tr>
                                <td>
                                    <strong>{{ $dose['name'] }}</strong>
                                    @if (!empty($dose['note']))
                                        <div class="meta">{{ $dose['note'] }}</div>
                                    @endif
                                    @php
                                        $fromOffer = collect($plan['items'] ?? [])->first(
                                            fn ($item) => ($item['name'] ?? null) === ($dose['name'] ?? null) && ! empty($item['from_offer'])
                                        );
                                    @endphp
                                    @if (! empty($fromOffer['from_offer']))
                                        <div class="meta">من العرض: {{ $fromOffer['from_offer'] }}</div>
                                    @endif
                                </td>
                                <td>{{ $fmt($dose['grams_total']) }} ج</td>
                                <td>{{ $fmt($dose['dose_grams']) }} ج</td>
                                <td>{{ $dose['timing'] }}</td>
                                <td>{{ $dose['take_days'] }} / {{ $dose['rest_days'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if (!empty($coach['sexual_benefits']))
            <div class="box">
                <h3>الفوايد الجنسية اللي هتركّز عليها الخطة</h3>
                <div class="benefits-grid">
                    @foreach ($coach['sexual_benefits'] as $benefit)
                        <div class="benefit-item">{{ $benefit }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        @if (!empty($coach['expected_effects']))
            <div class="box">
                <h3>إيه اللي متوقع يظهر مع الانتظام</h3>
                @foreach ($coach['expected_effects'] as $effect)
                    <div class="effect-row">
                        <div class="effect-phase">{{ $effect['phase'] }}</div>
                        <div>{{ $effect['effect'] }}</div>
                    </div>
                @endforeach
            </div>
        @endif

        @if (!empty($coach['blends']))
            <div class="box">
                <h3>الخلطات</h3>
                @foreach ($coach['blends'] as $blend)
                    <div class="blend">
                        <h4>{{ $blend['title'] }}</h4>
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
                            <div>{{ $blend['how'] }}</div>
                        @endif
                        @if (!empty($blend['when']))
                            <div class="meta" style="margin-top:.35rem">الميعاد: {{ $blend['when'] }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        @if (!empty($coach['preparation_by_product']))
            <div class="box">
                <h3>طرق التحضير (٦+ لكل منتج)</h3>
                @foreach ($coach['preparation_by_product'] as $prep)
                    <div class="prep-product">
                        <h4>{{ $prep['product'] }} · {{ count($prep['methods']) }} طرق</h4>
                        <div class="prep-grid">
                            @foreach ($prep['methods'] as $i => $method)
                                <div class="prep-card">
                                    <h5><span class="num">{{ $i + 1 }}</span>{{ $method['title'] }}</h5>
                                    <p>{!! nl2br(e($method['body'])) !!}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @elseif (!empty($coach['usage_methods']))
            <div class="box">
                <h3>طرق التحضير</h3>
                <div class="prep-grid">
                    @foreach ($coach['usage_methods'] as $i => $method)
                        <div class="prep-card">
                            <h5><span class="num">{{ $i + 1 }}</span>{{ $method['title'] }}</h5>
                            <p>{!! nl2br(e($method['body'])) !!}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if (!empty($coach['tips']))
            <div class="box">
                <h3>نصائح سريعة</h3>
                <ul style="margin:0;padding-inline-start:1.1rem">
                    @foreach ($coach['tips'] as $tip)
                        <li>{{ $tip }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="cal-wrap">
            <div class="cal-head">
                <div>
                    <h3>تقويم الاستخدام</h3>
                    <div class="meta">كل خانة = يوم · أخضر استخدام · بني راحة</div>
                </div>
                <div class="legend">
                    <span class="pill"><span class="dot use"></span> استخدام</span>
                    <span class="pill"><span class="dot rest"></span> راحة</span>
                </div>
            </div>

            @foreach (($schedule['calendar_weeks'] ?? $schedule['weeks']) as $week)
                <section class="week">
                    <h2 class="week-title">{{ $week['title'] }}</h2>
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
                <div class="box" style="margin-top:.35rem">
                    <h3>تكملة التقويم</h3>
                    <div>
                        عرضنا أول {{ count($schedule['calendar_weeks']) }} أسابيع للوضوح.
                        نفس إيقاع الاستخدام/الراحة يتكرر لحد ما تخلّص الكمية حوالي
                        <strong>{{ \Carbon\Carbon::parse($schedule['end_date'])->locale('ar')->translatedFormat('j F Y') }}</strong>
                        (إجمالي تقريبي {{ $schedule['calendar_total_weeks'] }} أسبوع).
                    </div>
                </div>
            @endif
        </div>

        @if (!empty($coach['encouragement']))
            <p class="encourage">{{ $coach['encouragement'] }}</p>
        @endif

        <div class="foot">
            <div>سند · واتساب <strong dir="ltr">{{ $storePhone }}</strong> · خطة لـ <strong>{{ $customerName }}</strong> · <span dir="ltr">{{ $customerPhone }}</span></div>
            <p class="disclaimer">المحتوى للتوعية وتنظيم استخدام الأعشاب حسب الكمية المشتراة، ومش بديل لاستشارة طبية أو صيدلانية.</p>
        </div>
    </main>

    <script>document.title = @json($fileName);</script>
</body>
</html>
