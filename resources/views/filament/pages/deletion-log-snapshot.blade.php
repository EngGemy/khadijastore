@php
    /** @var \App\Models\DeletionLog $log */
    $snap = $log->snapshot ?? [];
@endphp

<div class="space-y-4 text-sm">
    <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4">
        <div class="font-semibold mb-2">ملخص العملية</div>
        <div>النوع: <strong>{{ $log->subjectTypeLabel() }}</strong></div>
        <div>المرجع: <strong>{{ $log->subject_label }}</strong></div>
        <div>بواسطة: <strong>{{ $log->user_name ?: '—' }}</strong> @if($log->user_email)<span class="text-gray-500">({{ $log->user_email }})</span>@endif</div>
        <div>الوقت: <strong>{{ $log->created_at?->timezone(config('app.timezone'))->format('Y/m/d H:i') }}</strong></div>
        <div>السبب: <strong>{{ $log->reason ?: '—' }}</strong></div>
        <div>IP: <strong>{{ $log->ip ?: '—' }}</strong></div>
    </div>

    @if (($log->subject_type === \App\Models\Order::class) && $snap)
        <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 space-y-2">
            <div class="font-semibold">بيانات الطلب قبل الحذف</div>
            <div>الكود: {{ $snap['code'] ?? '—' }}</div>
            <div>العميل: {{ $snap['customer_name'] ?? '—' }} · {{ $snap['phone'] ?? '—' }}</div>
            <div>الإجمالي: {{ isset($snap['total']) ? number_format((int) $snap['total']).' ج' : '—' }}</div>
            <div>الحالة: {{ $snap['status'] ?? '—' }}</div>
            @if (!empty($snap['items']))
                <div class="pt-2 border-t border-gray-100 dark:border-white/10">
                    <div class="font-semibold mb-1">الأصناف</div>
                    <ul class="list-disc pr-5 space-y-1">
                        @foreach ($snap['items'] as $item)
                            <li>
                                {{ $item['product_name'] ?? '' }} — {{ $item['variant_name'] ?? '' }}
                                · {{ $item['qty'] ?? 1 }} × {{ isset($item['price']) ? number_format((int) $item['price']).' ج' : '' }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @elseif (($log->subject_type === \App\Models\Customer::class) && $snap)
        <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 space-y-2">
            <div class="font-semibold">بيانات العميل قبل الحذف</div>
            <div>الاسم: {{ $snap['name'] ?? '—' }}</div>
            <div>الموبايل: {{ $snap['phone'] ?? '—' }}</div>
            @if (!empty($snap['phone_alt'])) <div>رقم آخر: {{ $snap['phone_alt'] }}</div> @endif
            @if (!empty($snap['whatsapp'])) <div>واتساب: {{ $snap['whatsapp'] }}</div> @endif
            <div>الدولة: {{ $snap['country_code'] ?? '—' }}</div>
            <div>عدد الطلبات وقت الحذف: {{ $snap['orders_count'] ?? 0 }}</div>
            <div>العنوان: {{ collect([$snap['area'] ?? null, $snap['address'] ?? null])->filter()->implode(' · ') ?: '—' }}</div>
        </div>
    @else
        <pre class="rounded-xl bg-gray-50 dark:bg-gray-900 p-4 overflow-auto text-xs">{{ json_encode($snap, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT) }}</pre>
    @endif
</div>
