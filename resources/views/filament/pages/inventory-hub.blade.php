<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">الأصناف المتتبَّعة</x-slot>
        <x-slot name="description">أصناف بتتابع مخزونها. استخدم الأزرار فوق عشان تتبّع صنف أو تعدّل كمية. كل حركة بتتسجل في سجل المخزون.</x-slot>

        <div class="mb-4 flex flex-wrap gap-2">
            @foreach (['low' => 'منخفض / نفد', 'out' => 'نفد فقط', 'all' => 'الكل'] as $key => $label)
                <x-filament::button
                    wire:click="$set('filter', '{{ $key }}')"
                    size="sm"
                    color="{{ $this->filter === $key ? 'primary' : 'gray' }}"
                >
                    {{ $label }}
                </x-filament::button>
            @endforeach
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10">
                        <th class="py-2 text-start font-medium">المنتج</th>
                        <th class="py-2 text-start font-medium">المتبقي</th>
                        <th class="py-2 text-start font-medium">حد التنبيه</th>
                        <th class="py-2 text-start font-medium">السعر</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->variants as $variant)
                        @php
                            $color = $variant->isOutOfStock()
                                ? 'text-danger-600'
                                : ($variant->isLowStock() ? 'text-warning-600' : 'text-success-600');
                        @endphp
                        <tr class="border-b border-gray-100 dark:border-white/5" wire:key="inv-{{ $variant->id }}">
                            <td class="py-3">
                                <div class="font-semibold">{{ $variant->product?->name ?? '—' }}</div>
                                <div class="text-xs text-gray-500">{{ $variant->name }}</div>
                            </td>
                            <td class="py-3">
                                <span class="font-bold {{ $color }}">{{ $variant->stock }}</span>
                            </td>
                            <td class="py-3">{{ $variant->low_stock_threshold ?? 5 }}</td>
                            <td class="py-3">{{ money($variant->price) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-gray-500">
                                مفيش أصناف متتبَّعة في الفلتر ده.<br>
                                اضغط «تتبّع صنف» فوق عشان تبدأ تحدد كميات.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
