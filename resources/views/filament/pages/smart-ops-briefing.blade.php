<x-filament-panels::page>
  @if ($briefing)
  <x-filament::section class="mb-6" heading="ملخص اليوم">
    <p class="text-lg font-medium leading-relaxed">{{ $briefing['headline'] ?? '—' }}</p>
    <dl class="mt-4 grid gap-4 sm:grid-cols-3">
      <div>
        <dt class="text-sm text-gray-500">طلبات اليوم</dt>
        <dd class="text-2xl font-bold">{{ number_format($briefing['today_orders'] ?? 0) }}</dd>
      </div>
      <div>
        <dt class="text-sm text-gray-500">مراجعات معلّقة</dt>
        <dd class="text-2xl font-bold">{{ number_format($briefing['pending_reviews'] ?? 0) }}</dd>
      </div>
      <div>
        <dt class="text-sm text-gray-500">مخزون منخفض</dt>
        <dd class="text-2xl font-bold">{{ number_format($briefing['low_stock_variants'] ?? 0) }}</dd>
      </div>
    </dl>
  </x-filament::section>
  @endif

  <x-filament::section heading="أفضل الخطوات التالية">
    <ul class="list-inside list-disc space-y-2 text-base">
      @forelse ($nextActions as $action)
        <li>{{ $action }}</li>
      @empty
        <li class="text-gray-500">لا توصيات حاليًا — كل شيء تحت السيطرة.</li>
      @endforelse
    </ul>
  </x-filament::section>
</x-filament-panels::page>