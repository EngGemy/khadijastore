@props([
    'question' => null,
    'answer' => '',
    'citeUrl' => null,
])
@php
    $answer = trim((string) $answer);
    $question = trim((string) ($question ?: 'الخلاصة'));
    $citeUrl = $citeUrl ?: url()->current();
    $citeText = $answer.' — المصدر: '.$citeUrl;
@endphp
@if ($answer !== '')
<div {{ $attributes->class(['geo-answer-box blog-geo-answer rounded-[20px] border border-gold/30 bg-gold/10 p-5']) }} data-geo-answer>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <p class="text-xs font-semibold text-leaf">إجابة مباشرة</p>
        <button type="button" class="rounded-full bg-white/80 px-3 py-1 text-[12px] font-bold text-ink ring-1 ring-cream-400 hover:bg-white"
            @click="window.sanadCopy(@js($citeText), 'اتنسخ الخلاصة مع المصدر')">
            نسخ للاقتباس
        </button>
    </div>
    @if ($question)
        <p class="mt-2 text-sm font-semibold text-ink/70">{{ $question }}</p>
    @endif
    <p class="geo-answer-text mt-2 text-[15px] leading-7 text-ink/90">{{ $answer }}</p>
</div>
@endif
