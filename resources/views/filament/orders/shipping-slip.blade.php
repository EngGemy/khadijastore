@php
    /** @var \App\Models\Order|null $order */
    $orders = isset($orders) ? collect($orders) : collect([$order])->filter();
    $text = $orders->count() > 1
        ? \App\Support\ShippingCompanySlip::texts($orders)
        : ($orders->first() ? \App\Support\ShippingCompanySlip::text($orders->first()) : '');
    $uid = 'shipping-slip-'.($orders->first()?->id ?? 'bulk').'-'.substr(md5($text.uniqid('', true)), 0, 8);
    $compact = $compact ?? false;
@endphp

@if ($text !== '')
    <div class="sanad-shipping-slip {{ $compact ? 'is-compact' : '' }}" dir="rtl" data-shipping-slip>
        <div class="sanad-shipping-slip__head">
            <div>
                <strong>نص شركة الشحن</strong>
                @unless ($compact)
                    <p>انسخ النص والصقه لشركة الشحن. الملاحظات بتظهر لو موجودة.</p>
                @endunless
            </div>
            <button type="button" class="sanad-shipping-slip__copy" data-copy-target="{{ $uid }}"
                x-data
                x-on:click="
                    const field = document.getElementById(@js($uid));
                    if (!field) return;
                    const original = 'نسخ النص';
                    const done = () => { $el.textContent = 'اتنسخ ✓'; $el.classList.add('is-copied'); setTimeout(() => { $el.textContent = original; $el.classList.remove('is-copied'); }, 1600); };
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(field.value).then(done).catch(() => { field.select(); document.execCommand('copy'); done(); });
                    } else {
                        field.select(); document.execCommand('copy'); done();
                    }
                ">
                نسخ النص
            </button>
        </div>
        <textarea id="{{ $uid }}" class="sanad-shipping-slip__text" readonly rows="{{ $orders->count() > 1 ? 16 : 10 }}">{{ $text }}</textarea>
    </div>

    @once
        <style>
            .sanad-shipping-slip {
                margin: 1.15rem auto 0;
                width: min(210mm, 100%);
                background: #fff;
                border: 1px solid #e7e5e4;
                border-radius: 1.15rem;
                padding: 1rem 1.1rem 1.1rem;
                box-shadow: 0 18px 48px rgba(47,74,16,.08);
            }
            .sanad-shipping-slip.is-compact {
                margin: 0;
                width: 100%;
                box-shadow: none;
                border-radius: .9rem;
            }
            .sanad-shipping-slip__head {
                display: flex;
                flex-wrap: wrap;
                gap: .75rem;
                align-items: flex-start;
                justify-content: space-between;
                margin-bottom: .75rem;
            }
            .sanad-shipping-slip__head strong {
                display: block;
                font-size: 1rem;
                color: #2F4A10;
            }
            .sanad-shipping-slip__head p {
                margin: .2rem 0 0;
                color: #78716c;
                font-size: .86rem;
            }
            .sanad-shipping-slip__copy {
                appearance: none;
                border: 0;
                border-radius: .75rem;
                padding: .55rem .95rem;
                font: inherit;
                font-weight: 700;
                cursor: pointer;
                color: #fff;
                background: #2F4A10;
            }
            .sanad-shipping-slip__copy.is-copied {
                background: #3f6212;
            }
            .sanad-shipping-slip__text {
                width: 100%;
                resize: vertical;
                border: 1px solid #e7e5e4;
                border-radius: .9rem;
                padding: .9rem 1rem;
                background: #faf7f0;
                color: #1c1917;
                font: 600 1rem/1.8 'IBM Plex Sans Arabic', Tahoma, sans-serif;
                white-space: pre-wrap;
            }
            .dark .sanad-shipping-slip,
            .fi-modal .sanad-shipping-slip {
                background: transparent;
                box-shadow: none;
            }
            @media print {
                .sanad-shipping-slip { display: none !important; }
            }
        </style>
        <script>
            document.addEventListener('click', function (event) {
                const button = event.target.closest('[data-copy-target]');
                if (!button) return;

                const field = document.getElementById(button.getAttribute('data-copy-target'));
                if (!field) return;

                const done = function () {
                    const original = button.dataset.label || button.textContent;
                    button.dataset.label = original;
                    button.textContent = 'اتنسخ ✓';
                    button.classList.add('is-copied');
                    setTimeout(function () {
                        button.textContent = original;
                        button.classList.remove('is-copied');
                    }, 1600);
                };

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(field.value).then(done).catch(function () {
                        field.select();
                        document.execCommand('copy');
                        done();
                    });
                    return;
                }

                field.select();
                document.execCommand('copy');
                done();
            });
        </script>
    @endonce
@endif
