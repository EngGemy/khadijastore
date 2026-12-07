<x-filament-panels::page>
    @php($summary = $this->summary)
    <div class="mb-6 grid gap-4 md:grid-cols-4">
        <x-filament::section>
            <div class="text-sm text-gray-500">إجمالي الميزات</div>
            <div class="text-2xl font-bold">{{ $summary['total'] }}</div>
        </x-filament::section>
        <x-filament::section>
            <div class="text-sm text-gray-500">لوحة التحكم</div>
            <div class="text-2xl font-bold">{{ $summary['admin'] }} <span class="text-sm font-normal text-gray-500">({{ number_format($summary['admin_hits']) }} استخدام)</span></div>
        </x-filament::section>
        <x-filament::section>
            <div class="text-sm text-gray-500">المتجر</div>
            <div class="text-2xl font-bold">{{ $summary['store'] }} <span class="text-sm font-normal text-gray-500">({{ number_format($summary['store_hits']) }} استخدام)</span></div>
        </x-filament::section>
        <x-filament::section>
            <div class="text-sm text-gray-500">النافذة</div>
            <div class="text-lg font-semibold">آخر ٣٠ يوم</div>
        </x-filament::section>
    </div>

    <x-filament::section heading="كتالوج الميزات ({{ $summary['total'] }})">
        <div class="grid gap-3 lg:grid-cols-2">
            @foreach ($this->features as $feature)
                <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs text-gray-400">#{{ $feature['id'] }}</span>
                                <span class="font-semibold">{{ $feature['title_ar'] }}</span>
                            </div>
                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $feature['description_ar'] }}</p>
                        </div>
                        <x-filament::badge :color="$feature['side'] === 'admin' ? 'info' : 'success'">
                            {{ $feature['side'] === 'admin' ? 'إدارة' : 'متجر' }}
                        </x-filament::badge>
                    </div>
                    <div class="mt-3 flex gap-4 text-xs text-gray-500">
                        <span>انطباعات: {{ number_format($feature['impressions_30d']) }}</span>
                        <span>إكمال: {{ number_format($feature['completions_30d']) }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-panels::page>