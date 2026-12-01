{{-- mobile / tablet search: full-screen app-style sheet --}}
<div x-data x-cloak x-show="$store.search.open" x-transition.opacity.duration.200ms
     @keydown.escape.window="$store.search.hide()" role="dialog" aria-modal="true" aria-label="بحث"
     class="fixed inset-0 z-[75] bg-night/95 backdrop-blur-xl lg:hidden">
    <div class="container pt-[calc(env(safe-area-inset-top)+.75rem)]">
        <form action="{{ route('shop') }}" role="search" class="flex items-center gap-2">
            <label for="q-mobile" class="sr-only">دوّر على منتج</label>
            <div class="relative flex-1">
                <input id="q-mobile" name="q" type="search" enterkeyhint="search" autocomplete="off" placeholder="دوّر على منتج: جينسنج، بروبوليس، ماتشا…"
                       class="h-13 w-full rounded-2xl border-cream/20 bg-cream/5 pe-12 text-cream placeholder:text-cream/40 focus:border-gold focus:ring-gold">
                <button type="submit" aria-label="ابحث" class="absolute left-1.5 top-1.5 grid h-10 w-10 place-items-center rounded-xl bg-gold text-night"><x-icon name="search"/></button>
            </div>
            <button type="button" @click="$store.search.hide()" class="h-13 px-2 font-semibold text-cream/80">إلغاء</button>
        </form>

        @if ($navCategories->isNotEmpty())
            <p class="mb-3 mt-8 text-sm font-semibold text-cream/60">الأقسام</p>
            <div class="flex flex-wrap gap-2.5">
                @foreach ($navCategories as $c)
                    <a href="{{ route('shop', ['category' => $c->slug]) }}" class="rounded-full border border-cream/20 px-5 py-2.5 text-[15px] font-semibold active:bg-cream/10">{{ $c->name }}</a>
                @endforeach
            </div>
        @endif

        <p class="mb-3 mt-8 text-sm font-semibold text-cream/60">اختصارات</p>
        <div class="grid grid-cols-2 gap-3">
            <a href="{{ route('offers') }}" class="panel flex items-center gap-3 p-4 font-bold active:bg-cream/10"><x-icon name="tag" class="text-gold-light"/>العروض</a>
            <a href="{{ route('shop') }}" class="panel flex items-center gap-3 p-4 font-bold active:bg-cream/10"><x-icon name="grid" class="text-gold-light"/>كل المنتجات</a>
            <a href="tel:{{ setting('phone') }}" class="panel flex items-center gap-3 p-4 font-bold active:bg-cream/10"><x-icon name="phone" class="text-gold-light"/>اتصل بينا</a>
            <a href="{{ wa_link() }}" target="_blank" rel="noopener" class="panel flex items-center gap-3 p-4 font-bold active:bg-cream/10"><x-icon name="wa" class="text-wa"/>واتساب</a>
        </div>
        <div class="mt-6 flex justify-center gap-6 text-sm text-cream/60">
            <a href="{{ route('about') }}" class="py-2 hover:text-gold-light">من نحن</a>
            <a href="{{ route('contact') }}" class="py-2 hover:text-gold-light">الأسئلة الشائعة</a>
        </div>
    </div>
</div>
