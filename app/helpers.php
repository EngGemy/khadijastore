<?php

use App\Models\Banner;
use App\Models\Faq;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Variant;
use App\Services\AutoPairOffer;
use App\Support\Audience;
use App\Support\VisitCounter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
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

        // Root-relative so covers follow the current host, not APP_URL.
        return '/storage/'.ltrim(str_replace('\\', '/', $path), '/');
    }
}

if (! function_exists('money')) {
    /** One currency format everywhere: «1,499 ج» / «181 د.ل» (or «اسأل عن السعر»). */
    function money(?int $amount, ?string $currency = null): string
    {
        return \App\Support\Currency::format($amount, $currency);
    }
}

if (! function_exists('egp')) {
    function egp(?int $amount, ?string $currency = null): string
    {
        return money($amount, $currency);
    }
}

if (! function_exists('currency_code')) {
    function currency_code(): string
    {
        return \App\Support\Currency::displayCode();
    }
}

if (! function_exists('currency_symbol')) {
    function currency_symbol(): string
    {
        return \App\Support\Currency::symbol();
    }
}

if (! function_exists('shop_amount')) {
    /** Convert a catalog/source amount into the storefront currency. */
    function shop_amount(int|float|null $amount): int|float|null
    {
        return \App\Support\Currency::convert($amount);
    }
}

if (! function_exists('phone_digits')) {
    function phone_digits(?string $phone): string
    {
        return preg_replace('/\D+/', '', strtr((string) $phone, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ])) ?? '';
    }
}

if (! function_exists('country_options')) {
    /** @return array<string, string> EG => «🇪🇬 مصر» */
    function country_options(): array
    {
        $out = [];
        foreach (config('countries', []) as $code => $meta) {
            $out[$code] = trim(($meta['flag'] ?? '').' '.($meta['name'] ?? $code));
        }

        return $out;
    }
}

if (! function_exists('country_dial')) {
    function country_dial(?string $countryCode): string
    {
        $code = $countryCode ?: 'EG';

        return (string) (config("countries.{$code}.dial") ?? '');
    }
}

if (! function_exists('detect_phone_country')) {
    /**
     * Guess ISO country from an international number (00… / +…).
     * Longer dial codes win (966 before 96…). Falls back to null.
     */
    function detect_phone_country(?string $phone): ?string
    {
        $digits = phone_digits($phone);
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        // Egyptian local 01… → EG without needing 0020
        if (preg_match('/^01[0125]\d{8}$/', $digits) || preg_match('/^201[0125]\d{8}$/', $digits)) {
            return 'EG';
        }

        $candidates = [];
        foreach (config('countries', []) as $code => $meta) {
            $dial = (string) ($meta['dial'] ?? '');
            if ($dial !== '' && str_starts_with($digits, $dial)) {
                $candidates[$code] = strlen($dial);
            }
        }

        if ($candidates === []) {
            return null;
        }

        arsort($candidates);

        return array_key_first($candidates);
    }
}

