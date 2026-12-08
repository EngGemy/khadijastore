@php
    $tip = \App\Support\ExperiencePack::seasonalTip();
@endphp

{{-- scroll progress --}}
<div class="xp-progress" data-xp-progress aria-hidden="true"><span></span></div>

{{-- seasonal tip (desktop / non-home soft strip) --}}
@unless (request()->routeIs('home'))
<div class="xp-seasonal border-b border-cream/10 bg-leaf/15 px-3 py-2 text-center text-[13px] leading-6" x-data x-show="!$store.experience?.hideSeasonal" x-cloak>
    <strong class="text-gold-light">{{ $tip['title'] }}:</strong>
    <span class="text-cream/85">{{ $tip['body'] }}</span>
    <a href="{{ url($tip['href']) }}" class="ms-2 font-bold underline underline-offset-2">{{ $tip['cta'] }}</a>
</div>
@endunless

{{-- accessibility + utilities FAB --}}
<div class="xp-dock" x-data x-cloak>
    <button type="button" class="xp-fab" @click="$store.experience.togglePanel()" :aria-expanded="$store.experience.panelOpen" aria-controls="xp-panel" aria-label="أدوات التجربة">
        <x-icon name="leaf" class="h-5 w-5"/>
    </button>

    <div id="xp-panel" class="xp-panel" x-show="$store.experience.panelOpen" x-transition.opacity.duration.200ms @click.outside="$store.experience.panelOpen = false" role="dialog" aria-label="أدوات الإتاحة والتجربة">
        <p class="mb-3 text-sm font-bold">تسهيل القراءة</p>
        <div class="flex flex-wrap gap-2">
            <button type="button" class="xp-chip" @click="$store.experience.setFont('md')">عادي</button>
            <button type="button" class="xp-chip" @click="$store.experience.setFont('lg')">أكبر</button>
            <button type="button" class="xp-chip" @click="$store.experience.setFont('xl')">أكبر جدًا</button>
        </div>
        <div class="mt-3 flex flex-wrap gap-2">
            <button type="button" class="xp-chip" @click="$store.experience.toggleContrast()" x-text="$store.experience.contrast ? 'تباين عادي' : 'تباين عالي'"></button>
            <button type="button" class="xp-chip" @click="$store.experience.toggleMotion()" x-text="$store.experience.reduceMotion ? 'تفعيل الحركة' : 'تقليل الحركة'"></button>
        </div>
        <div class="mt-4 space-y-2 border-t border-cream/10 pt-3">
            <button type="button" class="xp-link" @click="$store.experience.openRecent()">شوفت قبل كده</button>
            <button type="button" class="xp-link" @click="$store.experience.askPage()">اسأل عن الصفحة</button>
            <a href="{{ route('knowledge') }}" class="xp-link block">مركز المعرفة</a>
            <a href="{{ route('topics') }}" class="xp-link block">محاور المواضيع</a>
            <a href="{{ route('experience') }}" class="xp-link block">{{ \App\Support\ExperiencePack::count() }} ميزة تجربة</a>
        </div>
    </div>
</div>

<button type="button" class="xp-top" x-data x-cloak x-show="$store.experience.showTop" @click="window.scrollTo({ top: 0, behavior: $store.experience.reduceMotion ? 'auto' : 'smooth' })" aria-label="رجوع للأعلى">
    <x-icon name="next" class="h-5 w-5 -rotate-90"/>
</button>

{{-- recently viewed sheet --}}
<div class="xp-sheet-bg" x-data x-cloak x-show="$store.experience.recentOpen" x-transition.opacity @click="$store.experience.recentOpen = false"></div>
<aside class="xp-sheet" x-data x-cloak x-show="$store.experience.recentOpen" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-8 opacity-0" x-transition:enter-end="translate-y-0 opacity-100" role="dialog" aria-label="شوفت قبل كده">
    <div class="mb-3 flex items-center justify-between">
        <h2 class="font-display text-lg font-bold">شوفت قبل كده</h2>
        <button type="button" class="tap grid h-10 w-10 place-items-center rounded-full hover:bg-cream/10" @click="$store.experience.recentOpen = false" aria-label="إغلاق"><x-icon name="close" class="h-5 w-5"/></button>
    </div>
    <template x-if="!($store.experience.recent || []).length">
        <p class="text-sm text-cream/70">لسه مفيش تصفّح محفوظ. <a href="{{ route('shop') }}" class="underline">افتح المتجر</a></p>
    </template>
    <ul class="space-y-2">
        <template x-for="item in $store.experience.recent" :key="item.id">
            <li>
                <a :href="'/p/' + item.slug" class="flex items-center gap-3 rounded-2xl bg-cream/[.06] p-2 ring-1 ring-cream/10">
                    <img :src="item.cover" alt="" width="48" height="48" class="h-12 w-12 rounded-xl object-cover" loading="lazy">
                    <span class="line-clamp-2 flex-1 text-sm font-semibold" x-text="item.name"></span>
                </a>
            </li>
        </template>
    </ul>
</aside>

{{-- first-visit coach --}}
<div class="xp-coach" x-data x-cloak x-show="$store.experience.coachOpen" x-transition.opacity role="dialog" aria-label="جولة سريعة">
    <div class="xp-coach-card">
        <p class="text-xs font-bold text-gold-light">نصيحة <span x-text="($store.experience.coachStep + 1) + ' / 3'"></span></p>
        <p class="mt-2 font-display text-xl font-bold" x-text="$store.experience.coachTips[$store.experience.coachStep].title"></p>
        <p class="mt-2 text-sm leading-7 text-cream/80" x-text="$store.experience.coachTips[$store.experience.coachStep].body"></p>
        <div class="mt-5 flex gap-2">
            <button type="button" class="btn-ghost h-11 flex-1 px-4 text-sm" @click="$store.experience.skipCoach()">تخطي</button>
            <button type="button" class="btn-gold h-11 flex-1 px-4 text-sm" @click="$store.experience.nextCoach()" x-text="$store.experience.coachStep >= 2 ? 'يلا نبدأ' : 'التالي'"></button>
        </div>
    </div>
</div>

{{-- sticky help chip (desktop) --}}
<div class="xp-help-chip max-md:hidden" x-data x-cloak x-show="!$store.experience.coachOpen">
    <a href="{{ route('quiz') }}">اختبار</a>
    <a href="{{ route('compare') }}">قارن</a>
    <a href="{{ route('knowledge') }}">معرفة</a>
</div>
