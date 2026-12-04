<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">الأصناف المتتبَّعة</x-slot>
        <x-slot name="description">أصناف بتتابع مخزونها. عدّل الكمية أو زوّدها من هنا — كل حركة بتتسجل.</x-slot>
        {{ $this->table }}
    </x-filament::section>
</x-filament-panels::page>
