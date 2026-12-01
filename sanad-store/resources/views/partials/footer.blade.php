<footer class="mt-10 border-t border-cream/10">
    <div class="container grid gap-8 py-10 text-sm md:grid-cols-4">
        <div class="md:col-span-2">
            <div class="flex items-center gap-3">
                <img src="{{ asset('seed/logo.jpg') }}" alt="" class="h-11 w-11 rounded-full object-cover">
                <span class="font-display text-xl font-extrabold">{{ setting('store_name') }}</span>
            </div>
            <p class="mt-3 max-w-sm leading-7 text-cream/75">منتجات طبيعية مختارة بعناية ومتغلفة نضيف. الدفع عند الاستلام والتوصيل لكل مصر.</p>
        </div>
        <div>
            <h2 class="mb-3 font-display font-bold">المتجر</h2>
            <ul class="space-y-2 text-cream/75">
                <li><a href="{{ route('shop') }}" class="hover:text-gold-light">كل المنتجات</a></li>
                <li><a href="{{ route('offers') }}" class="hover:text-gold-light">العروض</a></li>
                <li><a href="{{ route('cart') }}" class="hover:text-gold-light">السلة</a></li>
            </ul>
        </div>
        <div>
            <h2 class="mb-3 font-display font-bold">كلمنا</h2>
            <ul class="space-y-2 text-cream/75">
                <li><a href="tel:{{ setting('phone') }}" class="hover:text-gold-light" dir="ltr">{{ setting('phone') }}</a></li>
                <li><a href="{{ wa_link() }}" target="_blank" rel="noopener" class="hover:text-gold-light">واتساب</a></li>
                @foreach (['facebook' => 'فيسبوك', 'instagram' => 'انستجرام', 'tiktok' => 'تيك توك'] as $k => $label)
                    @if (setting($k))<li><a href="{{ setting($k) }}" target="_blank" rel="noopener" class="hover:text-gold-light">{{ $label }}</a></li>@endif
                @endforeach
            </ul>
        </div>
    </div>
    <div class="border-t border-cream/10 py-5 text-center text-xs text-cream/50">© {{ date('Y') }} {{ setting('store_name') }}</div>
</footer>
