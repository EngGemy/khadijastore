@extends('layouts.store')
@section('title', 'إتمام الطلب | '.setting('store_name'))
@section('robots', 'noindex,nofollow')

@section('content')
<section class="container max-w-5xl py-8 md:py-12" x-data="checkout({{ $subtotal }})" x-init="quote($refs.gov.value)">
    <h1 class="h2 mb-6">بيانات التوصيل</h1>

    <div class="grid gap-6 md:grid-cols-[1.3fr_1fr]">
        <form method="POST" action="{{ route('checkout.store') }}" @submit="if (!sending) sending = true" class="space-y-4" novalidate x-ref="checkoutForm">
            @csrf
            <div>
                <label for="name" class="mb-1.5 block text-sm font-semibold">الاسم</label>
                <input id="name" name="name" x-model="name" value="{{ old('name') }}" autocomplete="name" required @class(['field', 'border-clay' => $errors->has('name')])>
                @error('name')<p class="mt-1 text-sm text-[#e8a091]">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="phone" class="mb-1.5 block text-sm font-semibold">رقم الموبايل</label>
                <input id="phone" name="phone" x-model="phone" value="{{ old('phone') }}" type="tel" inputmode="numeric" autocomplete="tel" dir="ltr" placeholder="01xxxxxxxxx" required @class(['field text-right', 'border-clay' => $errors->has('phone')])>
                @error('phone')<p class="mt-1 text-sm text-[#e8a091]">{{ $message }}</p>@enderror
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="gov" class="mb-1.5 block text-sm font-semibold">المحافظة</label>
                    <select id="gov" name="governorate_id" x-ref="gov" x-model="governorateId" @change="quote($event.target.value)" required @class(['field', 'border-clay' => $errors->has('governorate_id')])>
                        <option value="">اختار</option>
                        @foreach ($governorates as $g)<option value="{{ $g->id }}" @selected(old('governorate_id') == $g->id)>{{ $g->name }}</option>@endforeach
                    </select>
                    @error('governorate_id')<p class="mt-1 text-sm text-[#e8a091]">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="area" class="mb-1.5 block text-sm font-semibold">المنطقة</label>
                    <input id="area" name="area" value="{{ old('area') }}" class="field">
                </div>
            </div>
            <div>
                <label for="address" class="mb-1.5 block text-sm font-semibold">العنوان بالتفصيل</label>
                <input id="address" name="address" x-model="address" value="{{ old('address') }}" autocomplete="street-address" placeholder="الشارع، رقم العمارة، الدور" required @class(['field', 'border-clay' => $errors->has('address')])>
                @error('address')<p class="mt-1 text-sm text-[#e8a091]">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="notes" class="mb-1.5 block text-sm font-semibold">ملاحظات <span class="font-normal text-cream/50">(اختياري)</span></label>
                <textarea id="notes" name="notes" rows="2" class="field h-auto py-3">{{ old('notes') }}</textarea>
            </div>
            <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">

            <div class="flex items-center gap-3 rounded-2xl border border-gold/45 bg-gold/10 px-4 py-3.5 text-gold-light">
                <x-icon name="cash" class="h-7 w-7 shrink-0"/>
                <div><b class="block">الدفع عند الاستلام</b><span class="text-sm text-cream/80">بتدفع لما تستلم طلبك وتشوفه بعينك</span></div>
            </div>

            @if ($governorates->isEmpty())
                <p class="rounded-2xl border border-clay/40 bg-clay/15 px-4 py-3 text-sm text-[#e8a091]">المحافظات مش متفعّلة حاليًا — اطلب عبر واتساب لحد ما تتظبط.</p>
            @endif

            <div class="swipe-confirm swipe-confirm--gold"
                 :class="{ 'is-dragging': swipeDragging, 'is-ready': swipeProgress >= swipeThreshold, 'is-loading': sending, 'is-disabled': !canSwipe || sending }"
                 :data-disabled="!canSwipe || sending"
                 role="slider"
                 tabindex="0"
                 aria-valuemin="0"
                 aria-valuemax="100"
                 :aria-valuenow="Math.round(swipeProgress * 100)"
                 aria-label="اسحب لتأكيد الطلب"
                 @keydown.enter.prevent="canSwipe && !sending && confirmSwipe()"
                 @keydown.space.prevent="canSwipe && !sending && confirmSwipe()">
                <div class="swipe-confirm-track" x-ref="swipeTrack">
                    <div class="swipe-confirm-fill" :style="`width: ${Math.round(swipeProgress * 100)}%`"></div>
                    <p class="swipe-confirm-label" x-show="!sending">
                        <span x-show="swipeProgress < 0.15">اسحب لتأكيد الطلب · <span x-text="egp(total)"></span></span>
                        <span x-show="swipeProgress >= 0.15 && swipeProgress < swipeThreshold" x-cloak>كمّل السحب…</span>
                        <span x-show="swipeProgress >= swipeThreshold" x-cloak>سيّب عشان يتأكد</span>
                    </p>
                    <p class="swipe-confirm-label" x-show="sending" x-cloak>
                        <span class="inline-flex items-center gap-2">
                            <span class="h-4 w-4 animate-spin rounded-full border-2 border-night/30 border-t-night"></span>
                            بنسجل طلبك…
                        </span>
                    </p>
                    <button type="button" class="swipe-confirm-knob" x-ref="swipeKnob"
                            :style="swipeKnobStyle"
                            @pointerdown="swipeDown($event)" @touchstart.prevent="swipeDown($event)"
                            :disabled="!canSwipe || sending" aria-hidden="true" tabindex="-1">
                        <x-icon name="next" class="h-5 w-5 swipe-confirm-arrow"/>
                    </button>
                </div>
            </div>
            <button type="submit" class="sr-only" tabindex="-1">تأكيد</button>
            <p class="text-center text-xs text-cream/60">بنكلمك نأكد الطلب قبل ما يطلع</p>
        </form>

        <aside class="panel h-fit p-5 md:sticky md:top-24">
            <h2 class="mb-4 font-display text-lg font-bold">طلبك</h2>
            <ul class="space-y-3">
                @foreach ($lines as $l)
                    <li class="flex items-center gap-3">
                        <span class="relative"><img src="{{ $l['variant']->image_url }}" alt="" class="h-14 w-14 rounded-xl object-cover"><span class="absolute -left-1.5 -top-1.5 grid h-5 min-w-[20px] place-items-center rounded-full bg-gold px-1 text-[11px] font-bold text-night">{{ $l['qty'] }}</span></span>
                        <div class="min-w-0 flex-1">
                            <b class="block truncate text-sm">{{ $l['variant']->product->name }}</b>
                            <span class="text-xs text-cream/65">{{ $l['variant']->name }}</span>
                            @if (! empty($l['auto_offer']))
                                <span class="mt-0.5 inline-flex rounded-md bg-gold/25 px-1.5 py-0.5 text-[10px] font-bold text-gold-light">عرض تكميلي −{{ $l['discount_pct'] }}%</span>
                            @endif
                        </div>
                        <div class="text-left">
                            <b class="font-display">{{ egp($l['line']) }}</b>
                            @if (! empty($l['auto_offer']) && ($l['list_price'] ?? 0) > ($l['price'] ?? 0))
                                <span class="block text-[11px] text-cream/45 line-through">{{ egp($l['list_price'] * $l['qty']) }}</span>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4 space-y-2 border-t border-cream/10 pt-4 text-sm">
                <div class="flex justify-between"><span class="text-cream/75">المنتجات</span><span>{{ egp($subtotal) }}</span></div>
                <div class="flex justify-between"><span class="text-cream/75">الشحن</span><span x-text="shipping === null ? 'اختار المحافظة' : (shipping ? egp(shipping) : 'مجاني')"></span></div>
                <p class="text-xs text-cream/60" x-show="eta" x-text="'التوصيل خلال ' + eta"></p>
                <div class="flex justify-between pt-2 font-display text-lg font-extrabold"><span>الإجمالي</span><span class="text-gold-light" x-text="egp(total)"></span></div>
            </div>
        </aside>
    </div>
</section>
@endsection

@push('scripts')
<script>window.fbq && fbq('track', 'InitiateCheckout', { value: {{ $subtotal }}, currency: @json(currency_code()) });</script>
@endpush
