@php
    $steps = [
        ['title' => 'اكسري الحبات وشيلي البذرة', 'body' => '٨–١٠ حبات. البذرة السودا مبتعملش رغوة — القشر هو الأساس.'],
        ['title' => 'انقعي القشر من بالليل', 'body' => 'في ٥٠٠ مل مية دافية ٨–١٢ ساعة.'],
        ['title' => 'اغلي عشان الرغوة — مش عشان الشرب', 'body' => '١٥–٢٠ دقيقة على نار هادية لحد ما المية تقل للنص. المية دي شامبو، متشربيهاش.'],
        ['title' => 'افركي وصفّي على الشعر', 'body' => 'افركي القشر جوّه المية، صفّي بقماش، دلّكي الفروة دقيقتين واشطفي. ابتعدي عن العين.'],
    ];
@endphp

<section id="reetha-prep" class="mt-12 scroll-mt-24" aria-labelledby="reetha-prep-title">
    <p class="eyebrow">استخدام خارجي فقط</p>
    <h2 id="reetha-prep-title" class="mt-1 font-display text-2xl font-bold md:text-3xl">تحضير شامبو الريتا — مش مشروب</h2>
    <p class="mt-3 max-w-3xl text-[15px] leading-8 text-ink/85">
        الريتا ثمرة صابون هندية. النقع والغلي عشان تطلع رغوة طبيعية للشعر والوش والبيت.
        <strong class="text-leaf">متتاكلش ومتتشرّبش.</strong>
        الريحة الحامضة واللون البني طبيعيين.
    </p>
    <ol class="mt-5 grid list-none gap-3 md:grid-cols-2">
        @foreach ($steps as $i => $step)
            <li class="flex gap-4 rounded-[20px] border border-gold/35 bg-gold/10 p-4 md:p-5">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-leaf font-display text-lg font-extrabold text-cream">{{ $i + 1 }}</span>
                <div>
                    <h3 class="font-display text-lg font-bold text-ink">{{ $step['title'] }}</h3>
                    <p class="mt-1 text-[15px] leading-7 text-ink/85">{{ $step['body'] }}</p>
                </div>
            </li>
        @endforeach
    </ol>
</section>
