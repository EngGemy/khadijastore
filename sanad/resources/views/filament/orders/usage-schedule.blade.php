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
        'immunity', 'energy' => '#1F6A4D',
        'focus' => '#2E4F6A',
        default => '#3B5C2E',
    };
    $rhythm = $schedule['take_days'].($schedule['rest_days'] > 0 ? '+'.$schedule['rest_days'] : '');
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $customerName }} · {{ $order->code }} · خطة سند</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Amiri:wght@700&display=swap" rel="stylesheet">
    <style>
        :root {
            --ink: #2A3328;
            --muted: #6E776A;
            --line: #E6EBE0;
            --brand: {{ $accent }};
            --soft: color-mix(in srgb, {{ $accent }} 8%, #fff);
            --use: #2F6B3C;
            --rest: #9B7A43;
            --paper: #FFFDF8;
            --wash: #F4F6F1;
            --warn: #8A3D1E;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'IBM Plex Sans Arabic', Tahoma, sans-serif;
            color: var(--ink);
            background: #E8ECE3;
            font-size: 14px;
            line-height: 1.65;
            -webkit-font-smoothing: antialiased;
        }

        .toolbar {
            position: sticky; top: 0; z-index: 20;
            display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; justify-content: space-between;
            padding: .7rem 1rem; background: #1A2218; color: #fff;
        }
        .toolbar a, .toolbar button {
            appearance: none; border: 0; border-radius: .6rem; padding: .5rem .9rem;
            font: inherit; font-weight: 700; cursor: pointer; text-decoration: none;
            color: #1A2218; background: #fff;
        }
        .toolbar .ghost { background: transparent; color: #fff; border: 1px solid rgba(255,255,255,.3); }

        .sheet {
            width: 210mm; max-width: 100%;
            margin: 1rem auto 1.4rem;
            background: var(--paper);
            padding: 11mm 13mm 13mm;
            box-shadow: 0 8px 28px rgba(30,40,24,.07);
        }

        /* Identity */
        .identity {
            display: grid;
            grid-template-columns: 1.5fr .9fr;
            gap: 1.5rem;
            align-items: center;
            margin-bottom: 1.1rem;
        }
        .brand { display: flex; align-items: center; gap: .7rem; }
        .brand img { width: 46px; height: 46px; border-radius: 10px; object-fit: cover; }
        .brand h1 {
            margin: 0;
            font-family: Amiri, serif;
            font-size: 1.75rem; line-height: 1; color: var(--brand);
        }
        .brand .sub { margin: .12rem 0 0; color: var(--muted); font-size: .78rem; font-weight: 600; }
        .headline {
            margin: .7rem 0 .2rem;
            font-size: 1.22rem; font-weight: 700; line-height: 1.4;
        }
        .lede { margin: 0; color: var(--muted); font-size: .88rem; }
        .lede strong { color: var(--ink); }

        .patient {
            background: var(--soft);
            border-radius: 12px;
            padding: .85rem 1rem;
        }
        .patient .k { margin: 0; font-size: .68rem; color: var(--muted); font-weight: 700; }
        .patient .v { margin: .05rem 0 .4rem; font-size: 1.05rem; font-weight: 700; }
        .patient .phone { direction: ltr; unicode-bidi: plaintext; }
        .patient .code { margin: 0; font-size: .8rem; color: var(--muted); font-weight: 600; }

        .analysis {
            margin: 0 0 1rem;
            color: var(--muted);
            font-size: .92rem; font-weight: 600;
            line-height: 1.7;
        }
        .analysis b { color: var(--brand); font-weight: 700; }

        .note, .warn {
            margin: 0 0 .7rem;
            padding: .55rem .75rem;
            border-radius: 8px;
            font-size: .88rem;
        }
        .note { background: #FAF6EE; }
        .note b { color: var(--muted); font-size: .72rem; display: block; margin-bottom: .15rem; }
        .warn { background: #FFF6F0; color: var(--warn); }
        .warn ul { margin: .15rem 0 0; padding-inline-start: 1rem; }

        /* Daily ritual — the eye anchor */
        .ritual {
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 1rem;
            align-items: center;
            margin: 1rem 0 1.25rem;
            padding: 1.05rem 1.2rem;
            background: var(--brand);
            color: #F7F2E5;
            border-radius: 14px;
        }
        .ritual .label {
            font-size: .72rem; font-weight: 700; opacity: .8;
            padding: .35rem .55rem;
            border: 1px solid rgba(255,255,255,.28);
            border-radius: 999px;
            white-space: nowrap;
        }
        .ritual .main {
            margin: 0;
            font-size: 1.18rem; font-weight: 700; line-height: 1.45;
        }
        .ritual .main span { opacity: .88; font-weight: 600; font-size: .92rem; }

        /* Sections */
        .sec { margin: 0 0 1.4rem; }
        .sec > h2 {
            margin: 0 0 .75rem;
            font-size: .95rem; font-weight: 700;
            color: var(--brand);
            letter-spacing: .01em;
        }

        /* Doses */
        .doses { width: 100%; border-collapse: collapse; font-size: .88rem; }
        .doses th {
            text-align: right; font-size: .68rem; color: var(--muted); font-weight: 700;
            padding: .35rem .45rem .45rem; border-bottom: 2px solid var(--line);
        }
        .doses td {
            padding: .55rem .45rem; border-bottom: 1px solid var(--line); vertical-align: top;
        }
        .doses tr:last-child td { border-bottom: 0; }
        .doses .name { font-weight: 700; }
        .doses .sub { display: block; margin-top: .1rem; font-size: .75rem; color: var(--muted); font-weight: 500; }
        .doses .val { font-weight: 700; white-space: nowrap; font-variant-numeric: tabular-nums; }

        /* Benefits as chips */
        .chips {
            display: flex; flex-wrap: wrap; gap: .45rem;
        }
        .chip {
            background: var(--soft);
            color: var(--brand);
            border-radius: 999px;
            padding: .4rem .75rem;
            font-size: .82rem; font-weight: 700;
        }

        /* Horizontal path */
        .path {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(8.5rem, 1fr));
            gap: .55rem;
            margin-top: .15rem;
        }
        .step {
            position: relative;
            background: var(--wash);
            border-radius: 12px;
            padding: .75rem .8rem .8rem;
            min-height: 100%;
        }
        .step .phase {
            margin: 0 0 .35rem;
            font-size: .72rem; font-weight: 700; color: var(--brand);
        }
        .step .txt { margin: 0; font-size: .84rem; font-weight: 600; line-height: 1.5; }

        /* Blend */
        .blend {
            padding: .8rem 0;
            border-bottom: 1px solid var(--line);
        }
        .blend:first-of-type { padding-top: 0; }
        .blend:last-child { border-bottom: 0; padding-bottom: 0; }
        .blend h3 { margin: 0 0 .15rem; font-size: .95rem; font-weight: 700; }
        .blend .purpose { margin: 0 0 .4rem; color: var(--muted); font-size: .84rem; }
        .blend .ings { display: flex; flex-wrap: wrap; gap: .3rem; margin: 0 0 .4rem; }
        .blend .ings span {
            background: var(--soft); color: var(--brand);
            border-radius: 6px; padding: .15rem .45rem;
            font-size: .76rem; font-weight: 700;
        }
        .blend .how { margin: 0; font-size: .88rem; font-weight: 600; }
        .blend .when { margin: .25rem 0 0; font-size: .78rem; color: var(--muted); font-weight: 600; }

        /* Prep — airy two columns, low chrome */
        .prep-group { margin: 0 0 1.1rem; }
        .prep-group:last-child { margin-bottom: 0; }
        .prep-group > h3 {
            margin: 0 0 .55rem;
            font-size: .9rem; font-weight: 700;
            padding-bottom: .35rem;
            border-bottom: 1px dashed var(--line);
        }
        .prep-group > h3 em {
            font-style: normal; color: var(--muted); font-weight: 600; font-size: .75rem;
            margin-inline-start: .35rem;
        }
        .methods {
            display: grid;
            grid-template-columns: 1fr 1fr;
            column-gap: 1.25rem;
            row-gap: .55rem;
        }
        .method { display: grid; grid-template-columns: 1.4rem 1fr; gap: .45rem; }
        .method .n {
            width: 1.35rem; height: 1.35rem; border-radius: 50%;
            display: grid; place-items: center;
            background: var(--soft); color: var(--brand);
            font-size: .68rem; font-weight: 700;
            margin-top: .1rem;
        }
        .method h4 { margin: 0; font-size: .86rem; font-weight: 700; }
        .method p { margin: .12rem 0 0; font-size: .8rem; color: var(--muted); line-height: 1.55; }

        .tips {
            display: grid; grid-template-columns: 1fr 1fr; gap: .4rem .9rem;
            margin: 0; padding: 0; list-style: none;
        }
        .tips li {
            padding: .35rem 0;
            padding-inline-start: .85rem;
            position: relative;
            font-size: .86rem; font-weight: 600;
        }
        .tips li::before {
            content: "";
            position: absolute; right: 0; top: .7rem;
            width: .35rem; height: .35rem; border-radius: 50%;
            background: var(--brand);
        }

        /* Calendar */
        .legend {
            display: flex; gap: .9rem; margin: 0 0 .6rem;
            font-size: .78rem; font-weight: 700; color: var(--muted);
        }
        .legend i {
            display: inline-block; width: .5rem; height: .5rem;
            border-radius: 50%; margin-left: .28rem; vertical-align: middle;
        }
        .legend .use { background: var(--use); }
        .legend .rest { background: var(--rest); }

        .week { margin: 0 0 .7rem; page-break-inside: avoid; }
        .week h3 { margin: 0 0 .3rem; font-size: .78rem; font-weight: 700; color: var(--muted); }
        .cal {
            display: grid; grid-template-columns: repeat(7, 1fr);
            border: 1px solid var(--line); border-radius: 8px; overflow: hidden;
        }
        .dow {
            text-align: center; font-size: .62rem; font-weight: 700; color: var(--muted);
            padding: .3rem .1rem; background: var(--wash); border-bottom: 1px solid var(--line);
        }
        .day {
            min-height: 52px; padding: .3rem .25rem;
            border-left: 1px solid var(--line); border-bottom: 1px solid var(--line);
            background: #fff;
        }
        .day:nth-child(7n) { border-left: 0; }
        .day.pad, .day.empty { background: #F7F8F5; }
        .day.take { background: color-mix(in srgb, var(--use) 7%, #fff); }
        .day.rest { background: color-mix(in srgb, var(--rest) 8%, #fff); }
        .day .d { font-size: .82rem; font-weight: 700; line-height: 1; }
        .day .t { margin-top: .2rem; font-size: .6rem; font-weight: 700; color: var(--muted); }
        .day.take .t { color: var(--use); }
        .day.rest .t { color: #7A5E2A; }
        .day .g { margin-top: .08rem; font-size: .62rem; color: var(--muted); font-weight: 600; }
        .cal-note { margin: .25rem 0 0; font-size: .8rem; color: var(--muted); font-weight: 600; }

        .encourage {
            margin: 1rem 0 0;
            padding: .8rem 1rem;
            background: var(--soft);
            color: var(--brand);
            border-radius: 10px;
            font-weight: 700; font-size: .92rem;
        }
        .foot {
            margin-top: 1rem; padding-top: .75rem;
            border-top: 1px solid var(--line);
            font-size: .78rem; color: var(--muted);
        }
        .foot strong { color: var(--ink); }
        .disclaimer { margin: .3rem 0 0; font-size: .7rem; line-height: 1.5; }

        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .sheet { margin: 0; box-shadow: none; width: 100%; padding: 0; }
            .day { min-height: 44px; }
            .sec, .week, .step, .method, .blend { break-inside: avoid; }
            @page { size: A4; margin: 10mm; }
        }
        @media (max-width: 760px) {
            .identity, .methods, .tips, .ritual { grid-template-columns: 1fr; }
            .sheet { margin: .55rem; padding: 1rem; }
            .day .g { display: none; }
            .path { grid-template-columns: 1fr; }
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
        <header class="identity">
            <div>
                <div class="brand">
                    <img src="{{ $logo }}" alt="سند">
                    <div>
                        <h1>سند</h1>
                        <p class="sub">عطارة · خطة أعشاب شخصية</p>
                    </div>
                </div>
                <h2 class="headline">{{ $coach['headline'] ?? 'خطتك من سند' }}</h2>
                <p class="lede">
                    البداية <strong>{{ \Carbon\Carbon::parse($schedule['start_date'])->locale('ar')->translatedFormat('l j F Y') }}</strong>
                </p>
            </div>
            <aside class="patient">
                <p class="k">باسم</p>
                <p class="v">{{ $customerName }}</p>
                <p class="k">موبايل</p>
                <p class="v phone">{{ $customerPhone }}</p>
                <p class="code">طلب {{ $order->code }}</p>
            </aside>
        </header>

        @if (!empty($coach['goal_summary']))
            <p class="analysis"><b>تحليل · </b>{{ $coach['goal_summary'] }}</p>
        @endif

        @if ($customerNotes !== '')
            <div class="note"><b>ملاحظات مخصوصة</b>{{ $customerNotes }}</div>
        @endif

        @if (!empty($coach['warnings']))
            <div class="warn">
                <strong>تنبيه:</strong>
                <ul>
                    @foreach ($coach['warnings'] as $w)
                        <li>{{ $w }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (!empty($coach['competitor_reply']))
            <div class="note"><b>بخصوص تجربتك السابقة</b>{{ $coach['competitor_reply'] }}</div>
        @endif

        <section class="ritual" aria-label="الروتين اليومي">
            <div class="label">كل يوم</div>
            <p class="main">
                {{ $fmt($schedule['dose_grams']) }} جرام · {{ $schedule['timing'] }}
                <br><span>إيقاع {{ $rhythm }} · {{ $schedule['total_take_days'] }} يوم استخدام · حتى {{ \Carbon\Carbon::parse($schedule['end_date'])->locale('ar')->translatedFormat('j M Y') }}</span>
            </p>
        </section>

        @if (!empty($coach['product_doses']))
            <section class="sec">
                <h2>الجرعات حسب المنتج</h2>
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
                            @php
                                $fromOffer = collect($plan['items'] ?? [])->first(
                                    fn ($item) => ($item['name'] ?? null) === ($dose['name'] ?? null) && ! empty($item['from_offer'])
                                );
                            @endphp
                            <tr>
                                <td>
                                    <span class="name">{{ $dose['name'] }}</span>
                                    @if (!empty($dose['note']))
                                        <span class="sub">{{ $dose['note'] }}</span>
                                    @endif
                                    @if (! empty($fromOffer['from_offer']))
                                        <span class="sub">من العرض: {{ $fromOffer['from_offer'] }}</span>
                                    @endif
                                </td>
                                <td class="val">{{ $fmt($dose['grams_total']) }} ج</td>
                                <td class="val">{{ $fmt($dose['dose_grams']) }} ج</td>
                                <td>{{ $dose['timing'] }}</td>
                                <td class="val">{{ $dose['take_days'] }}/{{ $dose['rest_days'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif

        @if (!empty($coach['sexual_benefits']))
            <section class="sec">
                <h2>هتركّز على إيه</h2>
                <div class="chips">
                    @foreach ($coach['sexual_benefits'] as $benefit)
                        <span class="chip">{{ $benefit }}</span>
                    @endforeach
                </div>
            </section>
        @endif

        @if (!empty($coach['expected_effects']))
            <section class="sec">
                <h2>مسار الإحساس مع الانتظام</h2>
                <div class="path">
                    @foreach ($coach['expected_effects'] as $effect)
                        <div class="step">
                            <p class="phase">{{ $effect['phase'] }}</p>
                            <p class="txt">{{ $effect['effect'] }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if (!empty($coach['blends']))
            <section class="sec">
                <h2>الخلطات</h2>
                @foreach ($coach['blends'] as $blend)
                    <article class="blend">
                        <h3>{{ $blend['title'] }}</h3>
                        @if (!empty($blend['purpose']))
                            <p class="purpose">{{ $blend['purpose'] }}</p>
                        @endif
                        @if (!empty($blend['ingredients']))
                            <div class="ings">
                                @foreach ($blend['ingredients'] as $ing)
                                    <span>{{ $ing }}</span>
                                @endforeach
                            </div>
                        @endif
                        @if (!empty($blend['how']))
                            <p class="how">{{ $blend['how'] }}</p>
                        @endif
                        @if (!empty($blend['when']))
                            <p class="when">الميعاد: {{ $blend['when'] }}</p>
                        @endif
                    </article>
                @endforeach
            </section>
        @endif

        @if (!empty($coach['preparation_by_product']))
            <section class="sec">
                <h2>طرق التحضير</h2>
                @foreach ($coach['preparation_by_product'] as $prep)
                    <div class="prep-group">
                        <h3>{{ $prep['product'] }} <em>{{ count($prep['methods']) }} طرق</em></h3>
                        <div class="methods">
                            @foreach ($prep['methods'] as $i => $method)
                                <div class="method">
                                    <span class="n">{{ $i + 1 }}</span>
                                    <div>
                                        <h4>{{ $method['title'] }}</h4>
                                        <p>{!! nl2br(e($method['body'])) !!}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </section>
        @elseif (!empty($coach['usage_methods']))
            <section class="sec">
                <h2>طرق التحضير</h2>
                <div class="methods">
                    @foreach ($coach['usage_methods'] as $i => $method)
                        <div class="method">
                            <span class="n">{{ $i + 1 }}</span>
                            <div>
                                <h4>{{ $method['title'] }}</h4>
                                <p>{!! nl2br(e($method['body'])) !!}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if (!empty($coach['tips']))
            <section class="sec">
                <h2>نصائح سريعة</h2>
                <ul class="tips">
                    @foreach ($coach['tips'] as $tip)
                        <li>{{ $tip }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="sec">
            <h2>تقويم الاستخدام</h2>
            <div class="legend">
                <span><i class="use"></i>استخدام</span>
                <span><i class="rest"></i>راحة</span>
            </div>

            @foreach (($schedule['calendar_weeks'] ?? $schedule['weeks']) as $week)
                <div class="week">
                    <h3>{{ $week['title'] }}</h3>
                    <div class="cal">
                        @foreach ($weekdays as $dow)
                            <div class="dow">{{ $dow }}</div>
                        @endforeach
                        @foreach ($week['cells'] as $cell)
                            @if ($cell === null)
                                <div class="day pad"></div>
                            @elseif (($cell['type'] ?? '') === 'empty')
                                <div class="day empty">
                                    <div class="d" style="opacity:.3">{{ $cell['day_num'] }}</div>
                                </div>
                            @else
                                <div class="day {{ $cell['type'] }}">
                                    <div class="d">{{ $cell['day_num'] }}</div>
                                    <div class="t">{{ $cell['type'] === 'take' ? 'استخدام' : 'راحة' }}</div>
                                    @if ($cell['type'] === 'take' && $cell['dose'])
                                        <div class="g">{{ $fmt($cell['dose']) }} ج</div>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach

            @if (!empty($schedule['calendar_truncated']))
                <p class="cal-note">
                    أول {{ count($schedule['calendar_weeks']) }} أسابيع للوضوح، ونفس الإيقاع يتكرر حتى
                    <strong>{{ \Carbon\Carbon::parse($schedule['end_date'])->locale('ar')->translatedFormat('j F Y') }}</strong>
                    (حوالي {{ $schedule['calendar_total_weeks'] }} أسبوع).
                </p>
            @endif
        </section>

        @if (!empty($coach['encouragement']))
            <p class="encourage">{{ $coach['encouragement'] }}</p>
        @endif

        <footer class="foot">
            <div>سند · واتساب <strong dir="ltr">{{ $storePhone }}</strong> · خطة لـ <strong>{{ $customerName }}</strong> · <span dir="ltr">{{ $customerPhone }}</span></div>
            <p class="disclaimer">للتوعية وتنظيم استخدام الأعشاب حسب الكمية المشتراة، ومش بديل لاستشارة طبية أو صيدلانية.</p>
        </footer>
    </main>

    <script>document.title = @json($fileName);</script>
</body>
</html>
