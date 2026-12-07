{{-- First-visit gender gate: sets cookie + localStorage, then reloads once for server copy --}}
<div
    x-data
    x-cloak
    x-show="$store.audience.needsGate"
    x-transition.opacity.duration.280ms
    class="audience-gate"
    role="dialog"
    aria-modal="true"
    aria-labelledby="audience-gate-title"
>
    <div class="audience-gate__veil" aria-hidden="true"></div>
    <div class="audience-gate__panel" @keydown.escape.prevent>
        <p class="audience-gate__brand">{{ setting('store_name') }}</p>
        @if (visit_count_enabled())
            <p class="audience-gate__visits" aria-label="زيارات الموقع">
                <span class="audience-gate__visits-num" dir="ltr">{{ visit_count() }}</span>
                <span class="audience-gate__visits-label">زيارة للمتجر</span>
            </p>
        @endif
        <h2 id="audience-gate-title" class="audience-gate__title">إنت راجل ولا ست؟</h2>
        <p class="audience-gate__text">اختار عشان نعرضلك الفوايد والطرق والألوان الأنسب ليك.</p>

        <div class="audience-gate__choices">
            <button type="button" class="audience-choice audience-choice--male" @click="$store.audience.choose('male')">
                <span class="audience-choice__icon" aria-hidden="true">
                    <svg viewBox="0 0 64 64" fill="none" class="h-12 w-12"><circle cx="32" cy="22" r="12" stroke="currentColor" stroke-width="3"/><path d="M16 56c2.5-12 8.5-18 16-18s13.5 6 16 18" stroke="currentColor" stroke-width="3" stroke-linecap="round"/><path d="M44 12h10v10M54 12 40 26" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
                <span class="audience-choice__label">راجل</span>
                <span class="audience-choice__hint">طاقة · قدرة · روتين رجالي</span>
            </button>

            <button type="button" class="audience-choice audience-choice--female" @click="$store.audience.choose('female')">
                <span class="audience-choice__icon" aria-hidden="true">
                    <svg viewBox="0 0 64 64" fill="none" class="h-12 w-12"><circle cx="32" cy="22" r="12" stroke="currentColor" stroke-width="3"/><path d="M16 54c2.5-11 8.5-16 16-16s13.5 5 16 16" stroke="currentColor" stroke-width="3" stroke-linecap="round"/><path d="M32 34v18M26 46h12" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                </span>
                <span class="audience-choice__label">ست</span>
                <span class="audience-choice__hint">عافية · هدوء · روتين أنثوي</span>
            </button>
        </div>
    </div>
</div>
