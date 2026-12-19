{{-- «اطلب سريع» bottom sheet: one product, 3 fields, done --}}
<div x-data="{ dy: 0, y0: 0 }" x-cloak x-show="$store.quick.open" class="fixed inset-0 z-[70] flex items-end justify-center md:items-center"
     @keydown.escape.window="$store.quick.close()" role="dialog" aria-modal="true" aria-labelledby="quick-title">
    <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" x-show="$store.quick.open" x-transition.opacity @click="$store.quick.close()"></div>

    <form x-show="$store.quick.open" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-full md:translate-y-6 md:opacity-0" x-transition:enter-end="translate-y-0"
          @submit.prevent="$store.quick.submit()" novalidate :style="dy ? `transform: translateY(${dy}px); transition: none` : ``"
          class="pb-safe relative max-h-[92dvh] w-full overscroll-contain max-w-lg overflow-y-auto rounded-t-[28px] bg-cream px-5 pt-3 text-ink md:rounded-[28px] md:pb-6">
        <div class="-mx-5 -mt-3 mb-1 touch-none px-5 pb-3 pt-3 md:hidden" @touchstart.passive="y0 = $event.touches[0].clientY" @touchmove.passive="dy = Math.max(0, $event.touches[0].clientY - y0)" @touchend="dy > 90 ? $store.quick.close() : null; dy = 0" @touchcancel="dy = 0"><div class="mx-auto h-1.5 w-11 rounded-full bg-cream-400"></div></div>
        <template x-if="$store.quick.item">
            <div class="flex items-center gap-3 md:pt-4">
                <img :src="$store.quick.item.image" alt="" class="h-16 w-16 shrink-0 rounded-2xl object-cover">
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-bold text-clay">طلب سريع · الدفع عند الاستلام</p>
                    <h2 id="quick-title" class="truncate font-display text-lg font-bold" x-text="$store.quick.item.name"></h2>
                    <p class="truncate text-sm text-ink/60" x-text="$store.quick.item.variant"></p>
                </div>
                <button type="button" @click="$store.quick.close()" aria-label="إغلاق" class="hidden h-10 w-10 shrink-0 place-items-center self-start rounded-full hover:bg-cream-300 md:grid"><x-icon name="close" class="h-5 w-5"/></button>
            </div>
        </template>

        <div class="mt-4" x-show="$store.quick.item?.weights?.length > 1">
            <p class="mb-2 text-sm font-semibold">اختار الوزن أو العرض</p>
            <div class="flex flex-wrap gap-2">
                <template x-for="w in ($store.quick.item?.weights || [])" :key="w.id">
                    <button type="button" @click="$store.quick.pickWeight(w)"
                            class="inline-flex items-center gap-1.5 rounded-2xl px-3 py-2 text-[13px] font-semibold transition"
                            :class="$store.quick.item?.id === w.id
                                ? 'bg-leaf text-cream ring-2 ring-leaf'
                                : (w.is_offer ? 'bg-gold/15 text-ink ring-1 ring-gold/40 hover:bg-gold/25' : 'bg-white text-ink ring-1 ring-cream-400 hover:bg-cream-200')">
                        <span x-text="w.name"></span>
                        <span x-show="w.wholesale" class="rounded-md bg-gold/90 px-1.5 py-0.5 text-[10px] font-bold text-night" :class="$store.quick.item?.id === w.id && 'bg-gold'">جملة</span>
                        <span class="font-display opacity-80" x-text="'— ' + egp(w.price)"></span>
                    </button>
                </template>
            </div>
        </div>

        <div class="mt-5 space-y-3">
            <div>
                <label for="q-name" class="mb-1 block text-sm font-semibold">الاسم</label>
                <input id="q-name" x-model="$store.quick.form.name" autocomplete="name" class="field-light" :class="$store.quick.errors.name && 'border-clay'">
                <p class="mt-1 text-sm text-clay" x-text="$store.quick.errors.name?.[0]"></p>
            </div>
            <div>
                <label for="q-phone" class="mb-1 block text-sm font-semibold">رقم الموبايل</label>
                <input id="q-phone" x-model="$store.quick.form.phone" type="tel" inputmode="numeric" autocomplete="tel" placeholder="01xxxxxxxxx" dir="ltr" class="field-light text-right" :class="$store.quick.errors.phone && 'border-clay'">
                <p class="mt-1 text-sm text-clay" x-text="$store.quick.errors.phone?.[0]"></p>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="q-gov" class="mb-1 block text-sm font-semibold">المحافظة</label>
                    <select id="q-gov" x-model="$store.quick.form.governorate_id" @change="$store.quick.requote()" class="field-light" :class="$store.quick.errors.governorate_id && 'border-clay'">
                        <option value="">اختار</option>
                        @foreach ($governorates as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach
                    </select>
                    <p class="mt-1 text-sm text-clay" x-text="$store.quick.errors.governorate_id?.[0]"></p>
                </div>
                <div>
                    <label for="q-addr" class="mb-1 block text-sm font-semibold">العنوان</label>
                    <input id="q-addr" x-model="$store.quick.form.address" autocomplete="street-address" placeholder="المنطقة والشارع" class="field-light" :class="$store.quick.errors.address && 'border-clay'">
                    <p class="mt-1 text-sm text-clay" x-text="$store.quick.errors.address?.[0]"></p>
                </div>
            </div>
            <input type="text" x-model="$store.quick.form.website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
        </div>

        <div class="mt-4 space-y-2" x-show="$store.quick.item?.pair_offers?.length">
            <p class="text-sm font-semibold text-ink">عرض تكميلي تلقائي <span class="font-normal text-ink/55">· خصم على المرتبط</span></p>
            <ul class="space-y-2">
                <template x-for="p in ($store.quick.item?.pair_offers || [])" :key="p.variant_id">
                    <li>
                        <label class="flex cursor-pointer items-center gap-3 rounded-2xl bg-white p-3 ring-1 ring-cream-400 transition"
                               :class="$store.quick.selectedPairs.includes(p.variant_id) ? 'ring-leaf/50 bg-leaf/5' : ''">
                            <input type="checkbox" class="h-4 w-4 rounded border-cream-400 text-leaf focus:ring-leaf"
                                   :checked="$store.quick.selectedPairs.includes(p.variant_id)"
                                   @change="$store.quick.togglePair(p.variant_id)">
                            <img :src="p.image" alt="" class="h-12 w-12 shrink-0 rounded-xl object-cover">
                            <div class="min-w-0 flex-1">
                                <b class="block truncate text-sm" x-text="p.product"></b>
                                <span class="block truncate text-xs text-ink/55" x-text="p.variant"></span>
                                <span class="mt-0.5 inline-flex rounded-md bg-gold/20 px-1.5 py-0.5 text-[10px] font-bold text-night" x-text="'خصم ' + p.discount_pct + '%'"></span>
                            </div>
                            <div class="text-left shrink-0">
                                <b class="block font-display text-leaf" x-text="egp(p.price)"></b>
                                <span class="text-xs text-ink/45 line-through" x-text="egp(p.list_price)" x-show="p.list_price > p.price"></span>
                            </div>
                        </label>
                    </li>
                </template>
            </ul>
        </div>

        <div class="mt-4 space-y-1.5 rounded-2xl bg-white p-4 text-sm" x-show="$store.quick.item">
            <div class="flex items-center justify-between pb-1">
                <span class="font-semibold">الكمية</span>
                <div class="flex items-center rounded-xl border border-cream-300 bg-cream/60">
                    <button type="button" class="grid h-10 w-10 place-items-center" aria-label="قلل" @click="$store.quick.qty = Math.max(1, $store.quick.qty - 1); $store.quick.requote()"><x-icon name="minus" class="h-4 w-4"/></button>
                    <span class="w-8 text-center font-display font-bold" x-text="$store.quick.qty"></span>
                    <button type="button" class="grid h-10 w-10 place-items-center" aria-label="زود" @click="$store.quick.qty = Math.min(20, $store.quick.qty + 1); $store.quick.requote()"><x-icon name="plus" class="h-4 w-4"/></button>
                </div>
            </div>
            <div class="flex justify-between"><span>المنتج</span><span x-text="egp(($store.quick.item?.price || 0) * $store.quick.qty)"></span></div>
            <template x-for="p in $store.quick.pairLines" :key="'sum-' + p.variant_id">
                <div class="flex justify-between text-ink/70">
                    <span class="truncate pe-2" x-text="p.product + ' (−' + p.discount_pct + '%)'"></span>
                    <span x-text="egp(p.price)"></span>
                </div>
            </template>
            <div class="flex justify-between"><span>الشحن</span><span x-text="$store.quick.quote ? (($store.quick.quote.shipping ?? 0) > 0 ? egp($store.quick.quote.shipping) : 'مجاني') : 'اختار المحافظة'"></span></div>
            <div class="flex justify-between border-t border-cream-300 pt-2 font-display text-base font-bold text-leaf">
                <span>الإجمالي</span>
                <span x-text="$store.quick.quote ? egp($store.quick.productsTotal + ($store.quick.quote.shipping || 0)) : egp($store.quick.productsTotal)"></span>
            </div>
            <p class="text-xs text-ink/60" x-show="$store.quick.quote?.delivery_time" x-text="'التوصيل خلال ' + $store.quick.quote?.delivery_time"></p>
        </div>

        <div class="mt-4"
             x-data="swipeConfirm()"
             @swipe-confirm="$store.quick.submit()"
             x-effect="
                if ($store.quick.sending) armLoading();
                else if (locked && !$store.quick.sending) { reset(); }
             "
             :data-disabled="!$store.quick.item || $store.quick.sending || !$store.quick.form.name || !$store.quick.form.phone || !$store.quick.form.governorate_id || !$store.quick.form.address"
             :class="{
                'swipe-confirm': true,
                'is-dragging': dragging,
                'is-ready': progress >= threshold,
                'is-loading': $store.quick.sending,
                'is-disabled': !$store.quick.item || $store.quick.sending || !$store.quick.form.name || !$store.quick.form.phone || !$store.quick.form.governorate_id || !$store.quick.form.address
             }"
             role="slider"
             tabindex="0"
             aria-valuemin="0"
             aria-valuemax="100"
             :aria-valuenow="Math.round(progress * 100)"
             aria-label="اسحب لتأكيد الطلب"
             @keydown.enter.prevent="if (!isDisabled()) { progress = 1; locked = true; $dispatch('swipe-confirm') }"
             @keydown.space.prevent="if (!isDisabled()) { progress = 1; locked = true; $dispatch('swipe-confirm') }">
            <div class="swipe-confirm-track" x-ref="track">
                <div class="swipe-confirm-fill" :style="`width: ${pct}`"></div>
                <p class="swipe-confirm-label" x-show="!$store.quick.sending">
                    <span x-show="progress < 0.15">اسحب لتأكيد الطلب</span>
                    <span x-show="progress >= 0.15 && progress < threshold" x-cloak>كمّل السحب…</span>
                    <span x-show="progress >= threshold" x-cloak>سيّب عشان يتأكد</span>
                </p>
                <p class="swipe-confirm-label" x-show="$store.quick.sending" x-cloak>
                    <span class="inline-flex items-center gap-2">
                        <span class="h-4 w-4 animate-spin rounded-full border-2 border-cream/40 border-t-cream"></span>
                        بنسجل طلبك…
                    </span>
                </p>
                <button type="button" class="swipe-confirm-knob" x-ref="knob" :style="knobStyle"
                        @pointerdown="onDown($event)" @touchstart.prevent="onDown($event)"
                        :disabled="$store.quick.sending || !$store.quick.item"
                        aria-hidden="true" tabindex="-1">
                        <x-icon name="next" class="h-5 w-5 swipe-confirm-arrow"/>
                    </button>
            </div>
            <p class="mt-2 text-center text-xs text-ink/55" x-show="!$store.quick.form.governorate_id || !$store.quick.form.address || !$store.quick.form.name || !$store.quick.form.phone">عبّي البيانات وبعدين اسحب للتأكيد</p>
        </div>
        @if ($governorates->isEmpty())
            <p class="mt-2 rounded-2xl border border-clay/30 bg-clay/10 px-3 py-2 text-sm text-clay">المحافظات لسه مش متفعّلة — كلمنا واتساب عشان نثبت الطلب.</p>
        @endif
        <div class="mt-2.5 flex gap-2 pb-4 md:pb-0">
            <a :href="$store.quick.item?.wa" target="_blank" rel="noopener" class="btn-wa h-12 flex-1">أو اطلب واتساب</a>
            <button type="button" @click="$store.quick.close()" class="btn h-12 border border-cream-400 px-5 text-ink">إلغاء</button>
        </div>
    </form>
</div>
