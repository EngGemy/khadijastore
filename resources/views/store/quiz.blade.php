@extends('layouts.store')
@section('title', 'إيه المناسب ليك؟ | '.setting('store_name'))
@section('description', 'اختبار ذكي بشكل لعبة خفيفة: جاوب خطوة بخطوة وخذ ترشيح منتجات مناسب من سند.')

@section('content')
<div
    class="relative overflow-hidden pb-24 pt-6 md:pb-16 md:pt-10"
    x-data="herbQuiz(@js($questions), { resultUrl: @js(route('quiz.result')) })"
>
    <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
        <div class="absolute -left-20 top-10 h-56 w-56 rounded-full bg-gold/10 blur-3xl"></div>
        <div class="absolute -right-16 top-40 h-64 w-64 rounded-full bg-leaf/20 blur-3xl"></div>
    </div>

    <div class="container max-w-2xl">
        <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="inline-flex items-center gap-2 rounded-full bg-gold/15 px-3 py-1 text-[12px] font-bold text-gold-light ring-1 ring-gold/30">
                    <x-icon name="spark" class="h-4 w-4"/>
                    {{ !empty($aiEnabled) ? 'مهمة ذكية · ترشيح بالـ AI' : 'مهمة اختيار شخصي' }}
                </p>
                <h1 class="mt-3 font-display text-3xl font-extrabold md:text-4xl">إيه المناسب ليك؟</h1>
                <p class="mt-2 max-w-xl text-[15px] leading-7 text-cream/75">
                    جاوب الخطوات زي لعبة خفيفة — وكل إجابة بتقرّبك لترشيح أوضح من منتجات سند.
                    <span class="text-cream/55">للمساعدة في الاختيار، مش تشخيص طبي.</span>
                </p>
            </div>
            <div class="grid min-w-[7.5rem] place-items-center rounded-[20px] border border-gold/30 bg-gold/10 px-4 py-3 text-center">
                <x-icon name="trophy" class="mb-1 h-6 w-6 text-gold-light"/>
                <p class="text-[11px] font-bold text-cream/60">نقاطك</p>
                <p class="font-display text-2xl font-extrabold text-gold-light" x-text="xp">0</p>
            </div>
        </div>

        <div x-show="!done && !questions.length" x-cloak class="rounded-[22px] border border-gold/25 bg-gold/10 p-6 text-center">
            <x-icon name="spark" class="mx-auto mb-3 h-8 w-8 text-gold-light"/>
            <p class="font-display text-xl font-bold">الأسئلة لسه مش متسجلة على السيرفر</p>
            <p class="mt-2 text-sm text-cream/70">شغّل سيدر الاختبار، أو ادخل من لوحة التحكم → اختبار الهدف.</p>
            <a href="{{ route('shop') }}" class="btn-gold mt-4 inline-flex h-11 px-5">روح للمتجر</a>
        </div>

        <div x-show="!done && questions.length" x-cloak>
            <div class="mb-5 overflow-hidden rounded-[22px] border border-cream/10 bg-cream/[.04] p-4">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <p class="text-sm font-bold text-gold-light" x-text="levelLabel"></p>
                    <p class="text-xs font-semibold text-cream/60">
                        خطوة <span x-text="Math.min(step + 1, visible.length || 1)"></span>
                        من <span x-text="visible.length || '—'"></span>
                    </p>
                </div>
                <div class="mb-4 h-2.5 overflow-hidden rounded-full bg-cream/10">
                    <div class="h-full rounded-full bg-gradient-to-l from-gold via-gold-light to-leaf transition-all duration-500" :style="`width:${progress}%`"></div>
                </div>

                <div class="no-scrollbar flex gap-2.5 overflow-x-auto pb-1">
                    <template x-for="(q, i) in visible" :key="q.id">
                        <div class="flex min-w-[4.6rem] flex-col items-center gap-1.5">
                            <span
                                class="relative grid h-12 w-12 place-items-center rounded-2xl text-[18px] font-extrabold ring-1 transition duration-300"
                                :class="i < step ? 'bg-leaf text-cream ring-leaf/40' : (i === step ? 'bg-gold text-night ring-gold scale-110 shadow-lg shadow-gold/25' : 'bg-cream/5 text-cream/40 ring-cream/10')"
                                x-text="i < step ? '✓' : (i + 1)"
                            ></span>
                            <span class="max-w-[4.7rem] truncate text-center text-[10px] font-bold" :class="i === step ? 'text-gold-light' : 'text-cream/45'" x-text="q.step_label || ('خطوة ' + (i + 1))"></span>
                        </div>
                    </template>
                </div>
            </div>

            <div class="rounded-[24px] border border-cream/10 bg-gradient-to-b from-cream/[.07] to-transparent p-5 md:p-6" :class="justPicked && 'ring-2 ring-gold/50'">
                <div class="mb-5 flex items-start gap-3">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-gold font-display text-lg font-extrabold text-night" x-text="step + 1"></span>
                    <div>
                        <p class="text-[12px] font-bold text-gold-light">اختار الإجابة الأنسب ليك</p>
                        <h2 class="font-display text-xl font-bold leading-snug md:text-2xl" x-text="current.question"></h2>
                    </div>
                </div>

                <div class="grid gap-2.5">
                    <template x-for="opt in visibleOptions" :key="opt._i">
                        <button
                            type="button"
                            @click="pick(opt._i)"
                            class="group flex w-full items-center gap-3 rounded-[18px] border border-cream/15 bg-night/40 px-3.5 py-3.5 text-start transition hover:-translate-y-0.5 hover:border-gold/45 hover:bg-gold/10 active:scale-[0.99]"
                        >
                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-cream/10 text-gold-light ring-1 ring-cream/10 transition group-hover:bg-gold group-hover:text-night">
                                <span x-show="opt.icon === 'user'"><x-icon name="user" class="h-5 w-5"/></span>
                                <span x-show="opt.icon === 'flower'"><x-icon name="flower" class="h-5 w-5"/></span>
                                <span x-show="opt.icon === 'users'"><x-icon name="users" class="h-5 w-5"/></span>
                                <span x-show="opt.icon === 'flame'"><x-icon name="flame" class="h-5 w-5"/></span>
                                <span x-show="opt.icon === 'heart'"><x-icon name="heart" class="h-5 w-5"/></span>
                                <span x-show="opt.icon === 'bolt'"><x-icon name="bolt" class="h-5 w-5"/></span>
                                <span x-show="opt.icon === 'target'"><x-icon name="target" class="h-5 w-5"/></span>
                                <span x-show="opt.icon === 'moon'"><x-icon name="moon" class="h-5 w-5"/></span>
                                <span x-show="opt.icon === 'leaf'"><x-icon name="leaf" class="h-5 w-5"/></span>
                                <span x-show="opt.icon === 'check'"><x-icon name="check" class="h-5 w-5"/></span>
                                <span x-show="opt.icon === 'clock'"><x-icon name="clock" class="h-5 w-5"/></span>
                                <span x-show="opt.icon === 'shield'"><x-icon name="shield" class="h-5 w-5"/></span>
                                <span x-show="opt.icon === 'pill'"><x-icon name="pill" class="h-5 w-5"/></span>
                                <span x-show="opt.icon === 'root'"><x-icon name="root" class="h-5 w-5"/></span>
                                <span x-show="opt.icon === 'spoon'"><x-icon name="spoon" class="h-5 w-5"/></span>
                                <span x-show="opt.icon === 'cup'"><x-icon name="cup" class="h-5 w-5"/></span>
                                <span x-show="opt.icon === 'box'"><x-icon name="box" class="h-5 w-5"/></span>
                                <span x-show="opt.icon === 'spark'"><x-icon name="spark" class="h-5 w-5"/></span>
                                <span x-show="!opt.icon || opt.icon === 'star'"><x-icon name="star" class="h-5 w-5"/></span>
                            </span>
                            <span class="flex-1 text-[15px] font-semibold leading-6" x-text="opt.label"></span>
                            <span class="rounded-full bg-cream/5 px-2 py-1 text-[11px] font-bold text-gold-light opacity-70 transition group-hover:bg-gold group-hover:text-night group-hover:opacity-100">+10</span>
                        </button>
                    </template>
                </div>

                <div class="mt-5 flex items-center justify-between gap-3">
                    <button type="button" class="inline-flex items-center gap-1.5 text-sm font-semibold text-cream/60 hover:text-cream" x-show="step > 0" @click="back()">
                        <x-icon name="back" class="h-4 w-4"/> رجوع
                    </button>
                    <p class="ms-auto text-[12px] text-cream/45">كل اختيار = +10 نقاط</p>
                </div>
            </div>
        </div>

        <div x-show="done" x-cloak class="mt-2">
            <div x-show="loading" class="rounded-[24px] border border-gold/25 bg-gold/10 p-8 text-center">
                <div class="mx-auto mb-4 grid h-16 w-16 place-items-center rounded-full bg-gold text-night animate-pulse">
                    <x-icon name="spark" class="h-8 w-8"/>
                </div>
                <p class="font-display text-xl font-bold text-gold-light">بنجهّز ترشيحك…</p>
                <p class="mt-2 text-sm text-cream/70">{{ !empty($aiEnabled) ? 'الذكاء الاصطناعي بيرتّب الأنسب من الكتالوج' : 'بنرتّب الترشيح حسب هدفك' }}</p>
            </div>

            <div x-show="!loading && error" class="rounded-[20px] border border-clay/40 bg-clay/20 p-6 text-[#e8a091]" x-text="error"></div>

            <div x-show="!loading && result" class="space-y-5">
                <div class="relative overflow-hidden rounded-[24px] border border-gold/35 bg-gradient-to-br from-gold/20 via-night to-leaf/20 p-6 text-center">
                    <div class="mx-auto mb-3 grid h-16 w-16 place-items-center rounded-full bg-gold text-night">
                        <x-icon name="trophy" class="h-8 w-8"/>
                    </div>
                    <p class="text-xs font-bold text-gold-light" x-text="result?.source === 'gemini' ? 'مهمة مكتملة · ترشيح ذكي' : 'مهمة مكتملة'"></p>
                    <h2 class="mt-2 font-display text-2xl font-extrabold md:text-3xl" x-text="result?.summary"></h2>
                    <p class="mx-auto mt-3 max-w-lg text-[15px] leading-7 text-cream/80" x-show="result?.reason" x-text="result?.reason"></p>
                    <p class="mt-3 inline-flex items-center gap-2 rounded-full bg-night/50 px-3 py-1.5 text-sm font-bold text-gold-light">
                        <x-icon name="star" class="h-4 w-4"/> نقاطك: <span x-text="xp"></span>
                    </p>
                </div>

                <p class="rounded-[14px] border border-gold/30 bg-gold/10 px-4 py-3 text-sm" x-show="result?.caution" x-text="result?.caution"></p>

                <div class="space-y-3">
                    <template x-for="(p, i) in (result?.products || [])" :key="p.slug">
                        <a :href="p.url" class="flex gap-4 rounded-[20px] border border-cream/10 bg-cream/[.05] p-3 transition hover:border-gold/35 hover:bg-gold/5">
                            <div class="relative">
                                <img :src="p.cover" alt="" class="h-20 w-20 rounded-[14px] object-cover">
                                <span class="absolute -right-2 -top-2 grid h-7 w-7 place-items-center rounded-full bg-gold font-display text-xs font-extrabold text-night" x-text="i + 1"></span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <span class="text-[11px] font-bold text-gold-light">جائزة الترشيح</span>
                                <h3 class="font-display text-lg font-bold" x-text="p.name"></h3>
                                <p class="truncate text-sm text-cream/65" x-text="p.subtitle"></p>
                                <b class="mt-1 inline-block text-gold-light" x-text="p.price != null ? egp(p.price) : 'اسأل عن السعر'"></b>
                            </div>
                        </a>
                    </template>
                </div>

                <div class="rounded-[18px] border border-cream/10 bg-cream/[.04] p-4" x-show="result?.guide">
                    <p class="inline-flex items-center gap-1.5 text-xs font-bold text-gold-light"><x-icon name="cup" class="h-4 w-4"/> دليل مناسب ليك</p>
                    <a :href="result?.guide?.url" class="mt-1 block font-display text-lg font-bold hover:text-gold-light" x-text="result?.guide?.title"></a>
                    <p class="mt-1 text-sm text-cream/65" x-text="result?.guide?.excerpt"></p>
                </div>

                <div class="rounded-[18px] border border-gold/25 bg-gold/10 p-4" x-show="result?.offer_hint || result?.offer">
                    <p class="inline-flex items-center gap-1.5 text-sm font-semibold"><x-icon name="tag" class="h-4 w-4 text-gold-light"/><span x-text="result?.offer_hint || 'فيه عرض تجميع ممكن يناسبك'"></span></p>
                    <a x-show="result?.offer" :href="result?.offer?.url" class="mt-2 inline-flex text-sm font-bold text-gold-light underline" x-text="result?.offer ? ('شوف ' + result.offer.name) : ''"></a>
                </div>

                <div class="flex flex-wrap gap-3">
                    <a :href="result?.wa || '{{ wa_link() }}'" target="_blank" rel="noopener" class="btn-wa h-11 px-5"><x-icon name="wa"/>أكد الترشيح واتساب</a>
                    <button type="button" class="btn-ghost h-11 px-5" @click="restart()">أعد المهمة</button>
                    <a href="{{ route('compare') }}" class="btn-ghost h-11 px-5">قارن</a>
                </div>
                <p class="text-xs leading-6 text-cream/50">{{ site_text('disclaimer') }}</p>
            </div>
        </div>
    </div>
</div>
@endsection
