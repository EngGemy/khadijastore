<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">فحص ظهور المتجر في الإجابات</x-slot>
            <x-slot name="description">حالة الملفات والسياسات اللي بتخلّي ChatGPT وClaude وPerplexity وBing يقدروا يقروا المتجر ويذكروه.</x-slot>

            <ul class="divide-y divide-gray-100 dark:divide-white/10">
                @foreach ($this->checklist as $item)
                    <li class="flex flex-col gap-1 py-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex items-start gap-3">
                            <span @class([
                                'mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                                'bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-400' => $item['ok'],
                                'bg-warning-100 text-warning-700 dark:bg-warning-500/20 dark:text-warning-400' => ! $item['ok'],
                            ])>
                                {{ $item['ok'] ? '✓' : '!' }}
                            </span>
                            <div>
                                <div class="font-semibold text-gray-950 dark:text-white">{{ $item['label'] }}</div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">{{ $item['detail'] }}</div>
                            </div>
                        </div>
                        @if (! empty($item['url']))
                            <a href="{{ $item['url'] }}" target="_blank" rel="noopener" class="text-sm text-primary-600 underline ms-9 sm:ms-0" dir="ltr">
                                افتح
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-filament::section>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-filament::section>
                <x-slot name="heading">البوتات · آخر 30 يوم</x-slot>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-white/10 text-gray-500">
                                <th class="py-2 text-start font-medium">البوت</th>
                                <th class="py-2 text-start font-medium">الزيارات</th>
                                <th class="py-2 text-start font-medium">آخر ظهور</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->topBots as $row)
                                <tr class="border-b border-gray-100 dark:border-white/5">
                                    <td class="py-2">
                                        <div class="font-medium">{{ $row->label }}</div>
                                        <div class="text-xs text-gray-500" dir="ltr">{{ $row->bot }}</div>
                                    </td>
                                    <td class="py-2">{{ number_format($row->total) }}</td>
                                    <td class="py-2">{{ \Illuminate\Support\Carbon::parse($row->last_seen)->format('Y/m/d') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-4 text-gray-500">
                                        لسه مفيش زيارات. لما البوتات تزور السايت الحقيقي هتتسجّل هنا تلقائيًا.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">أكثر الصفحات زيارة من البوتات</x-slot>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-white/10 text-gray-500">
                                <th class="py-2 text-start font-medium">المسار</th>
                                <th class="py-2 text-start font-medium">الزيارات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->topPaths as $row)
                                <tr class="border-b border-gray-100 dark:border-white/5">
                                    <td class="py-2 font-mono text-xs" dir="ltr">{{ $row->path }}</td>
                                    <td class="py-2">{{ number_format($row->total) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="py-4 text-gray-500">مفيش مسارات متسجّلة بعد.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        </div>

        <x-filament::section>
            <x-slot name="heading">روابط سريعة</x-slot>
            <div class="flex flex-wrap gap-3">
                @foreach ($this->links as $link)
                    <a href="{{ $link['url'] }}" target="_blank" rel="noopener"
                       class="inline-flex items-center rounded-lg bg-gray-50 px-3 py-2 text-sm font-medium text-primary-700 ring-1 ring-gray-200 hover:bg-white dark:bg-white/5 dark:text-primary-400 dark:ring-white/10"
                       dir="ltr">
                        {{ $link['label'] }}
                    </a>
                @endforeach
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
