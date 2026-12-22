@php
    $mode = $mode ?? 'quote';
    $buttons = $mode === 'order'
        ? \App\Support\GinsengQuickPicks::orderButtons()
        : \App\Support\GinsengQuickPicks::quoteButtons();
    $groups = collect($buttons)->groupBy('group');
@endphp

@if ($buttons !== [])
    <div class="fi-sanad-ginseng-picks quote-admin-only" dir="rtl">
        <div class="fi-sanad-ginseng-picks-head">
            <strong>اختصارات الجينسنج</strong>
            <span>أكتر منتج بيتطلب — ضغطة واحدة تضيف الصنف والكمية.</span>
        </div>
        @foreach ($groups as $group => $rows)
            <div class="fi-sanad-ginseng-picks-group">
                <em>{{ $group }}</em>
                <div class="fi-sanad-ginseng-picks-row">
                    @foreach ($rows as $btn)
                        <button
                            type="button"
                            class="fi-sanad-ginseng-chip"
                            wire:click="{{ $mode === 'order' ? "addGinsengQuick('{$btn['token']}')" : "addQuoteQuick('{$btn['key']}', {$btn['qty']})" }}"
                            wire:loading.attr="disabled"
                        >
                            <b>{{ $btn['label'] }}</b>
                            <small>{{ $btn['hint'] }}</small>
                        </button>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
@endif
