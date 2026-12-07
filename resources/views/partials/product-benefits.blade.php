@php
    use App\Support\Audience;
    use App\Support\ProductBenefits;
    /** @var \App\Models\Product $product */
    $activeAudience = $audience ?? Audience::current() ?? Audience::MALE;
    $benefits = collect(ProductBenefits::forAudience($product->slug, $product->benefits ?? [], $activeAudience))->filter()->values();
    $total = $benefits->count();
    $grouped = $benefits->groupBy(fn ($b) => ProductBenefits::classify($b, $activeAudience));
    $focusCount = $grouped->get('sexual', collect())->count();
    $isFemale = $activeAudience === Audience::FEMALE;
    $sectionOrder = ProductBenefits::sectionOrder($activeAudience);
@endphp
@if ($total)
<section id="benefits" class="relative mt-12 scroll-mt-24" aria-labelledby="benefits-title">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="eyebrow">{{ $isFemale ? 'ليه تختاريه' : 'ليه تختاره' }}</p>
            <h2 id="benefits-title" class="mt-1 font-display text-2xl font-extrabold md:text-3xl">فوايد {{ $product->name }}</h2>
            <p class="mt-1.5 text-sm text-cream/65">
                <span class="font-bold text-gold-light">{{ $total }}</span> فايدة مقسّمة على سكاشن واضحة
                @if ($isFemale)
                    · صحة جنسية · بشرة · نفسية · طاقة · مناعة
                @elseif ($focusCount)
                    · منها <span class="font-bold text-gold-light">{{ $focusCount }}</span> للقدرة والحيوية الرجالية
                @endif
            </p>
        </div>
        <a href="{{ wa_link('عايز أستفسر عن فوايد '.$product->name) }}" target="_blank" rel="noopener" class="btn-wa h-11 px-4 text-sm"><x-icon name="wa" class="h-5 w-5"/>اسأل عن الروتين</a>
    </div>

    <nav class="no-scrollbar mb-5 flex gap-2 overflow-x-auto pb-1" aria-label="أقسام الفوايد">
        @foreach ($sectionOrder as $key)
            @php
                $items = $grouped->get($key, collect());
                $meta = ProductBenefits::metaFor($key, $activeAudience);
            @endphp
            @continue($items->isEmpty())
            <a href="#benefits-{{ $key }}"
               @class([
                   'shrink-0 rounded-full px-4 py-2.5 text-[13px] font-bold transition ring-1',
                   'bg-gold text-night ring-gold' => $key === 'sexual' && ! $isFemale,
                   'bg-rose text-cream ring-rose/40' => $key === 'sexual' && $isFemale,
                   'bg-gold/90 text-night ring-gold/50' => $key === 'skin',
                   'bg-rose-soft/80 text-night ring-rose/30' => $key === 'mental',
                   'bg-leaf text-cream ring-leaf/50' => $key === 'energy',
                   'bg-cream/10 text-cream ring-cream/15 hover:bg-cream/[.14]' => in_array($key, ['immunity', 'quality'], true),
               ])>
                {{ $meta['title'] }} · {{ $items->count() }}
            </a>
        @endforeach
    </nav>

    <div class="space-y-5">
        @foreach ($sectionOrder as $key)
            @php
                $items = $grouped->get($key, collect())->values();
                $meta = ProductBenefits::metaFor($key, $activeAudience);
            @endphp
            @continue($items->isEmpty())

            <article
                id="benefits-{{ $key }}"
                class="benefits-panel scroll-mt-28 overflow-hidden rounded-[24px] border"
                @class([
                    'border-gold/40 bg-gradient-to-br from-gold/20 via-night-700/80 to-night shadow-[0_0_0_1px_rgba(232,163,61,.12)]' => $key === 'sexual' && ! $isFemale,
                    'border-rose/35 bg-gradient-to-br from-rose/25 via-night-700/80 to-night' => $key === 'sexual' && $isFemale,
                    'border-gold/35 bg-gradient-to-br from-gold/18 via-rose-blush/10 to-night' => $key === 'skin',
                    'border-rose-soft/40 bg-gradient-to-br from-rose-soft/25 via-night-700/75 to-night' => $key === 'mental',
                    'border-leaf/40 bg-gradient-to-br from-leaf/35 via-night-700/70 to-night' => $key === 'energy',
                    'border-cream/20 bg-gradient-to-br from-cream/[.09] via-night-700/60 to-night' => $key === 'immunity' || $key === 'quality',
                ])
            >
                <header class="flex flex-wrap items-center gap-4 border-b border-cream/10 px-5 py-4 md:px-7 md:py-5">
                    <span @class([
                        'grid h-14 w-14 place-items-center rounded-2xl',
                        'bg-gold text-night' => $key === 'sexual' && ! $isFemale,
                        'bg-rose text-cream' => $key === 'sexual' && $isFemale,
                        'bg-gold text-night' => $key === 'skin',
                        'bg-rose-soft text-night' => $key === 'mental',
                        'bg-leaf text-cream' => $key === 'energy',
                        'bg-cream/15 text-gold-light' => $key === 'immunity' || $key === 'quality',
                    ])>
                        <x-icon :name="$meta['icon']" class="h-7 w-7"/>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[12px] font-bold tracking-wide text-gold-light">{{ $meta['eyebrow'] }}</p>
                        <h3 class="font-display text-xl font-extrabold md:text-2xl">{{ $meta['title'] }}</h3>
                        <p class="mt-0.5 text-[13px] text-cream/70">{{ $meta['hint'] }} · {{ $items->count() }} فايدة</p>
                    </div>
                    <span class="rounded-full bg-cream/10 px-3 py-1.5 font-display text-sm font-bold text-gold-light ring-1 ring-cream/15">{{ str_pad((string) $items->count(), 2, '0', STR_PAD_LEFT) }}</span>
                </header>

                <ul class="grid gap-2.5 p-4 sm:grid-cols-2 md:gap-3 md:p-6 lg:grid-cols-3">
                    @foreach ($items as $i => $b)
                        <li @class([
                            'group flex min-h-[5rem] items-start gap-3 rounded-[18px] p-3.5 ring-1 backdrop-blur-sm transition duration-300 hover:-translate-y-1',
                            'bg-night/40 ring-gold/25 hover:bg-gold/15 hover:ring-gold/50' => $key === 'sexual' && ! $isFemale,
                            'bg-night/40 ring-rose/30 hover:bg-rose/20 hover:ring-rose/45' => $key === 'sexual' && $isFemale,
                            'bg-night/40 ring-gold/20 hover:bg-gold/12 hover:ring-gold/40' => $key === 'skin',
                            'bg-night/38 ring-rose-soft/35 hover:bg-rose-soft/15 hover:ring-rose-soft/50' => $key === 'mental',
                            'bg-night/35 ring-leaf/25 hover:bg-leaf/25 hover:ring-leaf/50' => $key === 'energy',
                            'bg-cream/[.06] ring-cream/10 hover:bg-cream/[.1] hover:ring-gold/30' => $key === 'immunity' || $key === 'quality',
                        ])>
                            <span @class([
                                'mt-0.5 grid h-9 w-9 shrink-0 place-items-center rounded-full font-display text-[12px] font-extrabold',
                                'bg-gold text-night' => $key === 'sexual' && ! $isFemale,
                                'bg-rose text-cream' => $key === 'sexual' && $isFemale,
                                'bg-gold text-night' => $key === 'skin',
                                'bg-rose-soft text-night' => $key === 'mental',
                                'bg-leaf text-cream' => $key === 'energy',
                                'bg-cream/15 text-gold-light' => $key === 'immunity' || $key === 'quality',
                            ])>{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="pt-1 text-[13.5px] font-semibold leading-6 text-cream/95">{{ $b }}</span>
                        </li>
                    @endforeach
                </ul>
            </article>
        @endforeach
    </div>

    <p class="mt-5 text-center text-xs leading-6 text-cream/45">{{ site_text('disclaimer') }}</p>
</section>
@endif