@extends('layouts.store')
@section('title', 'إيه المناسب ليك؟ | '.setting('store_name'))
@section('description', 'اختبار ذكي: راجل ولا ست، هدفك انتصاب أو طاقة أو هدوء — وترشيح منتجات مناسب من كتالوج سند.')

@section('content')
<div class="container max-w-2xl pb-24 pt-6 md:pb-16 md:pt-10"
     x-data="herbQuiz(@js($questions))">
    <p class="eyebrow">{{ !empty($aiEnabled) ? 'ترشيح بالذكاء الاصطناعي' : 'دليل اختيار شخصي' }}</p>
    <h1 class="font-display text-3xl font-extrabold md:text-4xl">إيه المناسب ليك؟</h1>
    <p class="mt-2 text-[15px] leading-7 text-cream/75">
        أسئلة عن الجنس والهدف والصحة الجنسية/العامة — وبعدها ترشيح مرتب من منتجات سند.
        النتيجة للمساعدة في الاختيار، مش تشخيص طبي.
    </p>

    <template x-if="!done">
        <div class="mt-8">
            <div class="mb-4 h-2 overflow-hidden rounded-full bg-cream/10">
                <div class="h-full rounded-full bg-gold transition-all" :style="`width:${progress}%`"></div>
            </div>
            <p class="mb-2 text-sm text-cream/60" x-text="`سؤال ${step + 1} من ${visible.length}`"></p>
            <h2 class="font-display text-xl font-bold md:text-2xl" x-text="current.question"></h2>
            <div class="mt-5 space-y-2">
                <template x-for="opt in visibleOptions" :key="opt._i">
                    <button type="button" @click="pick(opt._i)" class="flex w-full rounded-[16px] border border-cream/15 bg-cream/[.05] px-4 py-3.5 text-start text-[15px] font-semibold transition hover:border-gold/40 hover:bg-gold/10" x-text="opt.label"></button>
                </template>
            </div>
            <button type="button" class="mt-4 text-sm text-cream/60" x-show="step > 0" @click="back()">رجوع</button>
        </div>
    </template>

    <template x-if="done">
        <div class="mt-8">
            <div x-show="loading" class="panel space-y-3 p-8 text-center text-cream/70">
                <p class="font-display text-lg text-gold-light">بنحلّل إجاباتك…</p>
                <p class="text-sm">{{ !empty($aiEnabled) ? 'الذكاء الاصطناعي بيرتّب الأنسب من الكتالوج' : 'بنرتّب الترشيح حسب هدفك' }}</p>
            </div>
            <div x-show="!loading && error" class="panel p-6 text-[#e8a091]" x-text="error"></div>
            <div x-show="!loading && result">
                <p class="text-xs font-semibold uppercase tracking-wide text-cream/50" x-text="result?.source === 'gemini' ? 'ترشيح ذكي' : 'ترشيح حسب القواعد'"></p>
                <h2 class="mt-1 font-display text-2xl font-bold text-gold-light" x-text="result?.summary"></h2>
                <p class="mt-3 text-[15px] leading-7 text-cream/80" x-show="result?.reason" x-text="result?.reason"></p>
                <p class="mt-3 rounded-[14px] border border-gold/30 bg-gold/10 px-4 py-3 text-sm text-cream/90" x-show="result?.caution" x-text="result?.caution"></p>

                <div class="mt-6 space-y-3">
                    <template x-for="(p, i) in (result?.products || [])" :key="p.slug">
                        <a :href="p.url" class="flex gap-4 rounded-[20px] border border-cream/10 bg-cream/[.05] p-3 transition hover:border-gold/35">
                            <img :src="p.cover" alt="" class="h-20 w-20 rounded-[14px] object-cover">
                            <div class="min-w-0 flex-1">
                                <span class="text-[11px] font-bold text-gold-light" x-text="'ترشيح ' + (i + 1)"></span>
                                <h3 class="font-display text-lg font-bold" x-text="p.name"></h3>
                                <p class="truncate text-sm text-cream/65" x-text="p.subtitle"></p>
                                <b class="mt-1 inline-block text-gold-light" x-text="p.price != null ? egp(p.price) : 'اسأل عن السعر'"></b>
                            </div>
                        </a>
                    </template>
                </div>

                <div class="mt-5 rounded-[18px] border border-cream/10 bg-cream/[.04] p-4" x-show="result?.guide">
                    <p class="text-xs font-bold text-gold-light">دليل مناسب ليك</p>
                    <a :href="result?.guide?.url" class="mt-1 block font-display text-lg font-bold hover:text-gold-light" x-text="result?.guide?.title"></a>
                    <p class="mt-1 text-sm text-cream/65" x-text="result?.guide?.excerpt"></p>
                </div>

                <div class="mt-4 rounded-[18px] border border-gold/25 bg-gold/10 p-4" x-show="result?.offer_hint || result?.offer">
                    <p class="text-sm font-semibold" x-text="result?.offer_hint || 'فيه عرض تجميع ممكن يناسبك'"></p>
                    <a x-show="result?.offer" :href="result?.offer?.url" class="mt-2 inline-flex text-sm font-bold text-gold-light underline" x-text="result?.offer ? ('شوف ' + result.offer.name) : ''"></a>
                </div>

                <div class="mt-6 flex flex-wrap gap-3">
                    <a :href="result?.wa || '{{ wa_link() }}'" target="_blank" rel="noopener" class="btn-wa h-11 px-5">أكد الترشيح واتساب</a>
                    <button type="button" class="btn-ghost h-11 px-5" @click="restart()">أعد الاختبار</button>
                    <a href="{{ route('compare') }}" class="btn-ghost h-11 px-5">قارن</a>
                </div>
                <p class="mt-6 text-xs leading-6 text-cream/50">{{ site_text('disclaimer') }}</p>
            </div>
        </div>
    </template>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('herbQuiz', (questions) => ({
        questions,
        step: 0,
        answers: {},
        values: {},
        done: false,
        loading: false,
        error: null,
        result: null,
        isVisible(q) {
            const rule = q.show_if;
            if (!rule || typeof rule !== 'object') return true;
            return Object.entries(rule).every(([key, allowed]) => {
                const v = this.values[key];
                return Array.isArray(allowed) ? allowed.includes(v) : allowed === v;
            });
        },
        get visible() { return this.questions.filter((q) => this.isVisible(q)); },
        get current() { return this.visible[this.step] || { question: '', options: [] }; },
        get visibleOptions() {
            const gender = this.values.gender;
            return (this.current.options || [])
                .map((opt, i) => ({ ...opt, _i: i }))
                .filter((opt) => !opt.for_gender || !gender || gender === 'unspecified' || opt.for_gender === gender);
        },
        get progress() { return this.visible.length ? (this.step / this.visible.length) * 100 : 0; },
        pick(i) {
            const q = this.current;
            this.answers[q.id] = i;
            const opt = q.options?.[i];
            if (q.key) this.values[q.key] = opt?.value ?? opt?.label ?? null;
            // Drop answers for questions that become hidden after this choice
            const keep = new Set(this.visible.map((x) => x.id));
            keep.add(q.id);
            Object.keys(this.answers).forEach((id) => {
                if (!keep.has(Number(id)) && !this.questions.find((qq) => qq.id === Number(id) && this.isVisible(qq))) {
                    // rebuild keep after value update
                }
            });
            this.pruneHiddenAnswers();
            if (this.step < this.visible.length - 1) this.step++;
            else this.submit();
        },
        pruneHiddenAnswers() {
            const visibleIds = new Set(this.questions.filter((q) => this.isVisible(q)).map((q) => q.id));
            Object.keys(this.answers).forEach((id) => {
                if (!visibleIds.has(Number(id))) {
                    delete this.answers[id];
                    const q = this.questions.find((x) => x.id === Number(id));
                    if (q?.key) delete this.values[q.key];
                }
            });
        },
        back() { if (this.step > 0) this.step--; },
        restart() {
            this.step = 0; this.answers = {}; this.values = {};
            this.done = false; this.result = null; this.error = null;
        },
        async submit() {
            this.done = true; this.loading = true; this.error = null;
            try {
                const { data } = await axios.post('{{ route('quiz.result') }}', { answers: this.answers });
                this.result = data;
            } catch (e) {
                this.error = e.response?.data?.message || 'حصلت مشكلة، جرّب تاني';
            } finally { this.loading = false; }
        },
    }));
});
</script>
@endpush
