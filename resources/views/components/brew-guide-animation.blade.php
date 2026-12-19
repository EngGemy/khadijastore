@props([
    'product',
    'compact' => false,
    'syncId' => null,
])

@php
    $guide = \App\Support\BrewGuide::forProduct($product);
    $scene = $guide['scene'];
    $accent = $guide['accent'];
    $cfg = [
        'scene' => $scene,
        'accent' => $accent,
        'label' => $guide['label'],
        'steps' => $guide['steps'],
        'strongSteps' => $guide['strong_steps'],
        'caption' => $guide['caption'],
        'strongCaption' => $guide['strong_caption'],
        'syncId' => $syncId,
        'productName' => $product->name,
    ];
@endphp

<section
    {{ $attributes->class(['brew-guide', $compact ? 'brew-guide--compact' : '']) }}
    style="--brew-accent: {{ $accent }}"
    x-data="brewGuide(@js($cfg))"
    x-init="init()"
    @if ($syncId) id="brew-guide-{{ $syncId }}" @endif
    aria-labelledby="brew-guide-title-{{ $product->id }}"
>
    <div class="brew-guide__head">
        <div>
            <p class="eyebrow">تحضير مرئي</p>
            <h3 id="brew-guide-title-{{ $product->id }}" class="mt-1 font-display text-xl font-bold text-ink md:text-2xl">
                {{ $guide['label'] }} · {{ $product->name }}
            </h3>
        </div>
        @if ($scene !== 'none')
            <div class="brew-guide__modes" role="group" aria-label="قوة التحضير">
                <button type="button" class="brew-mode" :class="!strong && 'brew-mode--on'" @click="setStrong(false)">عادي</button>
                <button type="button" class="brew-mode" :class="strong && 'brew-mode--on'" @click="setStrong(true)">تحضير قوي</button>
            </div>
        @endif
    </div>

    <p class="mt-2 text-sm leading-7 text-ink/80" x-text="caption"></p>

    @if ($scene === 'none')
        <div class="brew-stage brew-stage--empty mt-4">
            <p class="text-[15px] leading-7 text-ink/85">المنتج ده مش بيتغلي كشاي — راجع طريقة الاستخدام أو اسألنا واتساب للجرعة المناسبة.</p>
        </div>
    @else
        <div class="brew-stage mt-4"
             :class="'brew-stage--' + scene + ' brew-step-' + step + (strong ? ' brew-stage--strong' : '') + (playing ? ' is-playing' : '') + (reduceMotion ? ' is-static' : '')"
             aria-hidden="true">
            <svg class="brew-svg" viewBox="0 0 320 220" xmlns="http://www.w3.org/2000/svg" role="img">
                <defs>
                    <linearGradient id="brewCup{{ $product->id }}" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#fff8ef"/>
                        <stop offset="100%" stop-color="#e8dfd0"/>
                    </linearGradient>
                    <clipPath id="brewLiquidClip{{ $product->id }}">
                        <path d="M96 92h128l-10 88H106z"/>
                    </clipPath>
                </defs>

                {{-- stove / table --}}
                <ellipse class="brew-table" cx="160" cy="198" rx="118" ry="12" fill="#d9d0c2" opacity=".9"/>
                <rect class="brew-stove" x="108" y="178" width="104" height="14" rx="4" fill="#3a4638"/>

                {{-- cup --}}
                <g class="brew-cup">
                    <path d="M96 92h128l-10 88H106z" fill="url(#brewCup{{ $product->id }})" stroke="#b7aa96" stroke-width="2"/>
                    <path d="M224 108c18 0 28 12 28 28s-10 28-28 28" fill="none" stroke="#b7aa96" stroke-width="6" stroke-linecap="round"/>
                    <rect x="102" y="78" width="116" height="14" rx="4" fill="#efe6d8" stroke="#b7aa96" stroke-width="2"/>
                </g>

                {{-- liquid fill --}}
                <g clip-path="url(#brewLiquidClip{{ $product->id }})">
                    <rect class="brew-liquid" x="96" y="180" width="128" height="90" fill="var(--brew-accent)"/>
                    <path class="brew-liquid-shine" d="M112 120c20-8 40-8 60 0" fill="none" stroke="#fff" stroke-opacity=".28" stroke-width="4"/>
                </g>

                {{-- steam --}}
                <g class="brew-steam">
                    <path class="brew-steam-line brew-steam-line--a" d="M132 78c0-18 10-28 0-42" fill="none" stroke="#cfc6b8" stroke-width="3" stroke-linecap="round"/>
                    <path class="brew-steam-line brew-steam-line--b" d="M160 74c0-20 12-30 0-46" fill="none" stroke="#cfc6b8" stroke-width="3" stroke-linecap="round"/>
                    <path class="brew-steam-line brew-steam-line--c" d="M188 78c0-18 10-28 0-42" fill="none" stroke="#cfc6b8" stroke-width="3" stroke-linecap="round"/>
                </g>

                @if ($scene === 'root' || $scene === 'wash')
                <g class="brew-props brew-props--root">
                    <g class="brew-herb brew-root-slice">
                        <ellipse cx="58" cy="120" rx="22" ry="10" fill="#c49a5a"/>
                        <ellipse cx="58" cy="120" rx="14" ry="5" fill="#8d6230"/>
                        <path d="M40 118c8-8 28-8 36 0" fill="none" stroke="#6e4a22" stroke-width="1.5"/>
                    </g>
                    <g class="brew-herb-in-cup">
                        <ellipse cx="140" cy="148" rx="14" ry="6" fill="#a8793f" opacity=".9"/>
                        <ellipse cx="168" cy="156" rx="12" ry="5" fill="#8d6230" opacity=".85"/>
                    </g>
                    <g class="brew-pour">
                        <path d="M210 60c18 18 24 36 18 58" fill="none" stroke="var(--brew-accent)" stroke-width="8" stroke-linecap="round" opacity=".55"/>
                    </g>
                </g>
                @elseif ($scene === 'flower')
                <g class="brew-props brew-props--flower">
                    <g class="brew-herb brew-flower-bud">
                        <circle cx="56" cy="108" r="10" fill="var(--brew-accent)"/>
                        <circle cx="46" cy="100" r="7" fill="var(--brew-accent)" opacity=".75"/>
                        <circle cx="66" cy="100" r="7" fill="var(--brew-accent)" opacity=".75"/>
                        <circle cx="56" cy="96" r="6" fill="#f5e6c8"/>
                    </g>
                    <g class="brew-herb-in-cup">
                        <circle cx="138" cy="140" r="8" fill="var(--brew-accent)"/>
                        <circle cx="158" cy="150" r="7" fill="var(--brew-accent)" opacity=".85"/>
                        <circle cx="176" cy="142" r="6" fill="var(--brew-accent)" opacity=".7"/>
                        <circle cx="150" cy="132" r="4" fill="#f5e6c8"/>
                    </g>
                </g>
                @elseif ($scene === 'powder')
                <g class="brew-props brew-props--powder">
                    <g class="brew-spoon">
                        <ellipse cx="64" cy="96" rx="16" ry="9" fill="#cfc6b8" stroke="#9a9080" stroke-width="2"/>
                        <rect x="76" y="92" width="42" height="7" rx="3" fill="#9a9080"/>
                        <ellipse class="brew-powder-pile" cx="64" cy="96" rx="10" ry="5" fill="var(--brew-accent)"/>
                    </g>
                    <g class="brew-whisk">
                        <line x1="160" y1="70" x2="160" y2="150" stroke="#8a7d6b" stroke-width="3" stroke-linecap="round"/>
                        <path d="M146 150c8 10 20 10 28 0" fill="none" stroke="#8a7d6b" stroke-width="3"/>
                    </g>
                    <g class="brew-swirl">
                        <ellipse cx="160" cy="145" rx="28" ry="10" fill="none" stroke="#fff" stroke-opacity=".35" stroke-width="3"/>
                    </g>
                </g>
                @elseif ($scene === 'resin')
                <g class="brew-props brew-props--resin">
                    <g class="brew-herb brew-resin-piece">
                        <path d="M48 112c6-10 20-12 26-2 4 8-2 16-12 18-10 2-18-6-14-16z" fill="#5c3a1e"/>
                        <path d="M54 114c4-4 12-4 14 1" fill="none" stroke="#8b5a2b" stroke-width="2"/>
                    </g>
                    <g class="brew-herb-in-cup">
                        <ellipse cx="156" cy="150" rx="10" ry="5" fill="#4a2f18" opacity=".75"/>
                        <circle class="brew-dissolve" cx="156" cy="146" r="18" fill="var(--brew-accent)" opacity=".2"/>
                    </g>
                </g>
                @endif
            </svg>
        </div>

        <ol class="brew-steps mt-4" aria-label="خطوات التحضير">
            <template x-for="(s, i) in activeSteps" :key="i">
                <li class="brew-step-item" :class="i === step && 'brew-step-item--active', i < step && 'brew-step-item--done'">
                    <span class="brew-step-num" x-text="i + 1"></span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-[15px] font-semibold text-ink" x-text="s.step"></span>
                        <span class="text-xs text-muted" x-text="s.minutes ? (s.minutes + ' دقيقة') : 'فوري'"></span>
                    </span>
                </li>
            </template>
        </ol>

        <div class="mt-4 flex flex-wrap items-center gap-2">
            <button type="button" class="btn-leaf h-10 px-4" @click="play()" x-show="!playing">شغّل الأنيميشن</button>
            <button type="button" class="btn-ghost h-10 border-cream-400 text-ink hover:bg-cream-200" @click="pause()" x-show="playing">إيقاف</button>
            <button type="button" class="btn-ghost h-10 border-cream-400 text-ink hover:bg-cream-200" @click="reset()">من الأول</button>
            <span class="text-xs text-muted" x-show="strong">وضع الاستخلاص الأقوى شغال</span>
        </div>
    @endif
</section>
