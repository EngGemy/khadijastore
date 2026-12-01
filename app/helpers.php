<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

if (! function_exists('media_url')) {
    /** Seed files live in public/seed, uploads from the dashboard on the public disk. */
    function media_url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (str_starts_with($path, 'http')) {
            return $path;
        }
        if (str_starts_with($path, 'seed/')) {
            return asset($path);
        }

        return Storage::disk('public')->url($path);
    }
}

if (! function_exists('egp')) {
    function egp(?int $amount): string
    {
        return $amount === null ? 'اسأل عن السعر' : number_format($amount).' ج';
    }
}

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('seo_text')) {
    /** An SEO setting that never comes back empty (falls back to the built-in default if the dashboard field was cleared). */
    function seo_text(string $key): string
    {
        return (string) (setting($key) ?: (Setting::DEFAULTS[$key] ?? ''));
    }
}

if (! function_exists('site_text')) {
    /** Dashboard copy with {store} (and any extra {placeholders}) filled in; never empty. */
    function site_text(string $key, array $vars = []): string
    {
        $map = ['{store}' => (string) setting('store_name')];
        foreach ($vars as $k => $v) {
            $map['{'.$k.'}'] = (string) $v;
        }

        return trim(strtr(seo_text($key), $map));
    }
}

if (! function_exists('setting_list')) {
    /** A repeater setting (stored as JSON) as a list of rows; falls back to the built-in default when empty. */
    function setting_list(string $key): array
    {
        $value = setting($key);
        $rows = is_array($value) ? $value : json_decode((string) $value, true);
        $rows = array_values(array_filter((array) $rows, fn ($r) => is_array($r) && array_filter($r, fn ($v) => trim((string) $v) !== '')));

        return $rows ?: (Setting::DEFAULTS[$key] ?? []);
    }
}

if (! function_exists('store_faq')) {
    /** The «السؤال|الإجابة» lines from the dashboard as [['q' => ..., 'a' => ...], ...]. */
    function store_faq(): \Illuminate\Support\Collection
    {
        return collect(preg_split('/\r?\n/', (string) setting('faq')))->filter()->map(function ($line) {
            [$q, $a] = array_pad(explode('|', $line, 2), 2, '');

            return ['q' => trim($q), 'a' => trim($a)];
        })->filter(fn ($f) => $f['q'] !== '' && $f['a'] !== '')->values();
    }
}

if (! function_exists('abs_url')) {
    /** Always an absolute URL (crawlers and JSON-LD need them). */
    function abs_url(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        return str_starts_with($url, 'http') ? $url : url($url);
    }
}

if (! function_exists('wa_link')) {
    function wa_link(string $text = 'أهلًا سند، عايز أستفسر'): string
    {
        return 'https://wa.me/'.setting('whatsapp').'?text='.rawurlencode($text);
    }
}

if (! function_exists('variant_is_wholesale')) {
    function variant_is_wholesale(\App\Models\Variant $v): bool
    {
        return str_contains($v->name, 'كيلو') || str_contains($v->name, 'جملة');
    }
}

if (! function_exists('product_weight_variants')) {
    /** Active non-offer variants (the weight chips / default card price). */
    function product_weight_variants(\App\Models\Product $p): \Illuminate\Support\Collection
    {
        return $p->activeVariants->where('is_offer', false)->values();
    }
}

if (! function_exists('product_live_offers')) {
    /** Active offer variants that haven't ended yet. */
    function product_live_offers(\App\Models\Product $p): \Illuminate\Support\Collection
    {
        return $p->activeVariants
            ->filter(fn ($v) => $v->is_offer && (! $v->offer_ends_at || $v->offer_ends_at->isFuture()))
            ->values();
    }
}

if (! function_exists('product_sizes_line')) {
    /** e.g. «متاح: 100 · 250 · 500 جرام · كيلو» — null when there's only one weight. */
    function product_sizes_line(\App\Models\Product $p): ?string
    {
        $weights = product_weight_variants($p);
        if ($weights->count() <= 1) {
            return null;
        }

        $grams = [];
        $kilo = false;
        $other = [];
        foreach ($weights as $w) {
            if (preg_match('/^(\d+)\s*جرام$/u', trim($w->name), $m)) {
                $grams[] = $m[1];
            } elseif (preg_match('/كيلو/u', $w->name)) {
                $kilo = true;
            } else {
                $other[] = $w->name;
            }
        }

        $parts = [];
        if ($grams) {
            $parts[] = implode(' · ', $grams).' جرام';
        }
        if ($kilo) {
            $parts[] = 'كيلو';
        }
        $parts = array_merge($parts, $other);

        return $parts ? 'متاح: '.implode(' · ', $parts) : null;
    }
}

if (! function_exists('quick_item')) {
    /**
     * Payload for the «اطلب سريع» sheet.
     * Weight variants get a `weights` list so the customer can switch size in the sheet.
     */
    function quick_item(\App\Models\Product $p, ?\App\Models\Variant $v = null): ?array
    {
        $v = $v ?? $p->default_variant;
        if (! $v || ! $v->buyable) {
            return null;
        }

        $item = [
            'id' => $v->id,
            'name' => $p->name,
            'variant' => $v->name.($v->note ? ' · '.$v->note : ''),
            'price' => $v->price,
            'image' => $v->is_offer ? ($v->image_url ?: $p->cover) : $p->cover,
            'wa' => wa_link('عايز أطلب '.$p->name.' - '.$v->name),
        ];

        if (! $v->is_offer) {
            $weights = product_weight_variants($p)->filter(fn ($w) => $w->buyable)->values();
            if ($weights->count() > 1) {
                $item['weights'] = $weights->map(fn ($w) => [
                    'id' => $w->id,
                    'name' => preg_replace('/\s*\(جملة\)\s*/u', '', $w->name) ?: $w->name,
                    'price' => $w->price,
                    'variant' => $w->name.($w->note ? ' · '.$w->note : ''),
                    'wa' => wa_link('عايز أطلب '.$p->name.' - '.$w->name),
                    'wholesale' => variant_is_wholesale($w),
                ])->all();
            }
        }

        return $item;
    }
}
