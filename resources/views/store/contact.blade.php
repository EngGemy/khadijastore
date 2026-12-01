@extends('layouts.store')
@use('App\Support\Seo')
@section('title', site_text('seo_title_contact'))
@section('description', 'كلم '.setting('store_name').' على واتساب أو تليفون '.setting('phone').'، وشوف إجابات أسئلة الدفع عند الاستلام والتوصيل لكل محافظات مصر.')

@push('jsonld')
    {{ Seo::script(['@context' => 'https://schema.org', '@type' => 'ContactPage', 'name' => 'تواصل مع '.setting('store_name'), 'url' => route('contact'), 'inLanguage' => 'ar-EG', 'about' => ['@id' => Seo::orgId()]]) }}
    @if ($faqLd = Seo::faq($faq)){{ Seo::script($faqLd) }}@endif
    {{ Seo::script(Seo::breadcrumbs([['الرئيسية', url('/')], ['تواصل', route('contact')]])) }}
@endpush

@section('content')
<section class="container max-w-3xl py-8 md:py-12">
    <h1 class="h2 mb-6">كلمنا</h1>
    <div class="grid gap-3 sm:grid-cols-2">
        <a href="{{ wa_link() }}" target="_blank" rel="noopener" class="card-lift flex items-center gap-4 rounded-3xl bg-wa p-6 text-white"><x-icon name="wa" class="h-10 w-10"/><div><b class="font-display text-xl">واتساب</b><span class="block" dir="ltr">{{ setting('phone') }}</span></div></a>
        <a href="tel:{{ setting('phone') }}" class="card-lift panel flex items-center gap-4 p-6"><x-icon name="phone" class="h-9 w-9 text-gold-light"/><div><b class="font-display text-xl">اتصل بينا</b><span class="block" dir="ltr">{{ setting('phone') }}</span></div></a>
    </div>

    {{-- «خلّينا نكلمك»: استشارة / مكالمة / متابعة طلب --}}
    <section id="callback" class="mt-10 scroll-mt-24" aria-labelledby="callback-title"
             x-data="callback(@js(['consultation', 'call', 'follow_up']), @js(setting('whatsapp')))">
        <div class="panel p-5 md:p-7">
            <template x-if="!done">
                <form @submit.prevent="submit()" novalidate class="space-y-6">
                    <div>
                        <h2 id="callback-title" class="font-display text-2xl font-bold">خلّينا نكلمك</h2>
                        <p class="mt-1 leading-7 text-cream/75">اختار اللي يناسبك، وقولنا الميعاد اللي يريحك.</p>
                    </div>

                    <div role="radiogroup" aria-label="نوع التواصل" class="grid gap-2 sm:grid-cols-3">
                        @foreach ([
                            ['consultation', 'استشارة', 'نرشح لك اللي يناسب احتياجك', 'leaf'],
                            ['call', 'مكالمة', 'نكلمك في الميعاد اللي تختاره', 'phone'],
                            ['follow_up', 'متابعة طلب', 'نطمّن على طلبك وتوصيله', 'truck'],
                        ] as [$val, $label, $hint, $icon])
                            <button type="button" role="radio" :aria-checked="form.type === '{{ $val }}'" @click="form.type = '{{ $val }}'"
                                    class="flex min-h-20 items-start gap-3 rounded-2xl border p-4 text-right transition duration-200 active:scale-[.98]"
                                    :class="form.type === '{{ $val }}' ? 'border-gold bg-gold/15 shadow-[0_0_0_3px_rgba(217,164,65,.22)]' : 'border-cream/10 bg-cream/[.04] hover:border-cream/30'">
                                <x-icon name="{{ $icon }}" class="mt-0.5 h-6 w-6 shrink-0 transition" ::class="form.type === '{{ $val }}' ? 'text-gold-light' : 'text-cream/55'"/>
                                <span><b class="block font-display text-base">{{ $label }}</b><span class="block text-sm leading-6 text-cream/70">{{ $hint }}</span></span>
                            </button>
                        @endforeach
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="cb-name" class="mb-1 block text-sm font-semibold">الاسم</label>
                            <input id="cb-name" x-model="form.name" autocomplete="name" class="field-light" :class="errors.name && 'border-[#F4A58F]'">
                            <p class="mt-1 text-sm text-[#F4A58F]" x-text="errors.name?.[0]"></p>
                        </div>
                        <div>
                            <label for="cb-phone" class="mb-1 block text-sm font-semibold">رقم الموبايل</label>
                            <input id="cb-phone" x-model="form.phone" type="tel" inputmode="numeric" autocomplete="tel" placeholder="01xxxxxxxxx" dir="ltr" class="field-light text-right" :class="errors.phone && 'border-[#F4A58F]'">
                            <p class="mt-1 text-sm text-[#F4A58F]" x-text="errors.phone?.[0]"></p>
                        </div>
                    </div>

                    <div>
                        <p id="cb-when-label" class="mb-2 text-sm font-semibold">إمتى يريحك نكلمك؟</p>
                        <div role="radiogroup" aria-labelledby="cb-when-label" class="flex flex-wrap gap-2">
                            @foreach (['now' => 'أقرب وقت', 'afternoon' => 'بعد الضهر', 'evening' => 'بالليل', 'tomorrow' => 'بكرة الصبح'] as $val => $label)
                                <button type="button" role="radio" :aria-checked="form.when === '{{ $val }}'" @click="form.when = '{{ $val }}'"
                                        class="h-11 rounded-full border px-4 text-sm font-bold transition duration-200 active:scale-95"
                                        :class="form.when === '{{ $val }}' ? 'border-gold bg-gold text-night' : 'border-cream/15 text-cream/85 hover:border-cream/35'">{{ $label }}</button>
                            @endforeach
                        </div>
                        <p class="mt-1 text-sm text-[#F4A58F]" x-text="errors.when?.[0]"></p>
                    </div>

                    <div x-show="form.type === 'follow_up'" x-transition.opacity x-cloak>
                        <label for="cb-order" class="mb-1 block text-sm font-semibold">رقم الطلب اللي عايز تتابعه</label>
                        <input id="cb-order" x-model="form.order_code" dir="ltr" placeholder="SND-XXXXXX" autocomplete="off" class="field-light text-right uppercase" :class="errors.order_code && 'border-[#F4A58F]'">
                        <p class="mt-1 text-sm text-cream/60">هتلاقيه في رسالة تأكيد الطلب.</p>
                        <p class="mt-1 text-sm text-[#F4A58F]" x-text="errors.order_code?.[0]"></p>
                    </div>

                    <div>
                        <label for="cb-msg" class="mb-1 block text-sm font-semibold">تحب تقولنا حاجة؟ <span class="font-normal text-cream/50">(اختياري)</span></label>
                        <textarea id="cb-msg" x-model="form.message" rows="3" maxlength="500" placeholder="مثلاً: عايز أعرف أنهي منتج يناسب الاستخدام اليومي…" class="field-light h-auto py-3"></textarea>
                        <p class="mt-1 text-sm text-[#F4A58F]" x-text="errors.message?.[0]"></p>
                    </div>

                    <input type="text" x-model="form.website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <button type="submit" class="btn-gold shine h-14 flex-1 font-display text-base" :disabled="sending">
                            <span x-show="!sending" x-text="cta"></span>
                            <span x-show="sending" x-cloak class="inline-flex items-center gap-2"><span class="h-4 w-4 animate-spin rounded-full border-2 border-night/40 border-t-night"></span>بنسجل طلبك…</span>
                        </button>
                        <a :href="waFallback()" target="_blank" rel="noopener" class="btn-ghost h-14 px-5 text-sm">أو ابعت واتساب</a>
                    </div>
                </form>
            </template>

            <template x-if="done">
                <div class="py-6 text-center" role="status" aria-live="polite">
                    <div class="relative mx-auto h-24 w-24">
                        <span class="absolute inset-0 animate-ping rounded-full border-2 border-gold opacity-40"></span>
                        <div class="grid h-full w-full animate-pop place-items-center rounded-full bg-gold shadow-[0_0_60px_rgba(217,164,65,.45)]"><x-icon name="check" class="h-12 w-12 text-night" stroke-width="2.6"/></div>
                    </div>
                    <h3 class="mt-6 font-display text-2xl font-bold" x-text="'تمام يا ' + done.name + '!'"></h3>
                    <p class="mt-2 leading-8 text-cream/85">استلمنا طلبك، وهنكلمك <b x-text="whenLabel(done.when)"></b> على <b dir="ltr" x-text="done.phone"></b>.</p>
                    <div class="mt-6 flex flex-wrap justify-center gap-3">
                        <a :href="waFallback(done)" target="_blank" rel="noopener" class="btn-wa h-12 px-5">ابعتلنا واتساب دلوقتي</a>
                        <button type="button" @click="reset()" class="btn-ghost h-12 px-5">طلب تاني</button>
                    </div>
                </div>
            </template>
        </div>
    </section>

    @if ($faq->isNotEmpty())
    <h2 class="mb-4 mt-10 font-display text-2xl font-bold">أسئلة بتتسأل كتير</h2>
    <div class="space-y-2">
        @foreach ($faq as $f)
            <details class="group rounded-2xl bg-cream/[.06]" @if ($loop->first) open @endif>
                <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 px-5 font-semibold [&::-webkit-details-marker]:hidden">{{ $f['q'] }}<span class="text-xl text-gold-light transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                <p class="px-5 pb-4 leading-8 text-cream/85">{{ $f['a'] }}</p>
            </details>
        @endforeach
    </div>
    @endif
    <a href="{{ route('about') }}" class="mt-8 inline-flex items-center gap-2 font-bold text-gold-light hover:underline">اعرف أكتر عن {{ setting('store_name') }}: الأقسام والأسعار والشحن ←</a>
</section>
@endsection
