{{-- «ثبّت التطبيق» — Android/Chrome native prompt, iOS step-by-step. Mobile only, home/shop/offers only. --}}
@if (request()->routeIs('home', 'shop', 'offers'))
<div x-data x-cloak x-show="$store.pwa.banner" data-install-banner
     x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-6 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
     x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="translate-y-4 opacity-0"
     class="install-banner fixed inset-x-3 z-[45] md:hidden" role="complementary" aria-label="تثبيت التطبيق">
    <div class="flex items-center gap-3 rounded-[22px] border border-gold/40 bg-night-700/95 p-3 pe-2 shadow-2xl shadow-black/60 backdrop-blur-xl">
        <img src="{{ asset('icons/icon-192.png') }}" alt="" width="48" height="48" class="h-12 w-12 shrink-0 rounded-2xl">
        <div class="min-w-0 flex-1">
            <p class="font-display text-[15px] font-bold leading-tight">ثبّت تطبيق {{ setting('store_name') }}</p>
            <p class="mt-0.5 text-xs leading-5 text-cream/70">اطلب أسرع من شاشة موبايلك، من غير تحميل</p>
        </div>
        <button type="button" @click="$store.pwa.install()" class="btn-gold h-10 shrink-0 px-4 text-sm">ثبّت</button>
        <button type="button" @click="$store.pwa.dismiss()" aria-label="لاحقًا" class="grid h-10 w-8 shrink-0 place-items-center text-cream/60"><x-icon name="close" class="h-4 w-4"/></button>
    </div>
</div>
@endif

{{-- iOS has no install prompt: show the 3 steps --}}
<div x-data x-cloak x-show="$store.pwa.iosHelp" class="fixed inset-0 z-[85] flex items-end justify-center md:hidden" role="dialog" aria-modal="true" aria-labelledby="ios-install-title" @keydown.escape.window="$store.pwa.iosHelp = false">
    <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" x-show="$store.pwa.iosHelp" x-transition.opacity @click="$store.pwa.iosHelp = false"></div>
    <div x-show="$store.pwa.iosHelp" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
         class="pb-safe relative w-full rounded-t-[28px] bg-cream px-5 pt-3 text-ink">
        <div class="mx-auto mb-4 h-1.5 w-11 rounded-full bg-cream-400"></div>
        <h2 id="ios-install-title" class="font-display text-xl font-bold text-leaf">ثبّت {{ setting('store_name') }} على الآيفون</h2>
        <ol class="mt-4 list-none space-y-3 text-[15px] leading-7">
            <li class="flex items-start gap-3"><span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-leaf font-display text-sm text-cream" aria-hidden="true">1</span><span>افتح الموقع من متصفح <b>Safari</b> واضغط على زر المشاركة <x-icon name="share" class="inline h-5 w-5 align-text-bottom text-leaf"/></span></li>
            <li class="flex items-start gap-3"><span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-leaf font-display text-sm text-cream" aria-hidden="true">2</span><span>اختار <b>«إضافة إلى الشاشة الرئيسية»</b></span></li>
            <li class="flex items-start gap-3"><span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-leaf font-display text-sm text-cream" aria-hidden="true">3</span><span>اضغط <b>«إضافة»</b> وهتلاقي أيقونة سند على شاشتك</span></li>
        </ol>
        <button type="button" @click="$store.pwa.iosHelp = false" class="btn-leaf mb-4 mt-5 h-13 w-full font-display">تمام</button>
    </div>
</div>
