@extends('layouts.store')
@section('title', 'مدونة '.setting('store_name').' | فوائد الأعشاب والاستخدام')
@section('description', 'مقالات يومية عن منتجات '.setting('store_name').' وفوائدها وطرق استخدامها — مكتوبة بأسلوب SEO وGEO عشان تلاقي الإجابة الصح بسرعة.')

@section('content')
<div class="container pb-24 pt-6 md:pb-16 md:pt-10">
    <p class="eyebrow">معرفة تبيع صح</p>
    <h1 class="font-display text-3xl font-extrabold md:text-4xl">مدونة {{ setting('store_name') }}</h1>
    <p class="mt-2 max-w-2xl text-[15px] leading-7 text-cream/75">مقالات قوية عن الجذور والأعشاب: الفوايد، الفرق بينهم، وطريقة الاستخدام — من غير وعود طبية، وبأسلوب يفهمه محركات البحث والذكاء الاصطناعي.</p>

    <div class="mt-6 flex flex-wrap gap-2">
        <a href="{{ route('quiz') }}" class="btn-gold h-11 px-5">إيه المناسب ليك؟</a>
        <a href="{{ route('shop') }}" class="btn-ghost h-11 px-5">المتجر</a>
    </div>

    @if ($featured)
    <a href="{{ route('blog.show', $featured) }}" class="mt-10 block overflow-hidden rounded-[24px] border border-gold/25 bg-gradient-to-l from-leaf/40 to-night-700">
        <div class="grid md:grid-cols-[1.15fr_1fr]">
            @if ($featured->cover_url)
                <img src="{{ $featured->cover_url }}" alt="{{ $featured->title }}" width="960" height="640" class="aspect-[16/10] h-full w-full object-cover md:aspect-auto" loading="lazy">
            @endif
            <div class="p-6 md:p-8">
                <span class="text-xs font-bold text-gold-light">{{ optional($featured->published_at)->translatedFormat('j F Y') }} · {{ $featured->reading_minutes }} دقائق قراءة</span>
                <h2 class="mt-2 font-display text-2xl font-bold md:text-3xl">{{ $featured->title }}</h2>
                @if ($featured->excerpt)<p class="mt-3 text-cream/75 leading-7">{{ $featured->excerpt }}</p>@endif
                <span class="mt-5 inline-flex text-sm font-bold text-gold-light">اقرأ المقال ←</span>
            </div>
        </div>
    </a>
    @endif

    <div class="mt-10 grid gap-4 sm:grid-cols-2 md:grid-cols-3">
        @forelse ($posts as $post)
            @continue($featured && $featured->id === $post->id && $posts->currentPage() === 1)
            <a href="{{ route('blog.show', $post) }}" class="group overflow-hidden rounded-[20px] border border-cream/10 bg-cream/[.05] transition hover:border-gold/35">
                @if ($post->cover_url)
                    <span class="block aspect-[16/10] overflow-hidden bg-night-700">
                        <img src="{{ $post->cover_url }}" alt="{{ $post->title }}" width="640" height="400" loading="lazy" decoding="async" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                    </span>
                @endif
                <span class="block p-5">
                    <span class="text-[11px] font-bold text-gold-light">{{ optional($post->published_at)->translatedFormat('j M Y') }}</span>
                    <h3 class="mt-2 font-display text-lg font-bold leading-7">{{ $post->title }}</h3>
                    @if ($post->excerpt)<p class="mt-2 line-clamp-3 text-sm leading-6 text-cream/70">{{ $post->excerpt }}</p>@endif
                </span>
            </a>
        @empty
            <p class="col-span-full rounded-[20px] border border-cream/10 bg-cream/[.05] p-8 text-center text-cream/70">المقالات هتظهر هنا أول ما Gemini يكتب أول يوم.</p>
        @endforelse
    </div>

    @if ($posts->hasPages())
        <div class="mt-10">{{ $posts->links() }}</div>
    @endif
</div>
@endsection
