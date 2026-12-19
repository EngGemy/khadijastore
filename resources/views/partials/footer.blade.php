<footer class="mt-6 border-t border-cream/10">
    {{-- ===== phones: app-style footer ===== --}}
    <div class="container space-y-6 pb-4 pt-8 md:hidden">
        {{-- brand --}}
        <div class="flex items-center gap-3.5">
            <img src="{{ asset('icons/icon-192.png') }}" alt="" width="56" height="56" loading="lazy" class="h-14 w-14 shrink-0 rounded-full object-cover ring-2 ring-gold/40">
            <div class="min-w-0">
                <p class="font-display text-2xl font-extrabold leading-none">{{ setting('store_name') }}</p>
                <p class="mt-1.5 text-[13px] leading-6 text-cream/65">{{ site_text('footer_text') }}</p>
            </div>
        </div>

        {{-- contact: big tap targets --}}
        <div class="grid grid-cols-2 gap-2.5">
            <a href="{{ wa_link() }}" target="_blank" rel="noopener" data-haptic class="btn-wa ah-press h-[3.25rem] gap-2 text-[15px]"><x-icon name="wa" class="h-5 w-5"/>كلمنا واتساب</a>
            <a href="tel:{{ setting('phone') }}" data-haptic class="ah-press flex h-[3.25rem] items-center justify-center gap-2 rounded-xl bg-cream/[.08] text-[15px] font-bold ring-1 ring-cream/15"><x-icon name="phone" class="h-5 w-5 text-gold-light"/><span dir="ltr">{{ setting('phone') }}</span></a>
        </div>

        {{-- shop chips (hidden inside the installed app: the tab bar already covers it) --}}
        <div class="app-hide">
            <p class="mb-2.5 text-[12px] font-bold tracking-wide text-gold-light">تسوّق بالقسم</p>
            <div class="flex flex-wrap gap-2">
                @foreach ($navCategories as $c)
                    <a href="{{ route('shop', ['category' => $c->slug]) }}" class="ah-press rounded-full bg-cream/[.07] px-4 py-2.5 text-[13.5px] font-semibold ring-1 ring-cream/10">{{ $c->name }}</a>
                @endforeach
                <a href="{{ route('offers') }}" class="ah-press rounded-full bg-gold px-4 py-2.5 text-[13.5px] font-bold text-night">العروض</a>
            </div>
        </div>

        {{-- info list --}}
        <ul class="divide-y divide-cream/10 overflow-hidden rounded-2xl bg-cream/[.06] ring-1 ring-cream/10">
            @foreach ([['blog', 'المدونة', 'cup'], ['catalog', 'كتالوج المنتجات', 'grid'], ['knowledge', 'مركز المعرفة', 'spark'], ['topics', 'محاور المواضيع', 'target'], ['experience', 'تجربة سند', 'leaf'], ['about', 'من نحن', 'leaf'], ['contact', 'الأسئلة الشائعة وتواصل', 'shield'], ['cart', 'السلة', 'cart']] as [$r, $label, $icon])
                <li><a href="{{ route($r) }}" @if ($r === 'cart') rel="nofollow" @endif class="ah-press flex h-14 items-center gap-3 px-4 text-[15px] font-semibold"><x-icon :name="$icon" class="h-5 w-5 text-gold-light"/><span class="flex-1">{{ $label }}</span><x-icon name="next" class="h-4 w-4 text-cream/40"/></a></li>
            @endforeach
        </ul>

        {{-- social + install --}}
        @php $socials = collect(['facebook' => 'فيسبوك', 'instagram' => 'انستجرام', 'tiktok' => 'تيك توك'])->filter(fn ($l, $k) => setting($k)); @endphp
        @if ($socials->isNotEmpty())
            <div class="flex flex-wrap gap-2">
                @foreach ($socials as $k => $label)
                    <a href="{{ setting($k) }}" target="_blank" rel="noopener me" class="ah-press rounded-full px-4 py-2 text-[13px] font-semibold text-cream/80 ring-1 ring-cream/20">{{ $label }}</a>
                @endforeach
            </div>
        @endif
        @if (visit_count_enabled())
            <p class="rounded-2xl bg-cream/[.06] px-4 py-3 text-center ring-1 ring-cream/10" aria-label="زيارات الموقع">
                <span class="block font-display text-2xl font-extrabold tabular-nums text-gold-light" dir="ltr">{{ visit_count() }}</span>
                <span class="mt-0.5 block text-[12px] font-semibold text-cream/65">زيارة للمتجر</span>
            </p>
        @endif
        <p class="border-t border-cream/10 pt-4 text-center text-[11px] leading-6 text-cream/40">© {{ date('Y') }} {{ setting('store_name') }}<br>{{ site_text('disclaimer') }}</p>
    </div>

    {{-- ===== tablet / desktop ===== --}}    <div class="container hidden gap-8 py-10 text-sm md:grid md:grid-cols-4">
        <div class="md:col-span-2">
            <div class="flex items-center gap-3">
                <img src="{{ asset('icons/icon-192.png') }}" alt="" width="44" height="44" loading="lazy" class="h-11 w-11 rounded-full object-cover">
                <span class="font-display text-xl font-extrabold">{{ setting('store_name') }}</span>
            </div>
            <p class="mt-3 max-w-sm leading-7 text-cream/75">{{ site_text('footer_text') }}</p>

            {{-- install the app (shown only where the browser / iOS can install it) --}}
            <button type="button" x-data x-cloak x-show="$store.pwa.canInstall" @click="$store.pwa.install()" class="btn-ghost mt-4 h-11 px-5 text-sm">
                <x-icon name="download" class="h-5 w-5"/>ثبّت تطبيق {{ setting('store_name') }} على موبايلك
            </button>
        </div>
        <div class="app-hide">
            <h2 class="mb-3 font-display font-bold">المتجر</h2>
            <ul class="space-y-2 text-cream/75">
                <li><a href="{{ route('shop') }}" class="hover:text-gold-light">كل المنتجات</a></li>
                <li><a href="{{ route('catalog') }}" class="hover:text-gold-light">كتالوج للمشاركة</a></li>
                @foreach ($navCategories as $c)
                    <li><a href="{{ route('shop', ['category' => $c->slug]) }}" class="hover:text-gold-light">{{ $c->name }}</a></li>
                @endforeach
                <li><a href="{{ route('offers') }}" class="hover:text-gold-light">العروض</a></li>
                <li><a href="{{ route('compare') }}" class="hover:text-gold-light">قارن الأعشاب</a></li>
                <li><a href="{{ route('quiz') }}" class="hover:text-gold-light">إيه المناسب ليك؟</a></li>
                <li><a href="{{ route('blog') }}" class="hover:text-gold-light">المدونة</a></li>
                <li><a href="{{ route('guides') }}" class="hover:text-gold-light">أدلة الاستخدام</a></li>
                <li><a href="{{ route('knowledge') }}" class="hover:text-gold-light">مركز المعرفة</a></li>
                <li><a href="{{ route('topics') }}" class="hover:text-gold-light">محاور المواضيع</a></li>
                <li><a href="{{ route('experience') }}" class="hover:text-gold-light">تجربة سند ({{ \App\Support\ExperiencePack::count() }} ميزة)</a></li>
                <li><a href="{{ route('cite') }}" class="hover:text-gold-light">اقتباس للمتجر</a></li>
                <li><a href="{{ route('cart') }}" rel="nofollow" class="hover:text-gold-light">السلة</a></li>
            </ul>
        </div>
        <div>
            <h2 class="mb-3 font-display font-bold">كلمنا</h2>
            <ul class="space-y-2 text-cream/75">
                <li><a href="tel:{{ setting('phone') }}" class="hover:text-gold-light" dir="ltr">{{ setting('phone') }}</a></li>
                <li><a href="{{ wa_link() }}" target="_blank" rel="noopener" class="hover:text-gold-light">واتساب</a></li>
                <li class="app-hide"><a href="{{ route('contact') }}" class="hover:text-gold-light">الأسئلة الشائعة</a></li>
                <li><a href="{{ route('about') }}" class="hover:text-gold-light">من نحن</a></li>
                @foreach (['facebook' => 'فيسبوك', 'instagram' => 'انستجرام', 'tiktok' => 'تيك توك'] as $k => $label)
                    @if (setting($k))<li><a href="{{ setting($k) }}" target="_blank" rel="noopener me" class="hover:text-gold-light">{{ $label }}</a></li>@endif
                @endforeach
            </ul>
        </div>
    </div>
    <div class="look-trust" aria-label="ضمانات سريعة">
        <span>الدفع عند الاستلام</span>
        <span>توصيل لكل المحافظات</span>
        <span>تغليف محكم</span>
    </div>
    <div class="hidden border-t border-cream/10 py-5 text-center text-xs text-cream/50 md:block">
        @if (visit_count_enabled())
            <span class="me-2 inline-flex items-center gap-1.5 rounded-full bg-cream/[.06] px-3 py-1 font-semibold text-cream/75 ring-1 ring-cream/10">
                <span class="tabular-nums text-gold-light" dir="ltr">{{ visit_count() }}</span>
                <span>زيارة للمتجر</span>
            </span>
        @endif
        © {{ date('Y') }} {{ setting('store_name') }} · {{ site_text('disclaimer') }}
    </div>
</footer>
