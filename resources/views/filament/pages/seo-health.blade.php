<x-filament-panels::page>
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-filament::section>
            <x-slot name="heading">المنتجات</x-slot>
            <p class="text-3xl font-bold">{{ $this->summary['total'] }}</p>
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">سليمة</x-slot>
            <p class="text-3xl font-bold text-success-600">{{ $this->summary['healthy'] }}</p>
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">محتاجة شغل</x-slot>
            <p class="text-3xl font-bold text-warning-600">{{ $this->summary['needs_work'] }}</p>
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">ميتا ضعيف</x-slot>
            <p class="text-3xl font-bold text-danger-600">{{ $this->summary['meta_fixable'] }}</p>
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">متوسط الصحة</x-slot>
            <p class="text-3xl font-bold">{{ $this->summary['avg'] }}%</p>
            <p class="mt-1 text-xs text-gray-500">الذكاء الاصطناعي: {{ $this->summary['gemini'] ? 'شغال' : 'مطفّي' }}</p>
        </x-filament::section>
    </div>

    <x-filament::section class="mb-6">
        <x-slot name="heading">إزاي بنقيّم؟</x-slot>
        <ul class="list-disc space-y-1 pe-5 text-sm text-gray-600 dark:text-gray-300">
            <li>عنوان البحث بين 35 و 65 حرف — مش اسم المنتج وبس.</li>
            <li>وصف البحث بين 120 و 165 حرف وجملة مكتملة مش مقطوعة.</li>
            <li>صورة + فوائد أساسية. الفيديو والتكلفة تنبيهات أخف.</li>
            <li>زر «ظبّط العناوين الضعيفة» يعيد كتابة العنوان والوصف الضعيف ويحفظه فورًا.</li>
        </ul>
    </x-filament::section>

    @if ($this->lastFixLog)
        <x-filament::section class="mb-6">
            <x-slot name="heading">آخر تشغيل</x-slot>
            <div class="space-y-2 text-sm">
                @forelse ($this->lastFixLog as $row)
                    <div class="rounded-xl bg-gray-50 px-3 py-2 dark:bg-white/5">
                        <span class="font-semibold">{{ $row['name'] ?? '—' }}</span>
                        <span class="text-gray-500"> · {{ $row['source'] ?? '' }}{{ ! empty($row['changed']) ? ' · اتحدّث' : ' · بدون تغيير' }}</span>
                        @if (! empty($row['meta_title']))
                            <div class="mt-0.5 text-xs text-gray-600 dark:text-gray-300">{{ $row['meta_title'] }}</div>
                        @endif
                        @if (! empty($row['error']))
                            <div class="mt-0.5 text-xs text-danger-600">{{ $row['error'] }}</div>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-success-600">مفيش حاجة كانت محتاجة تظبيط.</p>
                @endforelse
            </div>
        </x-filament::section>
    @endif

    <x-filament::section>
        <x-slot name="heading">Checklist</x-slot>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10">
                        <th class="py-2 text-start font-medium">المنتج</th>
                        <th class="py-2 text-start font-medium">الصحة</th>
                        <th class="py-2 text-start font-medium">عنوان / وصف</th>
                        <th class="py-2 text-start font-medium">النواقص</th>
                        <th class="py-2 text-start font-medium">إجراء</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->rows as $row)
                        <tr class="border-b border-gray-100 dark:border-white/5 align-top">
                            <td class="py-3">
                                <a href="{{ $row->edit_url }}" class="font-semibold text-primary-600 hover:underline">{{ $row->product->name }}</a>
                                <div class="mt-1 max-w-xs text-xs text-gray-500 line-clamp-2">{{ $row->product->meta_title }}</div>
                            </td>
                            <td class="py-3 whitespace-nowrap">
                                <span class="font-bold {{ $row->score >= 85 ? 'text-success-600' : ($row->score >= 60 ? 'text-warning-600' : 'text-danger-600') }}">
                                    {{ $row->score }}%
                                </span>
                            </td>
                            <td class="py-3 whitespace-nowrap text-xs text-gray-500">
                                <div>T: {{ $row->title_len }}</div>
                                <div>D: {{ $row->desc_len }}</div>
                            </td>
                            <td class="py-3">
                                @if (count($row->issue_rows))
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($row->issue_rows as $issue)
                                            <span @class([
                                                'rounded-full px-2 py-0.5 text-xs',
                                                'bg-danger-100 text-danger-700 dark:bg-danger-400/20 dark:text-danger-300' => ($issue['severity'] ?? '') === 'critical',
                                                'bg-warning-100 text-warning-800 dark:bg-warning-400/20 dark:text-warning-200' => ($issue['severity'] ?? '') === 'major',
                                                'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-200' => ! in_array(($issue['severity'] ?? 'minor'), ['critical', 'major'], true),
                                            ])>{{ $issue['label'] }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-success-600">تمام</span>
                                @endif
                            </td>
                            <td class="py-3 whitespace-nowrap">
                                <div class="flex flex-col gap-1">
                                    <x-filament::button size="xs" color="warning" wire:click="fixOne({{ $row->product->id }})" wire:loading.attr="disabled">
                                        ظبّط
                                    </x-filament::button>
                                    <a href="{{ $row->edit_url }}" class="text-xs text-primary-600 hover:underline">تعديل</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
