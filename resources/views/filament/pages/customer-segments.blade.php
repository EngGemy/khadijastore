<x-filament-panels::page>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5 mb-6">
        @foreach ($this->summary as $key => $card)
            <button
                type="button"
                wire:click="$set('segment', '{{ $key }}')"
                class="rounded-xl border p-4 text-start transition {{ $this->segment === $key ? 'border-primary-500 bg-primary-50 dark:bg-primary-500/10' : 'border-gray-200 dark:border-white/10' }}"
            >
                <div class="text-sm text-gray-500">{{ $card['label'] }}</div>
                <div class="text-2xl font-bold">{{ number_format($card['count']) }}</div>
                <div class="mt-1 text-xs text-gray-500">{{ $card['description'] }}</div>
            </button>
        @endforeach
    </div>

    <x-filament::section>
        <x-slot name="heading">{{ $this->summary[$this->segment]['label'] ?? 'الشريحة' }}</x-slot>
        <x-slot name="headerEnd">
            <x-filament::button wire:click="export" color="gray" size="sm" icon="heroicon-o-arrow-down-tray">CSV</x-filament::button>
        </x-slot>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10">
                        <th class="py-2 text-start font-medium">العميل</th>
                        <th class="py-2 text-start font-medium">الدرجة</th>
                        <th class="py-2 text-start font-medium">الطلبات</th>
                        <th class="py-2 text-start font-medium">آخر طلب</th>
                        <th class="py-2 text-start font-medium">إنفاق محتسب</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->customers as $c)
                        <tr class="border-b border-gray-100 dark:border-white/5">
                            <td class="py-2">
                                <a href="{{ $c->edit_url }}" class="font-semibold text-primary-600 hover:underline">{{ $c->name }}</a>
                                <div class="text-xs text-gray-500" dir="ltr">{{ $c->phone }}</div>
                            </td>
                            <td class="py-2">{{ $c->tierLabel() }}</td>
                            <td class="py-2">{{ $c->orders_count }}</td>
                            <td class="py-2">{{ $c->last_ordered_at?->diffForHumans() ?? '—' }}</td>
                            <td class="py-2">{{ number_format($c->spent) }} ج</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-gray-500">مفيش عملاء في الشريحة دي.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
