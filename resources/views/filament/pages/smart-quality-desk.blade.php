<x-filament-panels::page>
    <x-filament::section heading="لوحة سريعة">
        @if ($snapshot)
            <div class="grid gap-4 lg:grid-cols-3">
                <div>
                    <div class="mb-2 font-semibold">فجوات المحتوى</div>
                    @include('filament.partials.smart-json', ['data' => $snapshot['content_gaps'] ?? []])
                </div>
                <div>
                    <div class="mb-2 font-semibold">تبنّي الميزات (٧ أيام)</div>
                    @include('filament.partials.smart-json', ['data' => $snapshot['feature_adoption'] ?? []])
                </div>
                <div>
                    <div class="mb-2 font-semibold">نقاط التسرب</div>
                    @include('filament.partials.smart-json', ['data' => $snapshot['conversion_dropoffs'] ?? []])
                </div>
            </div>
        @endif
    </x-filament::section>

    <x-filament::section class="mt-6" heading="تحليل مفصّل">
        <x-filament-panels::form>
            {{ $this->form }}
        </x-filament-panels::form>

        @if ($productResult)
            <div class="mt-4">
                @include('filament.partials.smart-json', ['data' => $productResult])
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>