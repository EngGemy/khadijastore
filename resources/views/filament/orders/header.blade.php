@php
    /** @var \App\Models\Order|null $order */
    $order = $order ?? (isset($getRecord) ? $getRecord() : null);
    if (! $order) {
        return;
    }
    $status = $order->status;
    $pipeline = \App\Enums\OrderStatus::pipeline();
@endphp

<div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900 md:p-5" dir="rtl">
    <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-xl font-extrabold tracking-tight text-gray-950 dark:text-white md:text-2xl">طلب {{ $order->code }}</h2>
                <x-filament::badge :color="$status->color()" class="text-sm">
                    {{ $status->label() }}
                </x-filament::badge>
                <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700 dark:bg-white/10 dark:text-gray-200">
                    {{ $order->sourceLabel() }}
                </span>
                <x-filament::badge :color="$order->isShipped() ? 'indigo' : 'gray'" class="text-sm">
                    {{ $order->shippingStateLabel() }}
                </x-filament::badge>
                <x-filament::badge :color="$order->isCollected() ? 'success' : ($order->isShipped() ? 'warning' : 'gray')" class="text-sm">
                    {{ $order->isCollected() ? $order->collectionStateLabel() : ($order->isShipped() ? 'مستني تحصيل' : 'التحصيل بعد الشحن') }}
                </x-filament::badge>
            </div>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                من {{ $order->created_at?->diffForHumans() }}
                · {{ $order->created_at?->timezone(config('app.timezone'))->translatedFormat('j F g:i a') }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($next = $status->next())
                <x-filament::button color="primary" wire:click="advanceStatus" wire:confirm="هنحوّل الطلب لـ «{{ $next->label() }}»؟" icon="{{ $next->icon() }}">
                    التالي: {{ $next->label() }}
                </x-filament::button>
            @endif
        </div>
    </div>

    <div class="fi-sanad-stepper mt-4">
        @foreach ($pipeline as $step)
            @php
                $idx = array_search($step, $pipeline, true);
                $curIdx = array_search($status, $pipeline, true);
                $done = is_int($curIdx) && $idx < $curIdx;
                $current = $status === $step;
                $ts = $order->statusTimestamp($step);
                $canAdvance = $status->next() === $step;
            @endphp
            <button
                type="button"
                @class(['fi-sanad-step', 'is-done' => $done, 'is-current' => $current])
                @if ($canAdvance)
                    wire:click="advanceStatus"
                    wire:confirm="هنحوّل الطلب لـ «{{ $step->label() }}»؟"
                @else
                    disabled
                @endif
            >
                <div class="text-xs font-bold {{ $current ? 'text-warning-600' : ($done ? 'text-primary-700' : 'text-gray-400') }}">{{ $step->label() }}</div>
                <div class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                    @if ($ts)
                        {{ $ts->translatedFormat('j M · g:i a') }}
                    @elseif ($current)
                        الحالي
                    @elseif ($canAdvance)
                        اضغط للتأكيد
                    @else
                        —
                    @endif
                </div>
            </button>
        @endforeach
        @if ($status->isFailure())
            <div class="fi-sanad-step is-fail">
                <div class="text-xs font-bold text-danger-600">{{ $status->label() }}</div>
                <div class="mt-1 text-[11px] text-danger-500">نهاية الطلب</div>
            </div>
        @endif
    </div>
</div>
