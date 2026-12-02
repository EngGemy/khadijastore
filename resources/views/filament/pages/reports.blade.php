<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">الفترة</x-slot>
            {{ $this->form }}
        </x-filament::section>

        @php($s = $this->summary)
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <x-filament::section>
                <x-slot name="heading">عدد الطلبات</x-slot>
                <p class="text-3xl font-bold tracking-tight">{{ number_format($s['orders']) }}</p>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">جديد: {{ number_format($s['new']) }} · ملغي/مرتجع: {{ number_format($s['cancelled']) }}</p>
            </x-filament::section>
            <x-filament::section>
                <x-slot name="heading">المبيعات المحتسبة</x-slot>
                <p class="text-3xl font-bold tracking-tight">{{ number_format($s['sales']) }} ج</p>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">متوسط السلة: {{ number_format($s['avg']) }} ج</p>
            </x-filament::section>
            <x-filament::section>
                <x-slot name="heading">نسبة الاستلام</x-slot>
                <p class="text-3xl font-bold tracking-tight">{{ $s['delivery_rate'] === null ? '—' : $s['delivery_rate'].'%' }}</p>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">من الطلبات اللي خلصت في الفترة</p>
            </x-filament::section>
        </div>

        <x-filament::section>
            <x-slot name="heading">حالة الكتالوج</x-slot>
            @php($c = $this->catalog)
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 text-sm">
                <div><span class="text-gray-500">منتجات نشطة</span><div class="text-lg font-semibold">{{ $c['products_active'] }}</div></div>
                <div><span class="text-gray-500">غير نشطة</span><div class="text-lg font-semibold">{{ $c['products_inactive'] }}</div></div>
                <div><span class="text-gray-500">عروض شغالة</span><div class="text-lg font-semibold">{{ $c['offers_live'] }}</div></div>
                <div><span class="text-gray-500">كل العروض</span><div class="text-lg font-semibold">{{ $c['offers_total'] }}</div></div>
                <div><span class="text-gray-500">بدون meta</span><div class="text-lg font-semibold">{{ $c['missing_meta'] }}</div></div>
                <div><span class="text-gray-500">بدون تكلفة</span><div class="text-lg font-semibold {{ ($c['missing_cost'] ?? 0) > 0 ? 'text-warning-600' : '' }}">{{ $c['missing_cost'] ?? 0 }}</div></div>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">حسب القناة</x-slot>
            <x-slot name="headerEnd">
                <x-filament::button wire:click="exportChannels" color="gray" size="sm" icon="heroicon-o-arrow-down-tray">CSV</x-filament::button>
            </x-slot>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-white/10 text-gray-500">
                            <th class="py-2 text-start font-medium">القناة</th>
                            <th class="py-2 text-start font-medium">الطلبات</th>
                            <th class="py-2 text-start font-medium">المبيعات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->byChannel as $row)
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <td class="py-2">{{ $row->channel }}</td>
                                <td class="py-2">{{ number_format($row->orders) }}</td>
                                <td class="py-2">{{ number_format($row->sales) }} ج</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-4 text-gray-500">مفيش بيانات في الفترة دي</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">حسب المحافظة</x-slot>
            <x-slot name="headerEnd">
                <x-filament::button wire:click="exportGovernorates" color="gray" size="sm" icon="heroicon-o-arrow-down-tray">CSV</x-filament::button>
            </x-slot>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-white/10 text-gray-500">
                            <th class="py-2 text-start font-medium">المحافظة</th>
                            <th class="py-2 text-start font-medium">الطلبات</th>
                            <th class="py-2 text-start font-medium">المبيعات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->byGovernorate as $row)
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <td class="py-2">{{ $row->name }}</td>
                                <td class="py-2">{{ number_format($row->orders) }}</td>
                                <td class="py-2">{{ number_format($row->sales) }} ج</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-4 text-gray-500">مفيش بيانات في الفترة دي</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">حسب المنتج / العرض</x-slot>
            <x-slot name="headerEnd">
                <div class="flex gap-2">
                    <x-filament::button wire:click="exportProducts" color="gray" size="sm" icon="heroicon-o-arrow-down-tray">CSV منتجات</x-filament::button>
                    <x-filament::button wire:click="exportOrders" color="primary" size="sm" icon="heroicon-o-arrow-down-tray">CSV طلبات</x-filament::button>
                </div>
            </x-slot>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-white/10 text-gray-500">
                            <th class="py-2 text-start font-medium">المنتج</th>
                            <th class="py-2 text-start font-medium">المتغير</th>
                            <th class="py-2 text-start font-medium">كمية</th>
                            <th class="py-2 text-start font-medium">إيراد</th>
                            <th class="py-2 text-start font-medium">هامش تقديري</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->byProduct as $row)
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <td class="py-2">
                                    {{ $row->product_name }}
                                    @if ($row->is_offer)
                                        <span class="ms-1 text-xs text-warning-600">عرض</span>
                                    @endif
                                </td>
                                <td class="py-2">{{ $row->variant_name }}</td>
                                <td class="py-2">{{ number_format($row->qty) }}</td>
                                <td class="py-2">{{ number_format($row->revenue) }} ج</td>
                                <td class="py-2">{{ $row->margin === null ? '—' : number_format($row->margin).' ج' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-4 text-gray-500">مفيش بيانات في الفترة دي</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">الهامش تقديري من تكلفة الجرام × وزن المتغير لما الاسم فيه «جرام» أو «كيلو».</p>
        </x-filament::section>
    </div>
</x-filament-panels::page>
