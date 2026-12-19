<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">ابدأ من هنا</x-slot>
        <x-slot name="description">الشغل اللي مستني دلوقتي، قبل الإحصائيات.</x-slot>

        <div class="fi-sanad-today">
            @foreach ($this->actions as $action)
                <a href="{{ $action['url'] }}" class="fi-sanad-today-card is-{{ $action['tone'] }}">
                    <span class="fi-sanad-today-label">{{ $action['label'] }}</span>
                    @if ($action['count'] !== null)
                        <strong class="fi-sanad-today-count">{{ number_format($action['count']) }}</strong>
                    @else
                        <strong class="fi-sanad-today-count is-go">افتح</strong>
                    @endif
                    <span class="fi-sanad-today-hint">{{ $action['hint'] }}</span>
                </a>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
