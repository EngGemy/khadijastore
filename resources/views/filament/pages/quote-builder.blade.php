<x-filament-panels::page>
    @vite(['resources/js/quote.js'])

    @php
        $q = $this->quote();
        $money = fn ($n) => number_format((int) $n).' ج';
    @endphp

    {{ $this->form }}

    @if (empty($q['rows']))
        <x-filament::section>
            <p class="text-sm text-gray-500">ضيف أصناف عشان يظهر عرض السعر.</p>
        </x-filament::section>
    @else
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
                <div><div class="text-gray-500">الإجمالي بعد الخصم</div><div class="font-bold">{{ $money($q['total']) }}</div></div>
                <div><div class="text-gray-500">إجمالي التكلفة</div><div class="font-bold">{{ $q['total_cost'] !== null ? $money($q['total_cost']) : '—' }}</div></div>
                <div><div class="text-gray-500">الصافي (الربح بعد الخصم)</div><div class="font-bold text-success-600">{{ $q['profit'] !== null ? $money($q['profit']) : '—' }}</div></div>
                <div><div class="text-gray-500">هامش الربح</div><div class="font-bold">{{ $q['margin'] !== null ? $q['margin'].'%' : '—' }}</div></div>
            </div>

            @if ($q['missing_cost'] || $q['missing_price'])
                <div class="mt-3 text-sm text-warning-600">
                    @if ($q['missing_cost']) {{ $q['missing_cost'] }} صنف من غير تكلفة، الربح مش هيتحسب لحد ما تحطها من المنتج. @endif
                    @if ($q['missing_price']) {{ $q['missing_price'] }} صنف سعره صفر. @endif
                </div>
            @endif
        </x-filament::section>

        {{-- ACTIONS --}}
        <div class="flex flex-wrap gap-2"
             x-data="{ copied: false, busy: false }">
            <x-filament::button color="gray" icon="heroicon-o-clipboard-document"
                x-on:click="navigator.clipboard.writeText($refs.waText.value); copied = true; setTimeout(() => copied = false, 1500)">
                <span x-show="!copied">نسخ النص للواتساب</span>
                <span x-show="copied" x-cloak>اتنسخ ✓</span>
            </x-filament::button>

            <x-filament::button icon="heroicon-o-photo"
                x-bind:disabled="busy"
                x-on:click="busy = true; window.sanadQuoteImage($refs.card, 'عرض-سعر-{{ now()->format('Y-m-d-His') }}.png').finally(() => busy = false)">
                صورة العرض (PNG)
            </x-filament::button>

            <x-filament::button color="gray" icon="heroicon-o-printer" x-on:click="window.print()">
                طباعة
            </x-filament::button>

            <textarea x-ref="waText" class="hidden">{{ $this->whatsappText() }}</textarea>
        </div>

        {{-- CUSTOMER PREVIEW: this exact card is what gets exported as an image. No cost or profit here. --}}
        <div class="flex justify-center">
            <div x-ref="card" dir="rtl"
                 style="width: 560px; background: #ffffff; color: #1f2a0a; font-family: 'IBM Plex Sans Arabic', Tahoma, sans-serif; border-radius: 16px; overflow: hidden; border: 1px solid #e7e2d3;">
                <div style="background: #2C4702; color: #ffffff; padding: 22px 26px; display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <div style="font-size: 22px; font-weight: 700; color: #D9A441;">{{ $q['store'] }}</div>
                        <div style="font-size: 13px; opacity: .85; margin-top: 2px;">عرض سعر</div>
                    </div>
                    <div style="text-align: left; font-size: 12px; opacity: .9;" dir="ltr">{{ $q['date'] }}</div>
                </div>

                <div style="padding: 18px 26px 6px; font-size: 14px;">
                    @if ($q['customer'] !== '')
                        <div>للأستاذ/ة <strong>{{ $q['customer'] }}</strong></div>
                    @endif
                </div>

                <div style="padding: 6px 26px 0;">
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

                <div style="padding: 14px 26px 22px; font-size: 14px;">
                    <div style="display: flex; justify-content: space-between; padding: 4px 0; color: #6b6a5a;">
                        <span>الإجمالي قبل الخصم</span><span>{{ $money($q['subtotal']) }}</span>
                    </div>
                    @if ($q['discount'] > 0)
                        <div style="display: flex; justify-content: space-between; padding: 4px 0; color: #8B2E1F;">
                            <span>{{ $q['discount_label'] }}</span><span>-{{ $money($q['discount']) }}</span>
                        </div>
                    @endif
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; background: #2C4702; color: #ffffff; border-radius: 10px; padding: 14px 16px;">
                        <span style="font-size: 16px; font-weight: 600;">الإجمالي</span>
                        <span style="font-size: 22px; font-weight: 800; color: #D9A441;">{{ $money($q['total']) }}</span>
                    </div>
                    @if ($q['saved'] > 0)
                        <div style="margin-top: 8px; text-align: center; font-size: 13px; font-weight: 600; color: #2C4702;">وفّرت {{ $money($q['saved']) }}</div>
                    @endif
                    @if ($q['phone'] !== '')
                        <div style="margin-top: 14px; text-align: center; font-size: 12px; color: #6b6a5a;">
                            للطلب والاستفسار: <span dir="ltr">{{ $q['phone'] }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
