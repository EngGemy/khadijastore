@extends('layouts.store')
@section('title', 'ذكاء سند | '.setting('store_name'))
@section('description', 'مركز أدوات الذكاء في متجر سند: كويز، مقارنة، مسارات أهداف، ستّاك أعشاب، ومطابقة أعراض.')

@section('content')
<div class="container pb-24 pt-6 md:pb-16 md:pt-10">
    <p class="eyebrow">ذكاء سند</p>
    <h1 class="font-display text-3xl font-extrabold text-ink md:text-[2.5rem]">مركز الأدوات الذكية</h1>
    <p class="mt-3 max-w-2xl text-[15px] leading-7 text-muted">
        مساعدة في الاختيار والاستخدام — بلهجة مصرية واضحة. مش تشخيص طبي ولازم تستشير دكتور لو عندك حالة مزمنة.
    </p>

    <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @php
            $tools = [
                ['quiz', 'اختبار الهدف', 'جاوب خطوات خفيفة وخذ ترشيح منتجات.', 'spark'],
                ['compare', 'قارن منتجين', 'شوف الفرق حسب التأثير والشكل.', 'root'],
                ['smart.goals', 'مسارات الأهداف', 'طاقة، هدوء، أو حيوية — كل مسار يودّيك لمنتجات.', 'target'],
                ['smart.stack', 'ستّاك أعشاب', 'تركيبة مقترحة لأكتر من منتج بنفس الهدف.', 'box'],
                ['smart.symptom', 'مطابقة أعراض', 'صف إحساسك عام — وهنقترح اتجاه مناسب.', 'moon'],
                ['wishlist', 'مفضلتك', 'شوف اللي حفظته وارجع له بسرعة.', 'star'],
                ['shop', 'المتجر كامل', 'دوّر يدوي أو استخدم البحث الذكي من الشريط.', 'grid'],
            ];
        @endphp
        @foreach ($tools as [$route, $title, $desc, $icon])
            <a href="{{ route($route) }}" class="smart-panel card-lift flex flex-col gap-3 bg-white p-6">
                <span class="grid h-12 w-12 place-items-center rounded-2xl bg-leaf/10 text-leaf">
                    <x-icon :name="$icon" class="h-6 w-6"/>
                </span>
                <h2 class="font-display text-xl font-bold text-ink">{{ $title }}</h2>
                <p class="text-sm leading-7 text-muted">{{ $desc }}</p>
                <span class="mt-auto text-sm font-bold text-gold">ابدأ ←</span>
            </a>
        @endforeach
    </div>

    <section class="mt-12">
        <h2 class="font-display text-xl font-bold text-ink">كونسيرج الأعشاب</h2>
        <p class="mt-2 text-sm text-muted">زر «الشرارة» اللي تحت على الشاشة يفتح محادثة سريعة في أي صفحة.</p>
    </section>
</div>
@endsection