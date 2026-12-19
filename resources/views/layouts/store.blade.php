@use('App\Support\Seo')
@use('App\Support\Splash')
@php
    $pageTitle = title_limit(trim($__env->yieldContent('title')) ?: setting('store_name').' | '.setting('tagline'), 60);
    $pageDesc = title_limit(trim($__env->yieldContent('description')) ?: seo_text('seo_description'), 160);
    $pageImage = abs_url(trim($__env->yieldContent('og_image')) ?: asset('seed/products/hero.jpg'));
    $canonical = trim($__env->yieldContent('canonical')) ?: url()->current();
    $robots = trim($__env->yieldContent('robots')) ?: 'index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1';
    $ogType = trim($__env->yieldContent('og_type')) ?: 'website';
    $ogAlt = title_limit(trim($__env->yieldContent('og_image_alt')) ?: $pageTitle, 90);
    $fonts = 'https://fonts.googleapis.com/css2?family=Cairo:wght@500;600;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap';
    $themeLight = ! request()->routeIs('home');
@endphp
<!doctype html>
<html lang="ar-EG" dir="rtl" @class(['theme-light' => $themeLight, 'theme-femme' => ($audience ?? null) === 'female', 'audience-female' => ($audience ?? null) === 'female', 'audience-male' => ($audience ?? null) === 'male'])>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>
        (function () {
            try {
                var a = localStorage.getItem('sanad_audience');
                if (a !== 'male' && a !== 'female') return;
                var h = document.documentElement;
                h.dataset.audience = a;
                h.classList.add('audience-' + a);
                if (a === 'female') h.classList.add('theme-femme');
                document.cookie = 'sanad_audience=' + a + ';path=/;max-age=31536000;SameSite=Lax';
            } catch (e) {}
        })();
    </script>

    {{-- ===== SEO core ===== --}}
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDesc }}">
    @if ($kw = seo_text('seo_keywords'))<meta name="keywords" content="{{ $kw }}">@endif
    <meta name="robots" content="{{ $robots }}">
    <link rel="canonical" href="{{ $canonical }}">
    <link rel="alternate" hreflang="ar-EG" href="{{ $canonical }}">
    <link rel="alternate" hreflang="x-default" href="{{ $canonical }}">
    @stack('alternate')
    <meta name="author" content="{{ setting('store_name') }}">
    @if ($v = setting('google_site_verification'))<meta name="google-site-verification" content="{{ $v }}">@endif
    @if ($v = setting('bing_site_verification'))<meta name="msvalidate.01" content="{{ $v }}">@endif

    {{-- ===== Geo targeting: Egypt ===== --}}
    <meta name="geo.region" content="EG">
    <meta name="geo.placename" content="مصر">
    <meta name="distribution" content="global">
    <meta name="target" content="all">

    {{-- ===== Open Graph / Twitter ===== --}}
    <meta property="og:site_name" content="{{ setting('store_name') }}">
    <meta property="og:locale" content="ar_EG">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDesc }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $pageImage }}">
    <meta property="og:image:alt" content="{{ $ogAlt }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDesc }}">
    <meta name="twitter:image" content="{{ $pageImage }}">
    @stack('og')

    {{-- ===== AI answer engines: machine-readable summary of the store ===== --}}
    <link rel="alternate" type="text/plain" href="{{ url('/llms.txt') }}" title="LLMs.txt">
    <link rel="alternate" type="text/plain" href="{{ url('/ai.txt') }}" title="ai.txt">
    <link rel="alternate" type="application/atom+xml" href="{{ url('/feed.xml') }}" title="{{ setting('store_name') }} — المدونة">
    <link rel="sitemap" type="application/xml" href="{{ url('/sitemap.xml') }}">

    {{-- ===== Installable app (PWA) + mobile chrome ===== --}}
    <link rel="manifest" href="{{ route('manifest') }}">
    <meta name="theme-color" content="{{ ($audience ?? null) === 'female' ? '#F6E8EC' : ($themeLight ? '#F2F0EA' : '#141F16') }}">
    <meta name="color-scheme" content="{{ $themeLight || ($audience ?? null) === 'female' ? 'light' : 'dark' }}">
    <meta name="application-name" content="{{ setting('store_name') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ setting('store_name') }}">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="format-detection" content="telephone=no">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('icons/favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('icons/favicon-48.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    {{ Splash::links() }}

    {{-- ===== Fonts (non-blocking) ===== --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="{{ $fonts }}">
    <link rel="stylesheet" href="{{ $fonts }}" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="{{ $fonts }}"></noscript>
    <script>window.SANAD_MONEY_SUFFIX = @json(' '.currency_symbol()); window.SANAD_CURRENCY = @json(currency_code());</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- instant navigation: browsers that support it prefetch the next page on hover / touch --}}
    <script type="speculationrules">{"prefetch":[{"where":{"and":[{"href_matches":"/*"},{"not":{"href_matches":["/cart*","/checkout*","/order/*","/admin*","/livewire*","/shipping*","/offline","/*.md","/*.txt","/*.xml"]}}]},"eagerness":"moderate"}]}</script>

    {{-- ===== Structured data ===== --}}
    {{ Seo::script(Seo::site()) }}
    @stack('jsonld')

    @if ($pixel = setting('meta_pixel_id'))
        <script>
            !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', @json($pixel)); fbq('track', 'PageView');
        </script>
    @endif
    @stack('head')
</head>
<body data-cart="{{ $cartCount }}" data-route="{{ Route::currentRouteName() }}" data-audience="{{ $audience ?? '' }}" @class(['app-body min-h-screen overflow-x-hidden', 'theme-light' => $themeLight, 'theme-femme' => ($audience ?? null) === 'female'])>
<div class="statusbar-shim" aria-hidden="true"></div>
@include('partials.look-pack')
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:right-4 focus:top-4 focus:z-[100] focus:rounded-xl focus:bg-gold focus:px-4 focus:py-2 focus:text-night">تخطي للمحتوى</a>

@php($stripBanners = store_banners('strip'))
@foreach ($stripBanners as $strip)
    <div class="px-3 py-2 text-center text-sm font-semibold text-cream" style="background: {{ $strip->bg_color ?: '#3A5A2E' }}">
        @if ($strip->cta_url)
            <a href="{{ url($strip->cta_url) }}" class="underline-offset-2 hover:underline">
                {{ $strip->title }}@if($strip->subtitle) — {{ $strip->subtitle }}@endif
                @if ($strip->cta_label) · {{ $strip->cta_label }} @endif
            </a>
        @else
            {{ $strip->title }}@if($strip->subtitle) — {{ $strip->subtitle }}@endif
        @endif
    </div>
@endforeach

{{-- announcement marquee (hidden on home mobile so the product theater owns the first screen) --}}
@if ($announcements->isNotEmpty())
<div @class([
    'flex h-9 items-center overflow-hidden whitespace-nowrap bg-gold text-[13px] font-bold text-night',
    'max-md:hidden' => request()->routeIs('home'),
]) aria-label="إعلانات">
    <div class="inline-flex animate-marquee gap-12 px-6">
        @foreach ([1, 2] as $_)
            @foreach ($announcements as $a)<span>{{ $a }}</span><span aria-hidden="true">•</span>@endforeach
        @endforeach
    </div>
</div>
@endif

@include('partials.header')

<main id="main">
    @yield('content')
</main>

@include('partials.footer')
@include('partials.tabbar')
@include('partials.search-sheet')
@include('partials.quick-order')
@include('partials.social-proof')
@include('partials.install')

{{-- floating WhatsApp (desktop; on mobile it lives in the tab bar) --}}
<a href="{{ wa_link() }}" target="_blank" rel="noopener" aria-label="كلمنا واتساب"
   class="fixed bottom-6 left-6 z-40 hidden h-16 w-16 place-items-center rounded-full bg-wa shadow-xl shadow-black/40 animate-ring md:grid">
    <x-icon name="wa" class="h-8 w-8 text-white"/>
</a>

{{-- toast --}}
<div x-data x-cloak x-show="$store.toast.open" x-transition.opacity.duration.250ms role="status" aria-live="polite"
     class="toast fixed inset-x-4 z-[80] mx-auto flex max-w-md items-center gap-3 rounded-2xl px-4 py-3 font-bold shadow-2xl shadow-black/40"
     :class="$store.toast.error ? 'bg-clay text-white' : 'bg-cream text-ink'">
    <span class="flex-1" x-text="$store.toast.text"></span>
    <template x-if="$store.toast.action"><a :href="$store.toast.href" class="btn-leaf h-9 px-3 text-sm" x-text="$store.toast.action"></a></template>
</div>
@if (session('toast'))
    <script>document.addEventListener('alpine:initialized', () => Alpine.store('toast').show(@json(session('toast'))));</script>
@endif
@include('partials.audience-gate')
@include('partials.smart.concierge')
@include('partials.experience-shell')
@stack('scripts')
</body>
</html>