if (! function_exists('normalize_eg_phone')) {
    /**
     * Egyptian mobile → international storage form «00201xxxxxxxxx».
     * Accepts 01… / 201… / +201… / 00201…
     */
    function normalize_eg_phone(?string $phone): ?string
    {
        $digits = phone_digits($phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (preg_match('/^01[0125]\d{8}$/', $digits)) {
            return '0020'.substr($digits, 1); // 010… → 002010…
        }

        if (preg_match('/^1[0125]\d{8}$/', $digits)) {
            return '0020'.$digits;
        }

        if (preg_match('/^201[0125]\d{8}$/', $digits)) {
            return '00'.$digits;
        }

        return null;
    }
}

if (! function_exists('normalize_phone')) {
    /**
     * Normalize a phone for storage as 00{dial}{national}.
     * Egypt keeps the strict mobile rules; other countries accept loose national numbers.
     */
    function normalize_phone(?string $phone, ?string $countryCode = 'EG'): ?string
    {
        $country = $countryCode ?: 'EG';
        if ($country === 'EG') {
            return normalize_eg_phone($phone);
        }

        $digits = phone_digits($phone);
        if ($digits === '' || strlen($digits) < 6) {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        $dial = country_dial($country);
        if ($dial === '') {
            // Free-form international: keep as 00…
            return '00'.ltrim($digits, '0');
        }

        if (str_starts_with($digits, $dial)) {
            return '00'.$digits;
        }

        // Drop a single leading 0 from national format (05… → 5…)
        $national = str_starts_with($digits, '0') ? substr($digits, 1) : $digits;

        return '00'.$dial.$national;
    }
}

if (! function_exists('eg_phone_local')) {
    /** «00201xxxxxxxxx» or any accepted form → local «01xxxxxxxxx». */
    function eg_phone_local(?string $phone): ?string
    {
        $normalized = normalize_eg_phone($phone);
        if (! $normalized || ! str_starts_with($normalized, '0020')) {
            return null;
        }

        return '0'.substr($normalized, 4); // 002010… → 010…
    }
}

if (! function_exists('phone_display_local')) {
    /** Show a national-looking number for inputs (Egypt → 01…, else without 00). */
    function phone_display_local(?string $phone, ?string $countryCode = 'EG'): ?string
    {
        if (($countryCode ?: 'EG') === 'EG') {
            return eg_phone_local($phone) ?? $phone;
        }

        $normalized = normalize_phone($phone, $countryCode);
        if (! $normalized) {
            return $phone;
        }

        $digits = ltrim($normalized, '0');
        $dial = country_dial($countryCode);
        if ($dial !== '' && str_starts_with($digits, $dial)) {
            return '0'.substr($digits, strlen($dial));
        }

        return $digits;
    }
}

if (! function_exists('eg_phone_wa')) {
    /** Digits for wa.me / E.164 without +: «2010xxxxxxxxx». */
    function eg_phone_wa(?string $phone): ?string
    {
        return phone_wa($phone, 'EG');
    }
}

if (! function_exists('phone_wa')) {
    function phone_wa(?string $phone, ?string $countryCode = 'EG'): ?string
    {
        $normalized = normalize_phone($phone, $countryCode);

        return $normalized ? ltrim($normalized, '0') : null;
    }
}

if (! function_exists('title_limit')) {
    /** Truncate on a word boundary (never mid-word) for titles / OG tags. */
    function title_limit(string $text, int $limit = 60): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
        if (mb_strlen($text) <= $limit) {
            return $text;
        }
        $cut = mb_substr($text, 0, $limit);
        if (preg_match('/^(.+)\s+\S*$/u', $cut, $m)) {
            $cut = rtrim($m[1], " \t,،·\-–—");
        }

        return $cut.'…';
    }
}

if (! function_exists('offer_accent')) {
    function offer_accent(Variant|string $offer): string
    {
        $name = $offer instanceof Variant ? $offer->name : $offer;
        $map = config('sanad.offer_accents', []);
        foreach ($map as $key => $hex) {
            if (str_contains($name, $key)) {
                return $hex;
            }
        }

        return (string) config('sanad.offer_accent_fallback', '#E8A33D');
    }
}

if (! function_exists('offer_days_left')) {
    function offer_days_left(Variant $v): ?int
    {
        if (! $v->offer_ends_at || $v->offer_ends_at->isPast()) {
            return null;
        }

        return max(1, (int) now()->diffInDays($v->offer_ends_at, false));
    }
}

if (! function_exists('offer_note_items')) {
    /**
     * Split an offer note into chips.
     * «200 جرام جينسنج + 50 جرام تونكات + هدية: 20 جرام شاي أزرق»
     *
     * @return list<array{text: string, gift: bool}>
     */
    function offer_note_items(?string $note): array
    {
        $note = trim((string) $note);
        if ($note === '') {
            return [];
        }

        $giftChunk = null;
        if (preg_match('/^(.*?)\s*\+?\s*هدية\s*:\s*(.+)$/u', $note, $m)) {
            $note = trim($m[1], " \t+");
            $giftChunk = trim($m[2]);
        }

        $items = [];
        foreach (preg_split('/\s*\+\s*/u', $note) ?: [] as $part) {
            $part = trim($part);
            if ($part !== '') {
                $items[] = ['text' => $part, 'gift' => false];
            }
        }
        if ($giftChunk) {
            foreach (preg_split('/\s*\+\s*/u', $giftChunk) ?: [] as $part) {
                $part = trim($part);
                if ($part !== '') {
                    $items[] = ['text' => $part, 'gift' => true];
                }
            }
        }

        return $items;
    }
}

if (! function_exists('offer_tier_line')) {
    /** Matcha كيسين tier line, e.g. «الكيسين بـ 600 ج بدل 700 ج». */
    function offer_tier_line(Variant $v): ?string
    {
        if (! str_contains($v->name, 'كيسين') || $v->price === null) {
            return null;
        }
        $compare = $v->old_price ?: shop_amount(700);

        return 'الكيسين بـ '.money($v->price).' بدل '.money($compare);
    }
}

if (! function_exists('how_to_steps')) {
    /**
     * Split how_to_use into 2–4 numbered steps.
     *
     * @return list<string>
     */
    function how_to_steps(?string $text): array
    {
        $text = trim((string) $text);
        if ($text === '') {
            return [];
        }

        $parts = preg_split('/(?:،\s*أو|\.\s+|؛\s*)/u', $text) ?: [];
        $parts = array_values(array_filter(array_map(fn ($p) => trim($p, " \t.،؛"), $parts)));
        if (count($parts) < 2) {
            return [$text];
        }

        return array_slice($parts, 0, 4);
    }
}

if (! function_exists('benefit_icon')) {
    /** Map a benefit line to an icon name for the product page grid. */
    function benefit_icon(string $benefit): string
    {
        $b = mb_strtolower($benefit);
        $map = [
            'حيوي' => 'star', 'رجا' => 'star', 'قدر' => 'star', 'رغب' => 'star', 'عريس' => 'star', 'رجول' => 'star', 'حميم' => 'star', 'زوج' => 'star',
            'مناع' => 'shield', 'درع' => 'shield', 'عافي' => 'shield', 'مقاوم' => 'shield',
            'طاق' => 'root', 'تحمل' => 'root', 'جيم' => 'root', 'حماس' => 'root', 'نشيط' => 'root',
            'جذر' => 'root', 'جذور' => 'root',
            'شاي' => 'cup', 'غلي' => 'cup', 'كوباية' => 'cup', 'هدوء' => 'cup',
            'طبيعي' => 'leaf', 'نبات' => 'leaf', 'سوبر' => 'leaf',
            'متغلف' => 'box', 'محفوظ' => 'box', 'تغليف' => 'box', 'جملة' => 'box',
            'بودر' => 'spoon', 'مطحون' => 'spoon', 'بودرة' => 'spoon', 'معلق' => 'spoon',
            'ريحة' => 'flower', 'ورد' => 'flower', 'ياسمين' => 'flower',
            'لون' => 'drop', 'أزرق' => 'drop',
            'تركيز' => 'star',
        ];
        foreach ($map as $needle => $icon) {
            if (str_contains($b, $needle)) {
                return $icon;
            }
        }

        return 'leaf';
    }
}

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('visit_count')) {
    /** Displayed site visits (base + real), formatted. */
    function visit_count(): string
    {
        return VisitCounter::formatted();
    }
}

