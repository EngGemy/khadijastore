<x-filament-panels::page>
    <x-filament-panels::form wire:submit="generate">
        {{ $this->form }}

        <div class="mt-4">
            <x-filament::button type="submit" icon="heroicon-o-sparkles">
                توليد
            </x-filament::button>
        </div>
    </x-filament-panels::form>

    @if ($result)
        <x-filament::section class="mt-6" :heading="'النتيجة — '.($resultFeature ?? '')">
            @include('filament.partials.smart-json', ['data' => $result])
        </x-filament::section>
    @endif
</x-filament-panels::page>