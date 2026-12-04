<x-filament-panels::page>
    @php($s = $this->summary)
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-filament::section><x-slot name="heading">المنتجات</x-slot><p class="text-3xl font-bold">{{ $s['total'] }}</p></x-filament::section>
        <x-filament::section><x-slot name="heading">سليمة</x-slot><p class="text-3xl font-bold text-success-600">{{ $s['healthy'] }}</p></x-filament::section>
        <x-filament::section><x-slot name="heading">محتاجة شغل</x-slot><p class="text-3xl font-bold text-warning-600">{{ $s['needs_work'] }}</p></x-filament::section>
        <x-filament::section><x-slot name="heading">متوسط الصحة</x-slot><p class="text-3xl font-bold">{{ $s['avg'] }}%</p></x-filament::section>
    </div>

    <x-filament::section>
        <x-slot name="heading">Checklist</x-slot>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10">
                        <th class="py-2 text-start font-medium">المنتج</th>
                        <th class="py-2 text-start font-medium">الصحة</th>
                        <th class="py-2 text-start font-medium">النواقص</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->rows as $row)
                        <tr class="border-b border-gray-100 dark:border-white/5">
                            <td class="py-2">
                                <a href="{{ $row->edit_url }}" class="font-semibold text-primary-600 hover:underline">{{ $row->product->name }}</a>
                            </td>
                            <td class="py-2">
                                <span class="font-bold {{ $row->score >= 85 ? 'text-success-600' : ($row->score >= 60 ? 'text-warning-600' : 'text-danger-600') }}">
                                    {{ $row->score }}%
                                </span>
                            </td>
                            <td class="py-2">
                                @if ($row->issues)
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($row->issues as $issue)
                                            <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs dark:bg-white/10">{{ $issue }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-success-600">تمام</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
