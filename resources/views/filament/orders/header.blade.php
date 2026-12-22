@php
    /** @var \App\Models\Order|null $order */
    $order = $order ?? (isset($getRecord) ? $getRecord() : null);
    if (! $order) {
        return;
    }
    $order->loadMissing('governorate');
    $status = $order->status;
    $pipeline = \App\Enums\OrderStatus::pipeline();
    $placed = $order->created_at?->timezone(config('app.timezone'));
@endphp

<div class="fi-sanad-order-head" dir="rtl">
    <div class="fi-sanad-order-meta">
        <div>
            <span>تاريخ الطلب</span>
            <strong>{{ $placed?->translatedFormat('j F Y') }}</strong>
            <small>{{ $placed?->translatedFormat('g:i a') }} · {{ $placed?->diffForHumans() }}</small>
        </div>
        <div>
            <span>المبلغ المطلوب</span>
            <strong class="tabular-nums">{{ money((int) $order->total, $order->currency) }}</strong>
            <small>الدفع عند الاستلام</small>
        </div>
        <div>
            <span>التوصيل إلى</span>
            <strong>{{ $order->customer_name }}</strong>
            <small>{{ $order->governorate?->name ?: 'المحافظة غير محددة' }}</small>
        </div>
        <div>
            <span>رقم الطلب</span>
            <strong class="fi-sanad-order-code" dir="ltr">{{ $order->code }}</strong>
            <small>{{ $order->sourceLabel() }}</small>
        </div>
    </div>

    <div class="fi-sanad-order-statusline">
        <div>
            <p class="fi-sanad-order-kicker">حالة الطلب</p>
            <h2>{{ $order->fulfillmentHeadline() }}</h2>
            <p class="fi-sanad-order-sub">
                {{ $order->shippingStateLabel() }}
                ·
                {{ $order->collectionStateLabel() }}
            </p>
        </div>
        <div class="fi-sanad-order-actions">
            @if ($order->isShipped() || $order->isCollected())
                <x-filament::button
                    :color="$order->isCollected() ? 'success' : 'warning'"
                    wire:click="mountAction('collect')"
                    icon="heroicon-o-banknotes"
                >
                    تم التحصيل
                </x-filament::button>
            @endif
            @if ($next = $status->next())
                <x-filament::button color="primary" wire:click="advanceStatus" wire:confirm="هنحوّل الطلب لـ «{{ $next->label() }}»؟" icon="{{ $next->icon() }}">
                    التالي: {{ $next->label() }}
                </x-filament::button>
            @endif
        </div>
    </div>

    <ol class="fi-sanad-stepper" aria-label="مراحل الطلب">
        @foreach ($pipeline as $step)
            @php
                $idx = array_search($step, $pipeline, true);
                $curIdx = array_search($status, $pipeline, true);
                $done = is_int($curIdx) && $idx < $curIdx;
                $current = $status === $step;
                $ts = $order->statusTimestamp($step);
                $canAdvance = $status->next() === $step;
            @endphp
            <li>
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
                    <span class="fi-sanad-step-index">{{ $loop->iteration }}</span>
                    <span class="fi-sanad-step-copy">
                        <strong>{{ $step->label() }}</strong>
                        <small>
                            @if ($ts)
                                {{ $ts->translatedFormat('j M · g:i a') }}
                            @elseif ($current)
                                المرحلة الحالية
                            @elseif ($canAdvance)
                                اضغط للتأكيد
                            @else
                                لسه
                            @endif
                        </small>
                    </span>
                </button>
            </li>
        @endforeach
        @if ($status->isFailure())
            <li>
                <div class="fi-sanad-step is-fail">
                    <span class="fi-sanad-step-index">!</span>
                    <span class="fi-sanad-step-copy">
                        <strong>{{ $status->label() }}</strong>
                        <small>الطلب وقف هنا</small>
                    </span>
                </div>
            </li>
        @endif
    </ol>
</div>
