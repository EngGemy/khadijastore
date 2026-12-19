@props(['product'])
@php
    $passport = \App\Support\ExperiencePack::herbPassport($product);
    $prep = \App\Support\ExperiencePack::prepDifficulty($product);
    $storage = \App\Support\ExperiencePack::storageTips($product);
    $pledges = array_slice(\App\Support\ExperiencePack::qualityPledges(), 0, 4);
@endphp

<section id="herb-passport" class="mt-12 scroll-mt-24" aria-labelledby="passport-title">
    <p class="eyebrow">هوية العشب</p>
    <h2 id="passport-title" class="mb-2 mt-1 font-display text-2xl font-bold md:text-3xl">بطاقة {{ $product->name }}</h2>
    <p class="mb-5 max-w-2xl text-sm leading-7 text-muted">زي متاجر الأعشاب العالمية: شكل النبات، المنشأ، والملمس الحسي في مكان واحد — من غير وعود طبية.</p>

    <div class="grid gap-4 lg:grid-cols-[1.2fr_.8fr]">
        <div class="cream-card overflow-hidden p-5 md:p-6">
            <dl class="divide-y divide-cream-400 text-[15px]">
                @foreach ($passport['rows'] as $row)
                    <div class="grid gap-1 py-3 sm:grid-cols-[9rem_1fr] sm:gap-4">
                        <dt class="text-muted">{{ $row['label'] }}</dt>
                        <dd class="font-semibold leading-7 text-ink">{{ $row['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
            <div class="mt-4 flex flex-wrap gap-2">
                <span class="rounded-full bg-leaf/10 px-3 py-1 text-[12px] font-bold text-leaf">{{ $prep['label'] }}</span>
                <span class="text-[13px] leading-6 text-muted">{{ $prep['hint'] }}</span>
            </div>
            <p class="mt-4 text-[12px] leading-6 text-muted">
                عايز تفاصيل دفعة معيّنة؟
                <a href="{{ wa_link('سؤال عن دفعة / نقاوة '.$product->name) }}" target="_blank" rel="noopener" class="font-bold text-gold-light underline underline-offset-2">اسأل واتساب</a>
            </p>
        </div>

        <div class="space-y-4">
            <div class="rounded-[20px] bg-white p-5 ring-1 ring-cream-400">
                <h3 class="font-display text-lg font-bold text-ink">{{ $storage['title'] }}</h3>
                <ul class="mt-3 space-y-2 text-sm leading-7 text-ink/85">
                    @foreach ($storage['tips'] as $tip)
                        <li class="flex gap-2"><span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-gold"></span><span>{{ $tip }}</span></li>
                    @endforeach
                </ul>
            </div>
            <div class="rounded-[20px] bg-leaf/10 p-5 ring-1 ring-leaf/20">
                <h3 class="font-display text-lg font-bold text-ink">تعهدات سند</h3>
                <ul class="mt-3 space-y-3">
                    @foreach ($pledges as $p)
                        <li>
                            <p class="text-sm font-bold text-gold-light">{{ $p['title'] }}</p>
                            <p class="mt-0.5 text-[13px] leading-6 text-ink/80">{{ $p['body'] }}</p>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('experience') }}" class="mt-4 inline-block text-[13px] font-bold text-leaf underline underline-offset-2">شوف كل ميزات التجربة ←</a>
            </div>
        </div>
    </div>
</section>
