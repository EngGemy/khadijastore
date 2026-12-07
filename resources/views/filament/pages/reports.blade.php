<x-filament-panels::page>
    <div class="fi-sanad-report space-y-6">
        <x-filament::section class="fi-sanad-report-filters">
            <x-slot name="heading">الفترة</x-slot>
            <x-slot name="description">اختَر من وإلى أو استخدم اختصار جاهز، والتقرير بيتحدّث مباشرة.</x-slot>
            {{ $this->form }}
        </x-filament::section>

        @php($s = $this->summary)
        <div class="fi-sanad-kpi-grid grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <div class="fi-sanad-kpi">
                <p class="fi-sanad-kpi-label">عدد الطلبات</p>
                <p class="fi-sanad-kpi-value">{{ number_format($s['orders']) }}</p>
                <p class="fi-sanad-kpi-hint">جديد: {{ number_format($s['new']) }} · ملغي/مرتجع: {{ number_format($s['cancelled']) }}</p>
            </div>
            <div class="fi-sanad-kpi">
                <p class="fi-sanad-kpi-label">المبيعات المحتسبة</p>
                <p class="fi-sanad-kpi-value">{{ number_format($s['sales']) }} ج</p>
                <p class="fi-sanad-kpi-hint">متوسط السلة: {{ number_format($s['avg']) }} ج</p>
            </div>
            <div class="fi-sanad-kpi">
                <p class="fi-sanad-kpi-label">نسبة الاستلام</p>
                <p class="fi-sanad-kpi-value">{{ $s['delivery_rate'] === null ? '—' : $s['delivery_rate'].'%' }}</p>
                <p class="fi-sanad-kpi-hint">من الطلبات اللي خلصت في الفترة</p>
            </div>
        </div>

        <x-filament::section>
            <x-slot name="heading">حالة الكتالوج</x-slot>
            @php($c = $this->catalog)
            <div class="fi-sanad-mini-grid">
                <div class="fi-sanad-mini"><span>منتجات نشطة</span><strong>{{ $c['products_active'] }}</strong></div>
                <div class="fi-sanad-mini"><span>غير نشطة</span><strong>{{ $c['products_inactive'] }}</strong></div>
                <div class="fi-sanad-mini"><span>عروض شغالة</span><strong>{{ $c['offers_live'] }}</strong></div>
                <div class="fi-sanad-mini"><span>كل العروض</span><strong>{{ $c['offers_total'] }}</strong></div>
                <div class="fi-sanad-mini"><span>بدون meta</span><strong>{{ $c['missing_meta'] }}</strong></div>
                <div class="fi-sanad-mini {{ ($c['missing_cost'] ?? 0) > 0 ? 'is-warn' : '' }}"><span>بدون تكلفة</span><strong>{{ $c['missing_cost'] ?? 0 }}</strong></div>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">حسب القناة</x-slot>
            <x-slot name="headerEnd">
                <x-filament::button wire:click="exportChannels" color="gray" size="sm" icon="heroicon-o-arrow-down-tray">Excel / CSV</x-filament::button>
            </x-slot>
            <div class="fi-sanad-table-wrap">
                <table class="fi-sanad-table">
                    <thead>
                        <tr>
                            <th>القناة</th>
                            <th>الطلبات</th>
                            <th>المبيعات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->byChannel as $row)
                            <tr>
                                <td>{{ $row->channel }}</td>
                                <td>{{ number_format($row->orders) }}</td>
                                <td>{{ number_format($row->sales) }} ج</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="is-empty">مفيش بيانات في الفترة دي</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">حسب المحافظة</x-slot>
            <x-slot name="headerEnd">
                <x-filament::button wire:click="exportGovernorates" color="gray" size="sm" icon="heroicon-o-arrow-down-tray">Excel / CSV</x-filament::button>
            </x-slot>
            <div class="fi-sanad-table-wrap">
                <table class="fi-sanad-table">
                    <thead>
                        <tr>
                            <th>المحافظة</th>
                            <th>الطلبات</th>
                            <th>المبيعات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->byGovernorate as $row)
                            <tr>
                                <td>{{ $row->name }}</td>
                                <td>{{ number_format($row->orders) }}</td>
                                <td>{{ number_format($row->sales) }} ج</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="is-empty">مفيش بيانات في الفترة دي</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">حسب المنتج / العرض</x-slot>
            <x-slot name="headerEnd">
                <div class="flex flex-wrap gap-2">
                    <x-filament::button wire:click="exportProducts" color="gray" size="sm" icon="heroicon-o-arrow-down-tray">CSV منتجات</x-filament::button>
                    <x-filament::button wire:click="exportOrders" color="primary" size="sm" icon="heroicon-o-arrow-down-tray">CSV طلبات</x-filament::button>
                </div>
            </x-slot>
            <div class="fi-sanad-table-wrap">
                <table class="fi-sanad-table">
                    <thead>
                        <tr>
                            <th>المنتج</th>
                            <th>المتغير</th>
                            <th>كمية</th>
                            <th>إيراد</th>
                            <th>هامش تقديري</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->byProduct as $row)
                            <tr>
                                <td>
                                    {{ $row->product_name }}
                                    @if ($row->is_offer)
                                        <span class="fi-sanad-chip">عرض</span>
                                    @endif
                                </td>
                                <td>{{ $row->variant_name }}</td>
                                <td>{{ number_format($row->qty) }}</td>
                                <td>{{ number_format($row->revenue) }} ج</td>
                                <td>{{ $row->margin === null ? '—' : number_format($row->margin).' ج' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="is-empty">مفيش بيانات في الفترة دي</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">الهامش تقديري من تكلفة الجرام × وزن المتغير لما الاسم فيه «جرام» أو «كيلو».</p>
        </x-filament::section>
    </div>
</x-filament-panels::page>
