<x-filament-panels::page>
    <div class="fi-sanad-report space-y-6">
        <x-filament::section class="fi-sanad-report-filters">
            <x-slot name="heading">الفترة</x-slot>
            <x-slot name="description">الربح محسوب من تكلفة المتغير × الكمية للطلبات المحتسبة.</x-slot>
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div class="min-w-0 flex-1">{{ $this->form }}</div>
                <x-filament::button wire:click="exportCsv" color="gray" size="sm" icon="heroicon-o-arrow-down-tray">
                    تصدير Excel / CSV
                </x-filament::button>
            </div>
        </x-filament::section>

        @php($s = $this->summary)
        <div class="fi-sanad-kpi-grid grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <div class="fi-sanad-kpi">
                <p class="fi-sanad-kpi-label">الطلبات المحتسبة</p>
                <p class="fi-sanad-kpi-value">{{ number_format($s['orders']) }}</p>
            </div>
            <div class="fi-sanad-kpi">
                <p class="fi-sanad-kpi-label">المبيعات</p>
                <p class="fi-sanad-kpi-value">{{ number_format($s['revenue']) }} ج</p>
            </div>
            <div class="fi-sanad-kpi">
                <p class="fi-sanad-kpi-label">التكلفة</p>
                <p class="fi-sanad-kpi-value">{{ number_format($s['cost']) }} ج</p>
            </div>
            <div class="fi-sanad-kpi {{ $s['profit'] >= 0 ? 'is-good' : 'is-bad' }}">
                <p class="fi-sanad-kpi-label">الربح</p>
                <p class="fi-sanad-kpi-value">{{ number_format($s['profit']) }} ج</p>
            </div>
            <div class="fi-sanad-kpi">
                <p class="fi-sanad-kpi-label">الهامش</p>
                <p class="fi-sanad-kpi-value">{{ $s['margin'] === null ? '—' : $s['margin'].'%' }}</p>
                @if ($s['missing_cost'] > 0)
                    <p class="fi-sanad-kpi-hint is-warn">{{ $s['missing_cost'] }} صنف بدون تكلفة</p>
                @endif
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-filament::section>
                <x-slot name="heading">حسب المنتج</x-slot>
                <div class="fi-sanad-table-wrap">
                    <table class="fi-sanad-table">
                        <thead>
                            <tr>
                                <th>المنتج</th>
                                <th>كمية</th>
                                <th>مبيعات</th>
                                <th>ربح</th>
                                <th>هامش</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->byProduct as $row)
                                <tr>
                                    <td>{{ $row->name }}</td>
                                    <td>{{ $row->qty }}</td>
                                    <td>{{ number_format($row->revenue) }} ج</td>
                                    <td>{{ number_format($row->profit) }} ج</td>
                                    <td>{{ $row->margin === null ? '—' : $row->margin.'%' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="is-empty">مفيش بيانات.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">أسباب الإلغاء / المرتجع</x-slot>
                <div class="fi-sanad-table-wrap">
                    <table class="fi-sanad-table">
                        <thead>
                            <tr>
                                <th>السبب</th>
                                <th>العدد</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->cancelReasons as $row)
                                <tr>
                                    <td>{{ $row->cancel_reason }}</td>
                                    <td>{{ $row->cnt }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="is-empty">مفيش أسباب مسجّلة في الفترة.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
