<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0E1A07">
    <title>{{ trim($__env->yieldContent('title')) ?: setting('store_name').' | '.setting('tagline') }}</title>
    <meta name="description" content="@yield('description', 'منتجات طبيعية من سند: جذور ونباتات ومنتجات نحل. الدفع عند الاستلام والتوصيل لكل مصر.')">
    <meta property="og:title" content="@yield('title', setting('store_name'))">
    <meta property="og:image" content="@yield('og_image', asset('seed/products/hero.jpg'))">
    <link rel="icon" href="{{ asset('seed/logo.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@500;700;800&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($pixel = setting('meta_pixel_id'))
        <script>
            !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', @json($pixel)); fbq('track', 'PageView');
        </script>
    @endif
    @stack('head')
</head>
<body data-cart="{{ $cartCount }}" class="min-h-screen overflow-x-hidden pb-24 md:pb-0">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:right-4 focus:top-4 focus:z-[100] focus:rounded-xl focus:bg-gold focus:px-4 focus:py-2 focus:text-night">تخطي للمحتوى</a>

{{-- announcement marquee --}}
@if ($announcements->isNotEmpty())
<div class="flex h-9 items-center overflow-hidden whitespace-nowrap bg-gold text-[13px] font-bold text-night" aria-label="إعلانات">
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
@include('partials.quick-order')

{{-- floating WhatsApp (desktop; on mobile it lives in the tab bar) --}}
<a href="{{ wa_link() }}" target="_blank" rel="noopener" aria-label="كلمنا واتساب"
   class="fixed bottom-6 left-6 z-40 hidden h-16 w-16 place-items-center rounded-full bg-wa shadow-xl shadow-black/40 animate-ring md:grid">
    <x-icon name="wa" class="h-8 w-8 text-white"/>
</a>

{{-- toast --}}
<div x-data x-cloak x-show="$store.toast.open" x-transition.opacity.duration.250ms role="status" aria-live="polite"
     class="fixed inset-x-4 top-20 z-[60] mx-auto flex max-w-md items-center gap-3 rounded-2xl px-4 py-3 font-bold shadow-2xl shadow-black/40"
     :class="$store.toast.error ? 'bg-clay text-white' : 'bg-cream text-ink'">
    <span class="flex-1" x-text="$store.toast.text"></span>
    <template x-if="$store.toast.action"><a :href="$store.toast.href" class="btn-leaf h-9 px-3 text-sm" x-text="$store.toast.action"></a></template>
</div>
@if (session('toast'))
    <script>document.addEventListener('alpine:initialized', () => Alpine.store('toast').show(@json(session('toast'))));</script>
@endif
@stack('scripts')
</body>
</html>
