@php
    /** @var \App\Models\Order $order */
    $plans = $order->usagePlans;
@endphp

@if ($plans->isEmpty())
    <p class="text-sm text-gray-500 dark:text-gray-400">
        لسه مفيش خطط محفوظة للطلب ده. ولد خطة جديدة من زر «خطة الاعشاب».
    </p>
@else
    <ul class="divide-y divide-gray-200 dark:divide-white/10 rounded-xl border border-gray-200 dark:border-white/10 overflow-hidden">
        @foreach ($plans as $plan)
            <li class="p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between bg-white dark:bg-gray-900">
                <div>
                    <div class="font-semibold text-gray-950 dark:text-white">
                        {{ $plan->headline ?: ('خطة '.$plan->product_name) }}
                    </div>
                    <div class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        {{ $plan->created_at?->timezone(config('app.timezone'))->translatedFormat('Y/m/d g:i a') }}
                        · {{ $plan->product_name }}
                        · {{ match ($plan->source) {
                            'gemini' => 'Gemini',
                            'manual' => 'يدوي',
                            default => 'قواعد سند',
                        } }}
                    </div>
                </div>
                <a
                    href="{{ route('filament.admin.orders.usage-schedule.saved', [$order, $plan]) }}"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center justify-center rounded-lg bg-primary-600 px-3 py-2 text-sm font-semibold text-white hover:bg-primary-500"
                >
                    فتح / طباعة
                </a>
            </li>
        @endforeach
    </ul>
@endif
