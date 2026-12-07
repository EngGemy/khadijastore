@php
    use App\Support\Audience;
    use App\Support\ProductBenefits;
    use App\Support\ProductUsage;
    /** @var \App\Models\Product $product */
    /** @var int $index */
    $activeAudience = $audience ?? Audience::current() ?? Audience::MALE;
    $isFemale = $activeAudience === Audience::FEMALE;
    $minPrice = $product->activeVariants->pluck('price')->filter()->min();
    $audienceUsage = ProductUsage::forSlug($product->slug, $activeAudience);
    $howSteps = how_to_steps($isFemale ? ($audienceUsage['how_to_use'] ?? $product->how_to_use) : $product->how_to_use);
    $allBenefits = collect(ProductBenefits::forAudience($product->slug, $product->benefits ?? [], $activeAudience))->filter()->values();
    $byGroup = $allBenefits->groupBy(fn ($b) => ProductBenefits::classify($b, $activeAudience));
    $catalogSections = [
        'sexual' => $byGroup->get('sexual', collect())->take(5),
        'energy' => $byGroup->get('energy', collect())->take(3),
        'immunity' => $byGroup->get('immunity', collect())->take(3),
    ];
@endphp
<article id="p-{{ $product->slug }}" class="catalog-product break-inside-avoid scroll-mt-28" itemscope itemtype="https://schema.org/Product">
    <meta itemprop="name" content="{{ $product->name }}">
    @if ($product->description)<meta itemprop="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($product->description), 160) }}">@endif

    <div class="grid gap-5 overflow-hidden rounded-[22px] border border-cream/10 bg-cream/[.04] md:grid-cols-[minmax(0,0.92fr)_1.08fr] md:gap-0">
        {{-- Visual --}}
        <div class="relative aspect-[4/5] overflow-hidden bg-night-800 md:aspect-auto md:min-h-[420px]">
            <img src="{{ $product->cover }}" alt="{{ $product->name }}" width="720" height="900"
                 loading="{{ $index <= 2 ? 'eager' : 'lazy' }}" decoding="async"
                 @if ($index === 1) fetchpriority="high" @endif
                 itemprop="image"
                 class="catalog-product__img h-full w-full object-cover">
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-night/70 via-transparent to-night/20 md:bg-gradient-to-l md:from-transparent md:via-transparent md:to-night/25"></div>
            <span class="absolute right-4 top-4 grid h-11 w-11 place-items-center rounded-full bg-night/55 font-display text-sm font-extrabold text-gold-light ring-1 ring-gold/40 backdrop-blur-md" aria-hidden="true">{{ str_pad((string) $index, 2, '0', STR_PAD_LEFT) }}</span>
            @if ($product->badge)
                <span class="absolute left-4 top-4 rounded-full bg-clay px-3 py-1.5 text-[12px] font-bold text-white">{{ $product->badge }}</span>
            @endif
        </div>

        {{-- Copy: same semantic stack on every product --}}
        <div class="flex flex-col gap-5 p-5 md:p-7 lg:p-8">
            <header>
                @if ($product->category)
                    <p class="eyebrow">{{ $product->category->name }}</p>
                @endif
                <h3 class="mt-1 font-display text-[1.65rem] font-extrabold leading-tight md:text-[2rem]">{{ $product->name }}</h3>
                @if ($product->subtitle)
                    <p class="mt-1.5 text-[14px] leading-6 text-cream/70">{{ $product->subtitle }}</p>
                @endif
                <p class="mt-3 font-display text-xl font-bold text-gold-light" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
                    @if ($minPrice)
                        <meta itemprop="priceCurrency" content="EGP">
                        <meta itemprop="price" content="{{ $minPrice }}">
                        يبدأ من {{ money($minPrice) }}
                    @else
                        السعر على واتساب
                    @endif
                </p>
            </header>

            @if ($product->description)
            <section aria-labelledby="about-{{ $product->slug }}">
                <h4 id="about-{{ $product->slug }}" class="mb-2 text-[13px] font-bold tracking-wide text-gold-light">عن المنتج</h4>
                <p class="text-[15px] leading-8 text-cream/88" itemprop="description">{{ $product->description }}</p>
            </section>
            @endif

            @if ($allBenefits->isNotEmpty())
            <section aria-labelledby="benefits-{{ $product->slug }}" class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h4 id="benefits-{{ $product->slug }}" class="text-[13px] font-bold tracking-wide text-gold-light">الفوايد · {{ $allBenefits->count() }}</h4>
                    <div class="flex flex-wrap gap-1.5 text-[11px] font-bold">
                        @if ($isFemale)
                            <span class="rounded-full bg-gold/20 px-2 py-1 text-gold-light">جنسية {{ $byGroup->get('sexual', collect())->count() }}</span>
                            <span class="rounded-full bg-rose/25 px-2 py-1 text-cream">بشرة {{ $byGroup->get('skin', collect())->count() }}</span>
                            <span class="rounded-full bg-leaf/40 px-2 py-1 text-cream">نفسية {{ $byGroup->get('mental', collect())->count() }}</span>
                        @else
                            <span class="rounded-full bg-gold/20 px-2 py-1 text-gold-light">قدرة {{ $byGroup->get('sexual', collect())->count() }}</span>
                            <span class="rounded-full bg-leaf/40 px-2 py-1 text-cream">طاقة {{ $byGroup->get('energy', collect())->count() }}</span>
                            <span class="rounded-full bg-cream/10 px-2 py-1 text-cream/80">مناعة {{ $byGroup->get('immunity', collect())->count() }}</span>
                        @endif
                    </div>
                </div>
                @foreach ($catalogSections as $gKey => $preview)
                    @continue($preview->isEmpty())
                    @php $meta = ProductBenefits::metaFor($gKey, $activeAudience); @endphp
                    <div @class([
                        'rounded-[14px] border p-3',
                        'border-gold/30 bg-gold/10' => $gKey === 'sexual' && ! $isFemale,
                        'border-rose/30 bg-rose/15' => $gKey === 'sexual' && $isFemale,
                        'border-leaf/30 bg-leaf/20' => $gKey === 'energy',
                        'border-cream/15 bg-cream/[.06]' => $gKey === 'immunity',
                    ])>
                        <p class="mb-2 text-[12px] font-bold text-gold-light">{{ $meta['title'] }}</p>
                        <ul class="space-y-1.5">
                            @foreach ($preview as $b)
                                <li class="flex gap-2 text-[12.5px] font-semibold leading-5 text-cream/95">
                                    <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-gold"></span>
                                    <span>{{ $b }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
                <a href="{{ route('product', $product) }}#benefits" class="inline-flex text-[13px] font-bold text-gold-light hover:underline">شوف كل الفوايد بالتفصيل ←</a>
            </section>
            @endif

            @if ($howSteps)
            <section aria-labelledby="how-{{ $product->slug }}">
                <h4 id="how-{{ $product->slug }}" class="mb-2.5 text-[13px] font-bold tracking-wide text-gold-light">طريقة الاستخدام</h4>
                <ol class="space-y-2 rounded-[16px] border border-gold/20 bg-gold/[.08] p-3.5">
                    @foreach ($howSteps as $i => $step)
                        <li class="flex gap-2.5 text-[14px] leading-7 text-cream/90">
                            <b class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-leaf font-display text-[12px] text-cream">{{ $i + 1 }}</b>
                            <span class="pt-0.5">{{ $step }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>
            @endif

            <div class="catalog-actions mt-auto flex flex-wrap gap-2.5 pt-1">
                <a href="{{ route('product', $product) }}" class="btn-gold h-11 flex-1 px-4 text-sm sm:flex-none">شوف التفاصيل والطلب</a>
                <a href="{{ wa_link('عايز أستفسر عن '.$product->name.' من كتالوج سند') }}" target="_blank" rel="noopener" class="btn-wa h-11 flex-1 px-4 text-sm sm:flex-none"><x-icon name="wa" class="h-5 w-5"/>واتساب</a>
            </div>
        </div>
    </div>
</article>
