{{-- ذكاء سند: كونسيرج عائم (RTL) --}}
<div
    x-data="smartConcierge(@js(isset($product) && request()->routeIs('product') ? $product->id : null))"
    x-cloak
    class="smart-concierge"
    dir="rtl"
>
    <div
        x-show="open"
        x-transition.opacity.duration.200ms
        @keydown.escape.window="open = false"
        class="fixed inset-0 z-[78] bg-night/40 backdrop-blur-sm md:bg-night/25"
        aria-hidden="true"
        @click="open = false"
    ></div>

    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-250"
        x-transition:enter-start="opacity-0 translate-y-6"
        x-transition:enter-end="opacity-100 translate-y-0"
        role="dialog"
        aria-modal="true"
        aria-label="كونسيرج الأعشاب"
        class="smart-panel smart-concierge-panel fixed z-[79] flex flex-col overflow-hidden shadow-2xl shadow-night/25"
    >
        <header class="flex items-center gap-3 border-b border-cream-400/60 bg-white px-4 py-3">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-leaf/15 text-leaf">
                <x-icon name="leaf" class="h-5 w-5"/>
            </span>
            <div class="min-w-0 flex-1">
                <p class="font-display text-base font-bold text-ink">كونسيرج سند</p>
                <p class="truncate text-[12px] text-muted">استشارة مختصرة — مش تشخيص طبي</p>
            </div>
            <button type="button" @click="open = false" class="tap grid h-10 w-10 place-items-center rounded-full hover:bg-cream-200" aria-label="إغلاق">
                <x-icon name="close" class="h-5 w-5"/>
            </button>
        </header>

        <div class="flex-1 space-y-3 overflow-y-auto bg-cream p-4" x-ref="scroll">
            <template x-if="!messages.length">
                <p class="rounded-[16px] bg-white p-4 text-sm leading-7 text-muted ring-1 ring-cream-400">
                    مرحبًا — اسأل عن هدفك (طاقة، هدوء، تركيز…) أو منتج معين، وهنوجّهك لأنسب اختيار من سند.
                </p>
            </template>
            <template x-for="(m, i) in messages" :key="i">
                <div class="flex" :class="m.role === 'user' ? 'justify-start' : 'justify-end'">
                    <div
                        class="max-w-[88%] rounded-[18px] px-4 py-2.5 text-[15px] leading-7"
                        :class="m.role === 'user' ? 'bg-leaf text-cream' : 'bg-white text-ink ring-1 ring-cream-400'"
                        x-text="m.content"
                    ></div>
                </div>
            </template>
            <div x-show="loading" class="flex justify-end">
                <p class="rounded-[18px] bg-white px-4 py-2 text-sm text-muted ring-1 ring-cream-400">بفكر…</p>
            </div>
        </div>

        <div class="border-t border-cream-400/60 bg-white p-3">
            <form @submit.prevent="send()" class="flex gap-2">
                <label for="concierge-input" class="sr-only">رسالتك</label>
                <input
                    id="concierge-input"
                    type="text"
                    x-model="draft"
                    maxlength="2000"
                    placeholder="اكتب سؤالك…"
                    class="field-light h-12 flex-1 text-[15px]"
                    :disabled="loading"
                >
                <button type="submit" class="btn-leaf h-12 shrink-0 px-5" :disabled="loading || !draft.trim()">ابعت</button>
            </form>
        </div>
    </div>

    <button
        type="button"
        @click="toggle()"
        class="smart-concierge-fab tap fixed z-[77] grid place-items-center rounded-full bg-leaf text-cream shadow-xl shadow-night/20"
        :aria-expanded="open"
        aria-label="افتح كونسيرج الأعشاب"
    >
        <x-icon name="spark" class="h-7 w-7"/>
    </button>
</div>