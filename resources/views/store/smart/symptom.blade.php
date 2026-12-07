@extends('layouts.store')
@section('title', 'مطابقة أعراض | ذكاء سند | '.setting('store_name'))
@section('description', 'صف إحساسك بكلماتك — وسند يقترح اتجاه أعشاب مناسب. مش تشخيص طبي.')

@section('content')
<div class="container max-w-2xl pb-24 pt-6 md:pb-16 md:pt-10" x-data="smartSymptomPage()">
    <p class="eyebrow">ذكاء سند</p>
    <h1 class="font-display text-3xl font-extrabold text-ink">مطابقة أعراض عامة</h1>
    <p class="mt-2 text-sm text-muted">اكتب إحساسك: تعب، قلق، نوم مش مظبوط… لو الأعراض مستمرة روح دكتور.</p>

    <form @submit.prevent="submit()" class="smart-panel mt-8 bg-white p-6">
        <label class="mb-2 block text-sm font-semibold text-ink" for="symptom-text">إحساسك أو عرضك العام</label>
        <textarea id="symptom-text" x-model="text" rows="5" maxlength="1000" required class="field-light h-auto w-full py-3" placeholder="مثال: بتعب بسرعة من الصبح ومش عارف أركز…"></textarea>
        <button type="submit" class="btn-gold mt-4 h-12 w-full" :disabled="loading" x-text="loading ? 'بنحلل…' : 'اقترح اتجاه'"></button>
    </form>

    <div class="smart-panel mt-6 bg-gold/10 p-5 ring-1 ring-gold/35" x-show="disclaimer" x-cloak>
        <p class="text-sm leading-7 text-ink" x-text="disclaimer"></p>
        <ul class="mt-4 space-y-2" x-show="slugs.length">
            <template x-for="slug in slugs" :key="slug">
                <li><a :href="'/p/' + slug" class="font-bold text-leaf hover:underline" x-text="slug"></a></li>
            </template>
        </ul>
    </div>
</div>
@endsection