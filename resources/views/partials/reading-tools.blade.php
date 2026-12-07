@props([
    'minutes' => null,
    'toc' => [],
])
<div class="reading-tools mb-6 flex flex-wrap items-center gap-2" x-data="{
        reading: false,
        toggle() {
            this.reading = !this.reading;
            document.getElementById('main')?.classList.toggle('reading-mode', this.reading);
        }
    }">
    @if ($minutes)
        <span class="rounded-full bg-cream/[.08] px-3 py-1.5 text-[12px] font-semibold text-cream/80 ring-1 ring-cream/10">{{ $minutes }} د قراءة</span>
    @endif
    <button type="button" class="rounded-full bg-cream/[.08] px-3 py-1.5 text-[12px] font-semibold ring-1 ring-cream/10"
            @click="toggle()" x-text="reading ? 'إلغاء وضع القراءة' : 'وضع القراءة'"></button>
    @if (! empty($toc))
        <details class="rounded-[14px] bg-cream/[.06] ring-1 ring-cream/10">
            <summary class="cursor-pointer list-none px-3 py-1.5 text-[12px] font-semibold">فهرس المقال</summary>
            <ul class="space-y-1 px-3 pb-3 text-sm">
                @foreach ($toc as $i => $heading)
                    <li><a class="text-gold-light hover:underline" href="#toc-{{ $i }}">{{ $heading }}</a></li>
                @endforeach
            </ul>
        </details>
    @endif
</div>
