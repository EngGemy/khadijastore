@php
    $data = $order->whatsappCardData();
    $uid = 'wa-card-'.$order->id;
@endphp

<div class="space-y-4" dir="rtl">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600;700&display=swap">

    <canvas id="{{ $uid }}" width="800" height="960"
        style="width:100%;max-width:400px;height:auto;border-radius:12px;border:1px solid #e5e7eb;background:#fff"></canvas>

    <div class="flex flex-wrap gap-2">
        <button type="button" id="{{ $uid }}-share"
            class="fi-btn fi-btn-size-md fi-color-success inline-flex items-center rounded-lg px-3 py-2 text-sm font-semibold text-white bg-success-600 hover:bg-success-500">
            شير الصورة + الرسالة
        </button>
        <button type="button" id="{{ $uid }}-download"
            class="inline-flex items-center rounded-lg px-3 py-2 text-sm font-semibold ring-1 ring-gray-300 dark:ring-white/20 hover:bg-gray-50 dark:hover:bg-white/5">
            تحميل الصورة
        </button>
        <a href="{{ $data['wa_url'] }}" target="_blank" rel="noopener"
            class="inline-flex items-center rounded-lg px-3 py-2 text-sm font-semibold ring-1 ring-gray-300 dark:ring-white/20 hover:bg-gray-50 dark:hover:bg-white/5">
            فتح واتساب بالرسالة بس
        </a>
    </div>

    <p class="text-xs text-gray-500">
        الشير بيبعت الصورة والرسالة مع بعض (على الموبايل غالبًا). لو المتصفح ما بيدعمش الشير، الصورة بتتحمّل وتبعتها يدويًا مع الرسالة.
    </p>

    <textarea readonly rows="6" class="w-full rounded-lg border-gray-300 text-sm dark:bg-gray-900">{{ $data['message'] }}</textarea>
</div>

<script>
    (function () {
        const data = @json($data);
        const canvas = document.getElementById(@json($uid));
        const shareBtn = document.getElementById(@json($uid.'-share'));
        const dlBtn = document.getElementById(@json($uid.'-download'));
        if (!canvas) return;

        const ctx = canvas.getContext('2d');
        const W = canvas.width, H = canvas.height, P = 48;
        const FONT = '"IBM Plex Sans Arabic", Tahoma, Arial, sans-serif';
        const GREEN = '#0E1A07', CREAM = '#F9F0DF', GOLD = '#C9A24A', INK = '#1f2a0a', MUTED = '#6b7280';

        const money = (n) => Number(n || 0).toLocaleString('en-US') + ' ج';

        function fit(text, maxWidth, weight, size) {
            ctx.font = `${weight} ${size}px ${FONT}`;
            if (ctx.measureText(text).width <= maxWidth) return text;
            let t = text;
            while (t.length > 1 && ctx.measureText(t + '…').width > maxWidth) t = t.slice(0, -1);
            return t + '…';
        }

        function text(str, x, y, { size = 30, weight = 400, color = INK, align = 'right', maxWidth = W - 2 * P } = {}) {
            ctx.font = `${weight} ${size}px ${FONT}`;
            ctx.fillStyle = color;
            ctx.textAlign = align;
            ctx.textBaseline = 'middle';
            ctx.fillText(fit(String(str ?? ''), maxWidth, weight, size), x, y);
        }

        function line(y) {
            ctx.strokeStyle = '#e5e7eb';
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.moveTo(P, y);
            ctx.lineTo(W - P, y);
            ctx.stroke();
        }

        function draw() {
            ctx.direction = 'rtl';
            ctx.clearRect(0, 0, W, H);
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, W, H);

            // header
            ctx.fillStyle = GREEN;
            ctx.fillRect(0, 0, W, 170);
            text('سند', W - P, 70, { size: 64, weight: 700, color: CREAM });
            text('طلب ' + data.code, W - P, 130, { size: 30, weight: 600, color: GOLD });
            text(data.status, P, 70, { size: 30, weight: 700, color: CREAM, align: 'left', maxWidth: 260 });
            text(data.date || '', P, 130, { size: 24, weight: 400, color: CREAM, align: 'left', maxWidth: 260 });

            // customer
            let y = 230;
            text('العميل: ' + data.customer, W - P, y, { size: 34, weight: 700 }); y += 56;
            text('الموبايل: ' + data.phone, W - P, y, { size: 30, color: MUTED }); y += 50;
            if (data.address) {
                text('العنوان: ' + data.address, W - P, y, { size: 28, color: MUTED }); y += 50;
            }

            y += 16; line(y); y += 40;

            // items
            text('المنتجات', W - P, y, { size: 30, weight: 700 });
            text('الإجمالي', P, y, { size: 30, weight: 700, align: 'left' });
            y += 56;

            const maxItems = 9;
            data.items.slice(0, maxItems).forEach((it) => {
                text(`${it.name}  × ${it.qty}`, W - P, y, { size: 28, maxWidth: W - 2 * P - 200 });
                text(money(it.total), P, y, { size: 28, weight: 600, align: 'left' });
                y += 52;
            });
            if (data.items.length > maxItems) {
                text(`+ ${data.items.length - maxItems} منتج تاني`, W - P, y, { size: 26, color: MUTED });
                y += 46;
            }

            y += 12; line(y); y += 44;

            // totals
            text('المنتجات', W - P, y, { size: 28, color: MUTED });
            text(money(data.subtotal), P, y, { size: 28, color: MUTED, align: 'left' }); y += 48;
            if (Number(data.discount || 0) > 0) {
                text(data.discount_label || 'خصم', W - P, y, { size: 28, color: MUTED });
                text('-' + money(data.discount), P, y, { size: 28, color: MUTED, align: 'left' }); y += 48;
            }
            text('الشحن', W - P, y, { size: 28, color: MUTED });
            text(data.shipping ? money(data.shipping) : 'مجانًا', P, y, { size: 28, color: MUTED, align: 'left' }); y += 56;

            ctx.fillStyle = CREAM;
            ctx.fillRect(P, y - 36, W - 2 * P, 84);
            text('الإجمالي', W - P - 20, y + 6, { size: 36, weight: 700 });
            text(money(data.total), P + 20, y + 6, { size: 38, weight: 700, color: GREEN, align: 'left' });

            // footer
            text('شكرًا إنك اخترت سند', W / 2, H - 40, { size: 26, color: MUTED, align: 'center', maxWidth: W - 2 * P });
        }

        async function render() {
            try {
                await Promise.all([
                    document.fonts.load(`400 30px "IBM Plex Sans Arabic"`),
                    document.fonts.load(`700 30px "IBM Plex Sans Arabic"`),
                ]);
            } catch (e) { /* fall back to system fonts */ }
            draw();
        }

        function toBlob() {
            return new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
        }

        async function share() {
            const blob = await toBlob();
            const file = new File([blob], `${data.code}.png`, { type: 'image/png' });
            if (navigator.canShare && navigator.canShare({ files: [file] })) {
                try {
                    await navigator.share({ files: [file], title: data.code, text: data.message });
                    return;
                } catch (e) {
                    if (e && e.name === 'AbortError') return;
                }
            }
            download(blob);
            alert('المتصفح ما بيدعمش شير الصورة. اتحمّلت الصورة؛ ابعتها مع الرسالة يدويًا.');
        }

        function download(blob) {
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `${data.code}.png`;
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
        }

        render();

        shareBtn?.addEventListener('click', async () => {
            await document.fonts.ready;
            share();
        });
        dlBtn?.addEventListener('click', async () => {
            await document.fonts.ready;
            download(await toBlob());
        });
    })();
</script>
