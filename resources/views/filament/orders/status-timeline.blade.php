@php
    /** @var \Illuminate\Support\Collection|\App\Models\OrderStatusLog[] $logs */
    $logs = $logs ?? collect();
@endphp

@if ($logs->isEmpty())
    <p class="text-sm text-gray-500">لسه مفيش سجل حالات.</p>
@else
    <ol class="space-y-3 border-s-2 border-gray-200 ps-4 dark:border-white/10">
        @foreach ($logs as $log)
            <li class="relative">
                <span class="absolute -start-[1.35rem] top-1.5 h-2.5 w-2.5 rounded-full bg-primary-600"></span>
                <div class="text-sm font-semibold">
                    {{ $log->fromLabel() }} → {{ $log->toLabel() }}
                </div>
                <div class="text-xs text-gray-500">
                    {{ $log->created_at?->translatedFormat('Y/m/d · h:i A') }}
                    @if ($log->user) · {{ $log->user->name }} @endif
                    @if (filled($log->note)) · {{ $log->note }} @endif
                </div>
            </li>
        @endforeach
    </ol>
@endif