if (! function_exists('visit_count_enabled')) {
    function visit_count_enabled(): bool
    {
        return VisitCounter::enabled();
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

if (! function_exists('audience')) {
    /** Active storefront audience: male|female|null. */
    function audience(): ?string
    {
        return Audience::current();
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
    /** Active FAQs from the dashboard as [['q' => ..., 'a' => ...], ...]. Falls back to settings text. */
    function store_faq(): Collection
    {
        if (Schema::hasTable('faqs')) {
            $rows = Faq::active()->get(['question', 'answer', 'show_on_home']);
            if ($rows->isNotEmpty()) {
                return $rows->map(fn ($f) => [
                    'q' => $f->question,
                    'a' => $f->answer,
                    'home' => (bool) $f->show_on_home,
                ])->values();
            }
        }

        return collect(preg_split('/\r?\n/', (string) setting('faq')))->filter()->map(function ($line) {
            [$q, $a] = array_pad(explode('|', $line, 2), 2, '');

            return ['q' => trim($q), 'a' => trim($a), 'home' => true];
        })->filter(fn ($f) => $f['q'] !== '' && $f['a'] !== '')->values();
    }
}

if (! function_exists('store_banners')) {
    /** Live banners for a placement (home|strip). */
    function store_banners(string $placement = 'home'): Collection
    {
        if (! Schema::hasTable('banners')) {
            return collect();
        }

        return Banner::live()->where('placement', $placement)->get();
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
    function variant_is_wholesale(Variant $v): bool
    {
        return str_contains($v->name, 'كيلو') || str_contains($v->name, 'جملة');
    }
}

if (! function_exists('product_weight_variants')) {
    /** Active non-offer variants (the weight chips / default card price). */
    function product_weight_variants(Product $p): Collection
    {
        return $p->activeVariants->where('is_offer', false)->values();
    }
}

if (! function_exists('product_live_offers')) {
    /** Active offer variants that haven't ended yet. */
    function product_live_offers(Product $p): Collection
    {
        return $p->activeVariants
            ->filter(fn ($v) => $v->is_offer && (! $v->offer_ends_at || $v->offer_ends_at->isFuture()))
            ->values();
    }
}

if (! function_exists('product_sizes_line')) {
    /** e.g. «متاح: 100 · 250 · 500 جرام · كيلو» — null when there's only one weight. */
    function product_sizes_line(Product $p): ?string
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

if (! function_exists('variant_chip_label')) {
    /** Short label for a weight/offer chip (strips «(جملة)»). */
    function variant_chip_label(Variant $v): string
    {
        return preg_replace('/\s*\(جملة\)\s*/u', '', $v->name) ?: $v->name;
    }
}

if (! function_exists('product_buy_options')) {
    /**
     * All buyable sizes for a product: weight packs first, then live offers.
     * Used on deal/product cards and in the quick-order sheet.
     *
     * @return Collection<int, Variant>
     */
    function product_buy_options(Product $p): Collection
    {
        return product_weight_variants($p)
            ->filter(fn ($w) => $w->buyable)
            ->concat(product_live_offers($p)->filter(fn ($w) => $w->buyable))
            ->values();
    }
}

if (! function_exists('quick_item')) {
    /**
     * Payload for the «اطلب سريع» sheet.
     * Includes every buyable weight/offer so the customer can switch size in the sheet
     * (from a deal card or from the product).
     */
    function quick_item(Product $p, ?Variant $v = null): ?array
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
            'is_offer' => (bool) $v->is_offer,
            'pair_offers' => app(AutoPairOffer::class)->payloadFor($p, [$v->id]),
        ];

        $options = product_buy_options($p);
        if ($options->count() > 1) {
            $item['weights'] = $options->map(fn ($w) => [
                'id' => $w->id,
                'name' => variant_chip_label($w),
                'price' => $w->price,
                'variant' => $w->name.($w->note ? ' · '.$w->note : ''),
                'wa' => wa_link('عايز أطلب '.$p->name.' - '.$w->name),
                'wholesale' => variant_is_wholesale($w),
                'is_offer' => (bool) $w->is_offer,
                'image' => $w->is_offer ? ($w->image_url ?: $p->cover) : $p->cover,
            ])->all();
        }

        return $item;
    }
}
