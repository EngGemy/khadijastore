@php /** @var \App\Models\Review $r */ @endphp
<figure class="flex flex-col rounded-3xl {{ $light ?? false ? 'bg-cream text-ink' : 'panel' }} p-4">
    @if ($r->screenshot)
        <a href="{{ $r->screenshot_url }}" target="_blank" class="mb-3 block overflow-hidden rounded-2xl bg-black/5"><img src="{{ $r->screenshot_url }}" alt="رسالة من {{ $r->name }}" loading="lazy" class="max-h-80 w-full object-cover object-top"></a>
    @elseif ($r->video)
        <video src="{{ $r->video_url }}" controls preload="none" playsinline class="mb-3 aspect-[9/16] max-h-80 w-full rounded-2xl bg-black object-cover"></video>
    @endif
    <div class="flex items-center gap-3">
        <span class="grid h-10 w-10 place-items-center rounded-full bg-leaf font-bold text-cream">{{ $r->initial }}</span>
        <figcaption class="min-w-0 flex-1">
            <b class="block truncate text-sm">{{ $r->name }}</b>
            <span class="text-xs {{ $r->is_verified ? 'text-leaf-400' : 'opacity-60' }}">{{ $r->is_verified ? '✓ طلب مؤكد' : 'عميل' }}@if ($r->city) · {{ $r->city }}@endif @if (($showProduct ?? false) && $r->product) · {{ $r->product->name }}@endif</span>
        </figcaption>
        <span class="flex text-gold" aria-label="{{ $r->rating }} من 5">@for ($i = 0; $i < 5; $i++)<x-icon name="star" class="h-3.5 w-3.5 {{ $i < $r->rating ? '' : 'opacity-25' }}"/>@endfor</span>
    </div>
    @if ($r->body)<blockquote class="mt-3 text-sm leading-7 opacity-85">{{ $r->body }}</blockquote>@endif
</figure>
