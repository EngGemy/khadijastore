{{-- حالة فارغة ذكية — kind: cart | search | default --}}
@props(['kind' => 'default', 'title' => null, 'body' => null, 'cta' => null, 'href' => null])

<div
    x-data="smartEmptyGuide({
        kind: @js($kind),
        title: @js($title),
        body: @js($body),
        cta: @js($cta),
        href: @js($href ?? null),
    })"
    class="smart-panel smart-empty-guide p-6 text-center"
    x-init="load()"
>
    <div class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-2xl bg-gold/15 text-gold-light">
        <x-icon name="spark" class="h-6 w-6"/>
    </div>
    <h3 class="font-display text-lg font-bold text-ink" x-text="title"></h3>
    <p class="mt-2 text-sm leading-7 text-muted" x-text="body"></p>
    <a x-show="ctaHref" :href="ctaHref" class="btn-gold mt-5 inline-flex h-11 px-5 text-sm" x-text="ctaLabel"></a>
</div>