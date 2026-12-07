{{-- شريط ترشيحات مخصّص --}}
<section class="section-cream border-t border-cream-400/40" aria-labelledby="smart-rail-title" x-data="smartRail()" x-init="load()">
    <div class="container">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="eyebrow text-gold">ذكاء سند</p>
                <h2 id="smart-rail-title" class="h2 text-leaf">اختيارات ليك</h2>
                <p class="mt-1 text-sm text-muted">حسب تفضيلاتك وآخر ما شوفته في المتجر.</p>
            </div>
            <a href="{{ route('smart.hub') }}" class="text-sm font-bold text-gold hover:underline">كل الأدوات</a>
        </div>

        <div x-show="loading" class="smart-panel animate-pulse p-8 text-center text-sm text-muted">بنجهّز ترشيحات…</div>

        <div x-show="!loading && !items.length" x-cloak>
            @include('partials.smart.empty-guide', [
                'kind' => 'default',
                'title' => 'لسه مفيش ترشيحات',
                'body' => 'تصفّح شوية منتجات أو جاوب كويز سريع — ونظبطلك الشريط.',
                'cta' => 'ابدأ الكويز',
                'href' => route('quiz'),
            ])
        </div>

        <div x-show="items.length" x-cloak class="no-scrollbar -mx-4 flex snap-x gap-3 overflow-x-auto px-4 md:mx-0 md:grid md:grid-cols-4 md:gap-5 md:overflow-visible md:px-0">
            <template x-for="item in items" :key="item.slug">
                <a
                    :href="'/p/' + item.slug"
                    class="smart-rail-card w-[72%] shrink-0 snap-start overflow-hidden rounded-[20px] bg-white shadow-card ring-1 ring-cream-300/70 transition hover:-translate-y-0.5 md:w-auto"
                >
                    <span class="block aspect-square overflow-hidden bg-cream-200">
                        <img :src="item.cover" :alt="item.name" loading="lazy" class="h-full w-full object-cover">
                    </span>
                    <span class="block p-4 font-display text-[15px] font-bold leading-snug text-ink" x-text="item.name"></span>
                </a>
            </template>
        </div>
    </div>
</section>