@extends('layouts.store')
@section('title', 'إيه المناسب ليك؟ | '.setting('store_name'))
@section('description', 'اختبار ذكي بشكل لعبة خفيفة: جاوب خطوة بخطوة وخذ ترشيح منتجات مناسب من سند.')

@section('content')
<div
    class="quiz-stage overflow-hidden pb-24 pt-6 md:pb-16 md:pt-10"
    x-data="herbQuiz(@js($questions), { resultUrl: @js(route('quiz.result')) })"
>
    <div class="container relative z-[1] max-w-2xl">
        <div class="mb-7 flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0 flex-1">
                <p class="quiz-badge inline-flex items-center gap-2 rounded-full px-3.5 py-1.5 text-[12px] font-extrabold">
                    <x-icon name="spark" class="h-4 w-4"/>
                    {{ !empty($aiEnabled) ? 'مهمة ذكية · ترشيح بالـ AI' : 'مهمة اختيار شخصي' }}
                </p>
                <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-cream md:text-[2.75rem] md:leading-tight">
                    إيه المناسب <span class="text-gold-light">ليك؟</span>
                </h1>
                <p class="mt-2.5 max-w-xl text-[15px] leading-7 text-cream/80">
                    جاوب الخطوات زي لعبة خفيفة — وكل إجابة بتقرّبك لترشيح أوضح من منتجات سند.
                    <span class="text-cream/50">للمساعدة في الاختيار، مش تشخيص طبي.</span>
                </p>
            </div>
            <div class="quiz-xp grid min-w-[8rem] place-items-center rounded-[22px] px-4 py-3.5 text-center">
                <x-icon name="trophy" class="mb-1 h-7 w-7 text-gold-light"/>
                <p class="text-[11px] font-extrabold tracking-wide text-cream/70">نقاطك</p>
                <p class="font-display text-3xl font-extrabold text-gold-light" x-text="xp">0</p>
            </div>
        </div>

        <div x-show="!done && !questions.length" x-cloak class="quiz-card rounded-[24px] p-7 text-center">
            <div class="mx-auto mb-3 grid h-14 w-14 place-items-center rounded-2xl bg-gold text-night">
                <x-icon name="spark" class="h-7 w-7"/>
            </div>
            <p class="font-display text-xl font-bold text-cream">الأسئلة لسه مش متسجلة على السيرفر</p>
            <p class="mt-2 text-sm text-cream/70">شغّل سيدر الاختبار، أو ادخل من لوحة التحكم → اختبار الهدف.</p>
            <a href="{{ route('shop') }}" class="btn-gold mt-5 inline-flex h-11 px-5">روح للمتجر</a>
        </div>

        <div x-show="!done && questions.length" x-cloak>
            <div class="quiz-hud mb-5 overflow-hidden rounded-[24px] p-4 md:p-5">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <p class="inline-flex items-center gap-2 text-sm font-extrabold text-gold-light">
                        <span class="grid h-6 w-6 place-items-center rounded-full bg-gold/20 text-[11px]">★</span>
                        <span x-text="levelLabel"></span>
                    </p>
                    <p class="rounded-full bg-night/50 px-3 py-1 text-xs font-bold text-cream/75 ring-1 ring-cream/10">
                        خطوة <span class="text-gold-light" x-text="Math.min(step + 1, visible.length || 1)"></span>
                        / <span x-text="visible.length || '—'"></span>
                    </p>
                </div>
                <div class="quiz-progress mb-4 h-3 overflow-hidden rounded-full">
                    <span class="block h-full rounded-full transition-all duration-500" :style="`width:${progress}%`"></span>
                </div>

                <div class="no-scrollbar flex gap-3 overflow-x-auto pb-1">
                    <template x-for="(q, i) in visible" :key="q.id">
                        <div class="flex min-w-[4.75rem] flex-col items-center gap-1.5">
                            <span
                                class="quiz-step relative grid h-12 w-12 place-items-center rounded-2xl text-[17px] font-extrabold transition duration-300"
                                :class="{ 'is-done': i < step, 'is-now': i === step }"
                                x-text="i < step ? '✓' : (i + 1)"
                            ></span>
                            <span
                                class="max-w-[4.8rem] truncate text-center text-[10px] font-extrabold"
                                :class="i === step ? 'text-gold-light' : (i < step ? 'text-leaf-400' : 'text-cream/40')"
                                x-text="q.step_label || ('خطوة ' + (i + 1))"
                            ></span>
                        </div>
                    </template>
                </div>
            </div>

            <div class="quiz-card rounded-[26px] p-5 md:p-6" :class="justPicked && 'is-flash'">
                <div class="mb-5 flex items-start gap-3.5">
                    <span class="grid h-13 w-13 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-gold-light to-gold font-display text-xl font-extrabold text-night shadow-lg shadow-gold/30" x-text="step + 1"></span>
                    <div class="min-w-0 pt-0.5">
                        <p class="text-[12px] font-extrabold tracking-wide text-gold-light">اختار الإجابة الأنسب ليك</p>
                        <h2 class="mt-1 font-display text-xl font-extrabold leading-snug text-cream md:text-[1.7rem]" x-text="current.question"></h2>
                    </div>
                </div>

                <div class="grid gap-3">
                    <template x-for="opt in visibleOptions" :key="opt._i">
                        <button
                            type="button"
                            @click="pick(opt._i)"
                            class="quiz-opt group flex w-full items-center gap-3 rounded-[18px] px-3.5 py-3.5 text-start transition duration-200 hover:-translate-y-0.5 active:scale-[0.99]"
                        >
                            <span class="quiz-opt__icon grid h-12 w-12 shrink-0 place-items-center rounded-2xl transition duration-200">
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
                            <span class="flex-1 text-[15px] font-bold leading-6 text-cream" x-text="opt.label"></span>
                            <span class="quiz-opt__xp rounded-full px-2.5 py-1 text-[11px] font-extrabold transition">+10</span>
                        </button>
                    </template>
                </div>

                <div class="mt-5 flex items-center justify-between gap-3 border-t border-cream/10 pt-4">
                    <button type="button" class="inline-flex items-center gap-1.5 rounded-full bg-cream/5 px-3 py-2 text-sm font-bold text-cream/70 ring-1 ring-cream/10 hover:bg-cream/10 hover:text-cream" x-show="step > 0" @click="back()">
                        <x-icon name="back" class="h-4 w-4"/> رجوع
                    </button>
                    <p class="ms-auto text-[12px] font-semibold text-gold-light/80">كل اختيار = +10 نقاط</p>
                </div>
            </div>
        </div>

        <div x-show="done" x-cloak class="mt-2">
            <div x-show="loading" class="quiz-card rounded-[26px] p-9 text-center">
                <div class="mx-auto mb-4 grid h-16 w-16 place-items-center rounded-full bg-gradient-to-br from-gold-light to-gold text-night shadow-lg shadow-gold/40 animate-pulse">
                    <x-icon name="spark" class="h-8 w-8"/>
                </div>
                <p class="font-display text-xl font-extrabold text-gold-light">بنجهّز ترشيحك…</p>
                <p class="mt-2 text-sm text-cream/70">{{ !empty($aiEnabled) ? 'الذكاء الاصطناعي بيرتّب الأنسب من الكتالوج' : 'بنرتّب الترشيح حسب هدفك' }}</p>
            </div>

            <div x-show="!loading && error" class="rounded-[20px] border border-clay/50 bg-clay/25 p-6 text-[#f0b4aa]" x-text="error"></div>

            <div x-show="!loading && result" class="space-y-5">
                <div class="quiz-win relative overflow-hidden rounded-[26px] p-7 text-center">
                    <div class="mx-auto mb-3 grid h-[4.25rem] w-[4.25rem] place-items-center rounded-full bg-gradient-to-br from-gold-light to-gold text-night shadow-xl shadow-gold/35">
                        <x-icon name="trophy" class="h-9 w-9"/>
                    </div>
                    <p class="text-xs font-extrabold tracking-wide text-gold-light" x-text="result?.source === 'gemini' ? 'مهمة مكتملة · ترشيح ذكي' : 'مهمة مكتملة'"></p>
                    <h2 class="mt-2 font-display text-2xl font-extrabold text-cream md:text-3xl" x-text="result?.summary"></h2>
                    <p class="mx-auto mt-3 max-w-lg text-[15px] leading-7 text-cream/85" x-show="result?.reason" x-text="result?.reason"></p>
                    <p class="mt-4 inline-flex items-center gap-2 rounded-full bg-night/55 px-4 py-2 text-sm font-extrabold text-gold-light ring-1 ring-gold/30">
                        <x-icon name="star" class="h-4 w-4"/> نقاطك: <span x-text="xp"></span>
                    </p>
                </div>

                <p class="rounded-[16px] border border-gold/40 bg-gold/15 px-4 py-3 text-sm text-cream" x-show="result?.caution" x-text="result?.caution"></p>

                <div class="space-y-3">
                    <template x-for="(p, i) in (result?.products || [])" :key="p.slug">
                        <a :href="p.url" class="quiz-prize flex gap-4 rounded-[20px] p-3.5 transition hover:-translate-y-0.5">
                            <div class="relative">
                                <img :src="p.cover" alt="" class="h-20 w-20 rounded-[14px] object-cover ring-2 ring-gold/30">
                                <span class="absolute -right-2 -top-2 grid h-7 w-7 place-items-center rounded-full bg-gradient-to-br from-gold-light to-gold font-display text-xs font-extrabold text-night shadow" x-text="i + 1"></span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <span class="text-[11px] font-extrabold text-gold-light">جائزة الترشيح</span>
                                <h3 class="font-display text-lg font-extrabold text-cream" x-text="p.name"></h3>
                                <p class="truncate text-sm text-cream/65" x-text="p.subtitle"></p>
                                <b class="mt-1 inline-block text-gold-light" x-text="p.price != null ? egp(p.price) : 'اسأل عن السعر'"></b>
                            </div>
                        </a>
                    </template>
                </div>

                <div class="quiz-hud rounded-[20px] p-4" x-show="result?.guide">
                    <p class="inline-flex items-center gap-1.5 text-xs font-extrabold text-gold-light"><x-icon name="cup" class="h-4 w-4"/> دليل مناسب ليك</p>
                    <a :href="result?.guide?.url" class="mt-1 block font-display text-lg font-extrabold text-cream hover:text-gold-light" x-text="result?.guide?.title"></a>
                    <p class="mt-1 text-sm text-cream/65" x-text="result?.guide?.excerpt"></p>
                </div>

                <div class="rounded-[20px] border border-gold/35 bg-gradient-to-l from-gold/20 to-leaf/20 p-4" x-show="result?.offer_hint || result?.offer">
                    <p class="inline-flex items-center gap-1.5 text-sm font-bold text-cream"><x-icon name="tag" class="h-4 w-4 text-gold-light"/><span x-text="result?.offer_hint || 'فيه عرض تجميع ممكن يناسبك'"></span></p>
                    <a x-show="result?.offer" :href="result?.offer?.url" class="mt-2 inline-flex text-sm font-extrabold text-gold-light underline" x-text="result?.offer ? ('شوف ' + result.offer.name) : ''"></a>
                </div>

                <div class="flex flex-wrap gap-3">
                    <a :href="result?.wa || '{{ wa_link() }}'" target="_blank" rel="noopener" class="btn-wa h-12 px-6"><x-icon name="wa"/>أكد الترشيح واتساب</a>
                    <button type="button" class="btn-ghost h-12 px-5" @click="restart()">أعد المهمة</button>
                    <a href="{{ route('compare') }}" class="btn-gold h-12 px-5">قارن</a>
                </div>
                <p class="text-xs leading-6 text-cream/50">{{ site_text('disclaimer') }}</p>
            </div>
        </div>
    </div>
</div>
@endsection
