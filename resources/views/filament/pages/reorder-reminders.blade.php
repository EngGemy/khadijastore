<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">عملاء قرب معاد تجديدهم</x-slot>
        <x-slot name="description">محسوبة من تاريخ التسليم + جرعة الاستخدام على المنتج. ابعت تذكير واتساب بضغطة.</x-slot>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10">
                        <th class="py-2 text-start font-medium">العميل</th>
                        <th class="py-2 text-start font-medium">آخر طلب</th>
                        <th class="py-2 text-start font-medium">مدة تقديرية</th>
                        <th class="py-2 text-start font-medium">ميعاد التجديد</th>
                        <th class="py-2 text-start font-medium"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->rows as $row)
                        <tr class="border-b border-gray-100 dark:border-white/5">
                            <td class="py-2">
                                <a href="{{ $row->edit_url }}" class="font-semibold text-primary-600 hover:underline">{{ $row->order->customer_name }}</a>
                                <div class="text-xs text-gray-500">{{ $row->order->code }} · <span dir="ltr">{{ $row->order->phone }}</span></div>
                            </td>
                            <td class="py-2">{{ $row->order->delivered_at?->format('Y-m-d') }}</td>
                            <td class="py-2">{{ $row->days_supply }} يوم</td>
                            <td class="py-2">
                                <span class="{{ $row->due_at?->isPast() ? 'text-danger-600 font-semibold' : '' }}">
                                    {{ $row->due_at?->format('Y-m-d') }}
                                </span>
                            </td>
                            <td class="py-2">
                                <x-filament::button tag="a" href="{{ $row->wa_url }}" target="_blank" size="sm" color="success" icon="heroicon-o-chat-bubble-left-right">
                                    واتساب
                                </x-filament::button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-gray-500">مفيش تذكيرات مستحقة دلوقتي.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
