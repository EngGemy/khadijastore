<x-filament-panels::page>
    <div class="grid gap-6 xl:grid-cols-2">
        <x-filament::section heading="توقع الطلب (١٤ يوم)">
            @if ($forecast && ! empty($forecast['top']))
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b text-gray-500">
                                <th class="py-2 text-start">المنتج</th>
                                <th class="py-2 text-start">مبيع</th>
                                <th class="py-2 text-start">تقدير الأسبوع</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($forecast['top'] as $row)
                                <tr class="border-b border-gray-100 dark:border-white/5">
                                    <td class="py-2">{{ $row['product_name'] ?? '—' }}</td>
                                    <td class="py-2">{{ number_format($row['units'] ?? 0) }}</td>
                                    <td class="py-2 font-semibold">{{ number_format($row['next_week_est'] ?? 0) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-sm text-gray-500">لا بيانات طلب كافية بعد.</p>
            @endif
        </x-filament::section>

        <x-filament::section heading="اقتراح إعادة التوريد">
            @if ($reorder && ! empty($reorder['items']))
                <ul class="space-y-2 text-sm">
                    @foreach ($reorder['items'] as $item)
                        <li class="flex justify-between gap-2 rounded-lg bg-gray-50 px-3 py-2 dark:bg-white/5">
                            <span>{{ $item['product'] ?? '—' }}</span>
                            <span class="font-medium text-warning-600">مخزون {{ $item['stock'] ?? '؟' }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-sm text-gray-500">لا أصناف منخفضة حاليًا.</p>
            @endif
        </x-filament::section>

        <x-filament::section heading="حرارة الطلب بالمحافظات">
            @if ($govHeat && ! empty($govHeat['rows']))
                <ul class="space-y-2 text-sm">
                    @foreach ($govHeat['rows'] as $row)
                        <li class="flex justify-between">
                            <span>{{ $row['name'] }}</span>
                            <span class="font-semibold">{{ number_format($row['orders']) }} طلب</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-sm text-gray-500">لا طلبات في النافذة المحددة.</p>
            @endif
        </x-filament::section>

        <x-filament::section heading="تنبيهات المخزون الذكية">
            @if ($stockAlerts)
                <p class="mb-3 text-sm text-gray-600">دمج توقع الطلب مع المخزون المنخفض.</p>
                @include('filament.partials.smart-json', ['data' => $stockAlerts])
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>