<x-filament-widgets::widget>
    @php($alerts = $this->alerts)
    @if ($alerts)
        <x-filament::section>
            <x-slot name="heading">تنبيهات تحتاج انتباه</x-slot>
            <ul class="space-y-2">
                @foreach ($alerts as $alert)
                    <li>
                        <a href="{{ $alert['url'] }}"
                           @class([
                               'flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition hover:opacity-90',
                               'bg-danger-50 text-danger-700 dark:bg-danger-500/10 dark:text-danger-300' => $alert['level'] === 'danger',
                               'bg-warning-50 text-warning-800 dark:bg-warning-500/10 dark:text-warning-200' => $alert['level'] === 'warning',
                               'bg-info-50 text-info-800 dark:bg-info-500/10 dark:text-info-200' => $alert['level'] === 'info',
                           ])>
                            <span>{{ $alert['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </x-filament::section>
    @endif
</x-filament-widgets::widget>
