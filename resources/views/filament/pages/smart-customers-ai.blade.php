<x-filament-panels::page>
    <x-filament-panels::form>
        {{ $this->form }}
    </x-filament-panels::form>

    @if ($ltvResult)
        <x-filament::section class="mt-6" heading="تقييم قيمة العميل">
            @include('filament.partials.smart-json', ['data' => $ltvResult])
        </x-filament::section>
    @endif

    @if ($phoneRisk)
        <x-filament::section class="mt-6" heading="تلميحات الرقم">
            @include('filament.partials.smart-json', ['data' => $phoneRisk])
        </x-filament::section>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-filament::section heading="خطر التسرب (٦٠ يوم بدون طلب)">
            @if ($churn && ! empty($churn['customers']))
                <ul class="max-h-64 space-y-2 overflow-y-auto text-sm">
                    @foreach ($churn['customers'] as $customer)
                        @php
                            $phone = is_array($customer) ? ($customer['phone'] ?? '') : ($customer->phone ?? '');
                            $last = is_array($customer) ? ($customer['last_order'] ?? '') : ($customer->last_order ?? '');
                        @endphp
                        <li class="flex justify-between gap-2 border-b border-gray-100 py-1 dark:border-white/5">
                            <span dir="ltr">{{ $phone }}</span>
                            <span class="text-gray-500">{{ $last }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-sm text-gray-500">لا عملاء في قائمة التسرب حاليًا.</p>
            @endif
        </x-filament::section>

        <x-filament::section heading="نية مهجورة (٢٤ ساعة)">
            @if ($abandoned)
                @include('filament.partials.smart-json', ['data' => $abandoned])
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>