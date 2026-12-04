<x-filament-panels::page>
    <x-filament::section class="mb-6">
        <x-slot name="heading">الفترة</x-slot>
        {{ $this->form }}
    </x-filament::section>

    @php($s = $this->summary)
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-filament::section><x-slot name="heading">الطلبات المحتسبة</x-slot><p class="text-3xl font-bold">{{ number_format($s['orders']) }}</p></x-filament::section>
        <x-filament::section><x-slot name="heading">المبيعات</x-slot><p class="text-3xl font-bold">{{ number_format($s['revenue']) }} ج</p></x-filament::section>
        <x-filament::section><x-slot name="heading">التكلفة</x-slot><p class="text-3xl font-bold">{{ number_format($s['cost']) }} ج</p></x-filament::section>
        <x-filament::section><x-slot name="heading">الربح</x-slot><p class="text-3xl font-bold {{ $s['profit'] >= 0 ? 'text-success-600' : 'text-danger-600' }}">{{ number_format($s['profit']) }} ج</p></x-filament::section>
        <x-filament::section>
            <x-slot name="heading">الهامش</x-slot>
            <p class="text-3xl font-bold">{{ $s['margin'] === null ? '—' : $s['margin'].'%' }}</p>
            @if ($s['missing_cost'] > 0)
                <p class="mt-1 text-xs text-warning-600">{{ $s['missing_cost'] }} صنف بدون تكلفة</p>
            @endif
        </x-filament::section>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <x-filament::section>
            <x-slot name="heading">حسب المنتج</x-slot>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10">
                            <th class="py-2 text-start font-medium">المنتج</th>
                            <th class="py-2 text-start font-medium">كمية</th>
                            <th class="py-2 text-start font-medium">مبيعات</th>
                            <th class="py-2 text-start font-medium">ربح</th>
                            <th class="py-2 text-start font-medium">هامش</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->byProduct as $row)
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <td class="py-2">{{ $row->name }}</td>
                                <td class="py-2">{{ $row->qty }}</td>
                                <td class="py-2">{{ number_format($row->revenue) }} ج</td>
                                <td class="py-2">{{ number_format($row->profit) }} ج</td>
                                <td class="py-2">{{ $row->margin === null ? '—' : $row->margin.'%' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-4 text-gray-500">مفيش بيانات.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">أسباب الإلغاء / المرتجع</x-slot>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10">
                            <th class="py-2 text-start font-medium">السبب</th>
                            <th class="py-2 text-start font-medium">العدد</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->cancelReasons as $row)
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <td class="py-2">{{ $row->cancel_reason }}</td>
                                <td class="py-2">{{ $row->cnt }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="py-4 text-gray-500">مفيش أسباب مسجّلة في الفترة.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
