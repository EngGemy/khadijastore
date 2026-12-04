<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">نفس الموبايل خلال {{ $this->hours }} ساعة</x-slot>
        <x-slot name="description">لو العميل طلب أكتر من مرة بسرعة، راجع قبل ما تشحن عشان متبعتش مرتين.</x-slot>

        <div class="mb-4 flex gap-2">
            @foreach ([6 => '٦ ساعات', 24 => '٢٤ ساعة', 48 => '٤٨ ساعة', 72 => '٧٢ ساعة'] as $h => $label)
                <x-filament::button
                    wire:click="$set('hours', {{ $h }})"
                    size="sm"
                    :color="$this->hours === {{ $h }} ? 'primary' : 'gray'"
                >{{ $label }}</x-filament::button>
            @endforeach
        </div>

        <div class="space-y-4">
            @forelse ($this->groups as $group)
                <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-semibold" dir="ltr">{{ $group->phone }}</span>
                            <span class="ms-2 text-sm text-gray-500">{{ $group->count }} طلبات</span>
                        </div>
                    </div>
                    <ul class="space-y-2 text-sm">
                        @foreach ($group->orders as $order)
                            <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-gray-50 px-3 py-2 dark:bg-white/5">
                                <div>
                                    <a href="{{ $group->edit_urls[$order->code] }}" class="font-semibold text-primary-600 hover:underline">{{ $order->code }}</a>
                                    <span class="text-gray-500">· {{ $order->customer_name }} · {{ $order->status->getLabel() }} · {{ number_format($order->total) }} ج</span>
                                    <div class="text-xs text-gray-500">{{ $order->created_at?->format('Y-m-d H:i') }} · {{ $order->itemsSummary(2) }}</div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <p class="text-sm text-gray-500">مفيش تكرار في الفترة دي.</p>
            @endforelse
        </div>
    </x-filament::section>
</x-filament-panels::page>
