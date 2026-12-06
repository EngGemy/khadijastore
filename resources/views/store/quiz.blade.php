@extends('layouts.store')
@section('title', 'إيه المناسب ليك؟ | '.setting('store_name'))
@section('description', 'اختبار سريع يوجّهك بين الجينسنج والتونكات والماكا والهدوء — حسب هدفك وطريقتك.')

@section('content')
<div class="container max-w-2xl pb-24 pt-6 md:pb-16 md:pt-10"
     x-data="herbQuiz(@js($questions))">
    <p class="eyebrow">دليل اختيار شخصي</p>
    <h1 class="font-display text-3xl font-extrabold md:text-4xl">إيه المناسب ليك؟</h1>
    <p class="mt-2 text-[15px] leading-7 text-cream/75">جاوب كام سؤال وخد ترشيح مرتب. النتيجة للمساعدة في الاختيار — مش نصيحة طبية.</p>

    <template x-if="!done">
        <div class="mt-8">
            <div class="mb-4 h-2 overflow-hidden rounded-full bg-cream/10">
                <div class="h-full rounded-full bg-gold transition-all" :style="`width:${progress}%`"></div>
            </div>
            <p class="mb-2 text-sm text-cream/60" x-text="`سؤال ${step + 1} من ${questions.length}`"></p>
            <h2 class="font-display text-xl font-bold md:text-2xl" x-text="current.question"></h2>
            <div class="mt-5 space-y-2">
                <template x-for="(opt, i) in current.options" :key="i">
                    <button type="button" @click="pick(i)" class="flex w-full rounded-[16px] border border-cream/15 bg-cream/[.05] px-4 py-3.5 text-start text-[15px] font-semibold transition hover:border-gold/40 hover:bg-gold/10" x-text="opt"></button>
                </template>
            </div>
            <button type="button" class="mt-4 text-sm text-cream/60" x-show="step > 0" @click="back()">رجوع</button>
        </div>
    </template>

    <template x-if="done">
        <div class="mt-8">
            <div x-show="loading" class="panel p-8 text-center text-cream/70">بنرتّب الترشيح…</div>
            <div x-show="!loading && error" class="panel p-6 text-[#e8a091]" x-text="error"></div>
            <div x-show="!loading && result">
                <p class="text-sm font-semibold text-gold-light" x-text="result?.summary"></p>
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
                <div class="mt-6 flex flex-wrap gap-3">
                    <button type="button" class="btn-ghost h-11 px-5" @click="restart()">أعد الاختبار</button>
                    <a href="{{ route('compare') }}" class="btn-ghost h-11 px-5">قارن الترشيحات</a>
                </div>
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
        done: false,
        loading: false,
        error: null,
        result: null,
        get current() { return this.questions[this.step] || { question: '', options: [] }; },
        get progress() { return this.questions.length ? ((this.step) / this.questions.length) * 100 : 0; },
        pick(i) {
            this.answers[this.current.id] = i;
            if (this.step < this.questions.length - 1) this.step++;
            else this.submit();
        },
        back() { if (this.step > 0) this.step--; },
        restart() { this.step = 0; this.answers = {}; this.done = false; this.result = null; this.error = null; },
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
