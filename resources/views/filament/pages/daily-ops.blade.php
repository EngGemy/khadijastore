<x-filament-panels::page>
    @php($p = $this->progress)
    <x-filament::section class="mb-6">
        <x-slot name="heading">تقدم اليوم</x-slot>
        <p class="text-3xl font-bold">{{ $p['done'] }} / {{ $p['total'] }}</p>
        <div class="mt-3 h-2 overflow-hidden rounded-full bg-gray-200 dark:bg-white/10">
            <div class="h-full rounded-full bg-primary-600" style="width: {{ $p['percent'] }}%"></div>
        </div>
        <p class="mt-2 text-sm text-gray-500">{{ $p['percent'] }}% من مهام التشغيل خلصت</p>
    </x-filament::section>

    <div class="grid gap-3">
        @foreach ($this->tasks as $task)
            <a href="{{ $task['url'] }}" class="flex items-center justify-between gap-3 rounded-xl border border-gray-200 px-4 py-3 transition hover:bg-gray-50 dark:border-white/10 dark:hover:bg-white/5">
                <div class="flex items-center gap-3">
                    <span @class([
                        'flex h-8 w-8 items-center justify-center rounded-full text-sm font-bold',
                        'bg-success-100 text-success-700' => $task['done'],
                        'bg-warning-100 text-warning-700' => ! $task['done'] && empty($task['info']),
                        'bg-gray-100 text-gray-600' => ! empty($task['info']),
                    ])>
                        {{ $task['done'] ? '✓' : $task['count'] }}
                    </span>
                    <div>
                        <div class="font-semibold">{{ $task['label'] }}</div>
                        @if (! $task['done'] && empty($task['info']))
                            <div class="text-xs text-warning-600">محتاج متابعة</div>
                        @endif
                    </div>
                </div>
                <span class="text-sm text-gray-500">{{ number_format($task['count']) }}</span>
            </a>
        @endforeach
    </div>
</x-filament-panels::page>
