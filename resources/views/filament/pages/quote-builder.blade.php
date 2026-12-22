<x-filament-panels::page class="fi-sanad-quote-page">
    @vite(['resources/js/quote.js'])

    @php
        $q = $this->quote();
        $money = fn ($n) => number_format((int) $n).' ج';
        $study = $q['study'];
        $marginWidth = $q['margin'] !== null ? max(4, min(100, (float) $q['margin'])) : 0;
    @endphp

    <div class="quote-admin-only">
        @include('filament.partials.ginseng-quick-picks', ['mode' => 'quote'])
        {{ $this->form }}
    </div>

    @if (empty($q['rows']))
        <x-filament::section>
            <div class="fi-sanad-quote-empty">
                <strong>لسه مفيش عرض</strong>
                <p>ضيف أصناف من فوق، وبعدين هيظهر جدول الجرعات ودراسة العرض وكارت العميل.</p>
            </div>
        </x-filament::section>
    @else
        {{-- INTERNAL STUDY --}}
        <x-filament::section heading="دراسة عرض السعر (للتاجر بس)" icon="heroicon-o-chart-bar" compact>
            <div class="fi-sanad-study">
                <div class="fi-sanad-study-score is-{{ $study['ready'] ? 'ok' : 'warn' }}">
                    <span>درجة الجاهزية</span>
                    <strong>{{ $study['score'] }}</strong>
                    <em>{{ $study['grade'] }}</em>
                </div>
                <div class="fi-sanad-study-meter">
                    <div class="fi-sanad-study-meter-head">
                        <span>هامش الربح بعد الخصم</span>
                        <b>{{ $q['margin'] !== null ? $q['margin'].'%' : '—' }}</b>
                    </div>
                    <div class="fi-sanad-meter" aria-hidden="true">
                        <i style="width: {{ $marginWidth }}%"></i>
                    </div>
                    <p>الرقم ده داخلي ومش بيظهر على كارت العميل.</p>
                </div>
            </div>

            <div class="fi-sanad-study-findings">
                @foreach ($study['findings'] as $finding)
                    <article class="is-{{ $finding['tone'] }}">
                        <strong>{{ $finding['title'] }}</strong>
                        <p>{{ $finding['detail'] }}</p>
                    </article>
                @endforeach
            </div>

            @if ($study['recommendations'] !== [])
                <ul class="fi-sanad-study-recs">
                    @foreach ($study['recommendations'] as $rec)
                        <li>{{ $rec }}</li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>

        {{-- INTERNAL: cost & profit. Never shown to the customer. --}}
        <x-filament::section heading="للتاجر بس (التكلفة والربح)" icon="heroicon-o-lock-closed" compact>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-right">
                    <thead class="text-gray-500 border-b">
                        <tr>
                            <th class="py-2 px-2">المنتج</th>
                            <th class="py-2 px-2">الاختيار</th>
                            <th class="py-2 px-2">الكمية</th>
                            <th class="py-2 px-2">سعر البيع</th>
                            <th class="py-2 px-2">إجمالي البيع</th>
                            <th class="py-2 px-2">إجمالي التكلفة</th>
                            <th class="py-2 px-2">الربح</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($q['rows'] as $r)
                            <tr class="border-b last:border-0">
                                <td class="py-2 px-2 font-medium">{{ $r['name'] }}</td>
                                <td class="py-2 px-2">{{ $r['variant'] }}</td>
                                <td class="py-2 px-2">{{ $r['qty_label'] }}</td>
                                <td class="py-2 px-2">{{ $r['unit_label'] }}</td>
                                <td class="py-2 px-2">{{ $money($r['line']) }}</td>
                                <td class="py-2 px-2">
                                    @if ($r['has_cost'])
                                        {{ $money($r['line_cost']) }}
                                    @else
                                        <span class="text-warning-600">ناقص تكلفة</span>
                                    @endif
                                </td>
                                <td class="py-2 px-2 font-semibold">
                                    @if ($r['has_cost'])
                                        {{ $money($r['line'] - $r['line_cost']) }}
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4 grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
                <div><div class="text-gray-500">بعد الخصم</div><div class="font-bold">{{ $money($q['after_discount']) }}</div></div>
                <div><div class="text-gray-500">إجمالي التكلفة</div><div class="font-bold">{{ $q['total_cost'] !== null ? $money($q['total_cost']) : '—' }}</div></div>
                <div><div class="text-gray-500">الصافي (الربح بعد الخصم)</div><div class="font-bold text-success-600">{{ $q['profit'] !== null ? $money($q['profit']) : '—' }}</div></div>
                <div><div class="text-gray-500">هامش الربح</div><div class="font-bold">{{ $q['margin'] !== null ? $q['margin'].'%' : '—' }}</div></div>
            </div>
        </x-filament::section>

        {{-- ACTIONS --}}
        <div class="quote-admin-only flex flex-wrap gap-2"
             x-data="{ copied: false, busy: false }">
            <x-filament::button color="gray" icon="heroicon-o-clipboard-document"
                x-on:click="navigator.clipboard.writeText($refs.waText.value); copied = true; setTimeout(() => copied = false, 1500)">
                <span x-show="!copied">نسخ النص للواتساب</span>
                <span x-show="copied" x-cloak>اتنسخ ✓</span>
            </x-filament::button>

            <x-filament::button icon="heroicon-o-photo"
                x-bind:disabled="busy"
                x-on:click="busy = true; window.sanadQuoteImage($refs.card, 'عرض-سعر-{{ $q['code'] }}.png').finally(() => busy = false)">
                صورة العرض (PNG)
            </x-filament::button>

            <x-filament::button color="gray" icon="heroicon-o-printer" x-on:click="window.print()">
                طباعة كارت العميل
            </x-filament::button>

            <textarea x-ref="waText" class="hidden">{{ $this->whatsappText() }}</textarea>
        </div>

        {{-- CUSTOMER PREVIEW --}}
        <div class="flex justify-center">
            <div x-ref="card" class="quote-customer-card" dir="rtl"
                 style="width: 720px; max-width: 100%; background: #ffffff; color: #1f2a0a; font-family: 'IBM Plex Sans Arabic', Tahoma, sans-serif; border-radius: 18px; overflow: hidden; border: 1px solid #e7e2d3;">
                <div style="background: linear-gradient(135deg, #2C4702, #24380c); color: #ffffff; padding: 22px 26px; display: flex; align-items: flex-start; justify-content: space-between; gap: 16px;">
                    <div>
                        <div style="font-size: 22px; font-weight: 800; color: #D9A441;">{{ $q['store'] }}</div>
                        <div style="font-size: 13px; opacity: .9; margin-top: 2px;">عرض سعر · نسخة العميل</div>
                    </div>
                    <div style="text-align: left; font-size: 12px; opacity: .92;" dir="ltr">
                        <div style="font-weight: 700; letter-spacing: .04em;">{{ $q['code'] }}</div>
                        <div>{{ $q['date'] }}</div>
                        <div>صالح حتى {{ $q['valid_until'] }}</div>
                    </div>
                </div>

                <div style="padding: 16px 26px 8px; font-size: 14px;">
                    @if ($q['customer'] !== '' || $q['customer_phone'] !== '')
                        <div>
                            @if ($q['customer'] !== '')
                                للأستاذ/ة <strong>{{ $q['customer'] }}</strong>
                            @endif
                            @if ($q['customer_phone'] !== '')
                                <span style="color:#6b6a5a;"> · <span dir="ltr">{{ $q['customer_phone'] }}</span></span>
                            @endif
                        </div>
                    @endif
                    <div style="margin-top: 6px; color:#6b6a5a; font-size: 12px;">{{ $q['item_count'] }} صنف · صلاحية {{ $q['valid_days'] }} يوم</div>
                </div>

                @if ($q['is_diabetic'])
                    <div style="margin: 8px 26px 0; padding: 12px 14px; border-radius: 12px; background: #fff4e5; color: #8a3d1e; font-size: 13px; line-height: 1.7; border: 1px solid #f0d2a8;">
                        <strong>تنبيه لمريض السكر:</strong>
                        راجع الطبيب قبل الاستخدام، وراقب مستوى السكر. الجرعات هنا عامة ومش بديل عن العلاج أو أدوية السكر.
                    </div>
                @endif

                <div style="padding: 10px 26px 0;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
                        <thead>
                            <tr style="color: #6b6a5a; border-bottom: 1px solid #e7e2d3;">
                                <th style="text-align: right; padding: 8px 4px; font-weight: 600;">الصنف</th>
                                <th style="text-align: center; padding: 8px 4px; font-weight: 600;">الكمية</th>
                                <th style="text-align: left; padding: 8px 4px; font-weight: 600;">السعر</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($q['rows'] as $r)
                                <tr style="border-bottom: 1px solid #f1eee3;">
                                    <td style="padding: 10px 4px;">
                                        <div style="font-weight: 600;">{{ $r['name'] }}</div>
                                        <div style="font-size: 12px; color: #6b6a5a;">
                                            @unless ($r['is_gram']) {{ $r['variant'] }} · @endunless
                                            @if (! $r['no_price'])
                                                @if ($r['unit_old_label'])<span style="text-decoration: line-through; opacity: .7;">{{ $r['unit_old_label'] }}</span> @endif
                                                {{ $r['unit_label'] }}
                                            @endif
                                        </div>
                                    </td>
                                    <td style="padding: 10px 4px; text-align: center; white-space: nowrap;">{{ $r['qty_label'] }}</td>
                                    <td style="padding: 10px 4px; text-align: left; font-weight: 600; white-space: nowrap;">
                                        {{ $r['no_price'] ? 'يتفق عليه' : $money($r['line']) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($q['include_doses'] && $q['doses'] !== [])
                    <div style="padding: 16px 26px 0;">
                        <div style="font-size: 15px; font-weight: 800; color: #2C4702; margin-bottom: 8px;">جدول الجرعات</div>
                        <table style="width: 100%; border-collapse: collapse; font-size: 12.5px;">
                            <thead>
                                <tr style="color: #6b6a5a; background: #f7f4ea;">
                                    <th style="text-align: right; padding: 8px 6px; font-weight: 700;">المنتج</th>
                                    <th style="text-align: right; padding: 8px 6px; font-weight: 700;">الكمية</th>
                                    <th style="text-align: right; padding: 8px 6px; font-weight: 700;">الجرعة</th>
                                    <th style="text-align: right; padding: 8px 6px; font-weight: 700;">الميعاد</th>
                                    <th style="text-align: right; padding: 8px 6px; font-weight: 700;">التغطية</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($q['doses'] as $d)
                                    <tr style="border-bottom: 1px solid #f1eee3; vertical-align: top;">
                                        <td style="padding: 9px 6px;">
                                            <div style="font-weight: 700;">{{ $d['name'] }}</div>
                                            <div style="color:#6b6a5a; margin-top: 2px;">{{ $d['cycle_label'] }}</div>
                                        </td>
                                        <td style="padding: 9px 6px; white-space: nowrap;">{{ $d['grams_label'] }}</td>
                                        <td style="padding: 9px 6px;">{{ $d['dose_label'] }}</td>
                                        <td style="padding: 9px 6px;">{{ $d['timing'] }}</td>
                                        <td style="padding: 9px 6px;">{{ $d['coverage_label'] }}</td>
                                    </tr>
                                    <tr>
                                        <td colspan="5" style="padding: 0 6px 10px; color:#6b6a5a; font-size: 12px; line-height: 1.6;">{{ $d['note'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <p style="margin: 8px 0 0; font-size: 11.5px; color:#6b6a5a; line-height: 1.7;">الجدول للتوضيح حسب بيانات المنتج، ومش تشخيص أو وصفة علاجية.</p>
                    </div>
                @endif

                <div style="padding: 14px 26px 22px; font-size: 14px;">
                    <div style="display: flex; justify-content: space-between; padding: 4px 0; color: #6b6a5a;">
                        <span>الإجمالي قبل الخصم</span><span>{{ $money($q['subtotal']) }}</span>
                    </div>
                    @if ($q['discount'] > 0)
                        <div style="display: flex; justify-content: space-between; padding: 4px 0; color: #8B2E1F;">
                            <span>{{ $q['discount_label'] }}</span><span>-{{ $money($q['discount']) }}</span>
                        </div>
                    @endif
                    @if ($q['shipping'] !== null)
                        <div style="display: flex; justify-content: space-between; padding: 4px 0; color: #6b6a5a;">
                            <span>الشحن</span><span>{{ $q['shipping'] > 0 ? $money($q['shipping']) : 'مجاني' }}</span>
                        </div>
                    @endif
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; background: #2C4702; color: #ffffff; border-radius: 10px; padding: 14px 16px;">
                        <span style="font-size: 16px; font-weight: 600;">الإجمالي</span>
                        <span style="font-size: 22px; font-weight: 800; color: #D9A441;">{{ $money($q['total']) }}</span>
                    </div>
                    <div style="margin-top: 8px; text-align: center; font-size: 12px; color: #6b6a5a;">{{ $q['total_words'] }}</div>
                    @if ($q['saved'] > 0)
                        <div style="margin-top: 8px; text-align: center; font-size: 13px; font-weight: 600; color: #2C4702;">وفّرت {{ $money($q['saved']) }}</div>
                    @endif
                    @if ($q['customer_note'] !== '')
                        <div style="margin-top: 12px; padding: 10px 12px; border-radius: 10px; background: #f7f4ea; font-size: 13px; line-height: 1.7;">
                            ملاحظة: {{ $q['customer_note'] }}
                        </div>
                    @endif
                    @if ($q['phone'] !== '')
                        <div style="margin-top: 14px; text-align: center; font-size: 12px; color: #6b6a5a;">
                            للطلب والاستفسار: <span dir="ltr">{{ $q['phone'] }}</span>
                        </div>
                    @endif
                    <div style="margin-top: 10px; text-align: center; font-size: 11px; color: #8a8778;">
                        العرض ساري حتى {{ $q['valid_until'] }} · الدفع عند الاستلام حسب الاتفاق
                    </div>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
