<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">تصدير أرقام للحملات</x-slot>
        <x-slot name="description">CSV جاهز لواتساب أو رسائل — فلتر حسب الدرجة والمحافظة وتاريخ الاستلام.</x-slot>

        {{ $this->form }}

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <x-filament::button wire:click="export" icon="heroicon-o-arrow-down-tray">تصدير CSV</x-filament::button>
            <span class="text-sm text-gray-500">تقريبًا {{ number_format($this->previewCount) }} رقم</span>
        </div>
    </x-filament::section>
</x-filament-panels::page>
