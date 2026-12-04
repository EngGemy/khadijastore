<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">تحديث أسعار بالجملة</x-slot>
        <x-slot name="description">زوّد أو قلّل أسعار الأصناف بنسبة. السعر القديم بيتسجل في «السعر القديم» لو فاضي.</x-slot>

        {{ $this->form }}

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <x-filament::button wire:click="apply" color="warning" icon="heroicon-o-check"
                onclick="return confirm('متأكد من تطبيق التغيير على الأسعار؟')">
                طبّق التحديث
            </x-filament::button>
            <span class="text-sm text-gray-500">هيأثر على حوالي {{ number_format($this->previewCount()) }} صنف</span>
        </div>
    </x-filament::section>
</x-filament-panels::page>
