@php
    /** @var \App\Models\Order|null $order */
    $order = $order ?? null;
    if (! $order) {
        echo '<p class="text-sm text-gray-500">هيظهر بعد حفظ الطلب</p>';
        return;
    }
    $h = $order->customerHistory();
@endphp

<div class="space-y-3" dir="rtl">
    <div class="flex flex-wrap gap-2">
        @if ($h['repeat'])
            <x-filament::badge color="success">عميل متكرر</x-filament::badge>
        @endif
        @if ($h['refused'])
            <x-filament::badge color="danger">⚠️ رفض استلام قبل كده</x-filament::badge>
        @endif
        @if (! $h['count'])
            <x-filament::badge color="gray">عميل جديد</x-filament::badge>
        @endif
    </div>

    <dl class="grid grid-cols-2 gap-2 text-sm">
        <div class="rounded-lg bg-gray-50 p-3 dark:bg-white/5">
            <dt class="text-xs text-gray-500">طلبات سابقة</dt>
            <dd class="mt-0.5 text-lg font-bold tabular-nums">{{ $h['count'] }}</dd>
        </div>
        <div class="rounded-lg bg-gray-50 p-3 dark:bg-white/5">
            <dt class="text-xs text-gray-500">إجمالي مشترياته</dt>
            <dd class="mt-0.5 text-lg font-bold tabular-nums">{{ money($h['spent']) }}</dd>
        </div>
        <div class="rounded-lg bg-success-50 p-3 dark:bg-success-400/10">
            <dt class="text-xs text-success-700 dark:text-success-400">اتسلّم</dt>
            <dd class="mt-0.5 text-lg font-bold tabular-nums text-success-700 dark:text-success-400">{{ $h['delivered'] }}</dd>
        </div>
        <div class="rounded-lg bg-danger-50 p-3 dark:bg-danger-400/10">
            <dt class="text-xs text-danger-700 dark:text-danger-400">ملغي / مرتجع</dt>
            <dd class="mt-0.5 text-lg font-bold tabular-nums text-danger-700 dark:text-danger-400">{{ $h['cancelled'] + $h['returned'] }}</dd>
        </div>
    </dl>
</div>
