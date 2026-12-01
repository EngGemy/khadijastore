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

if (! function_exists('wa_link')) {
    function wa_link(string $text = 'أهلًا سند، عايز أستفسر'): string
    {
        return 'https://wa.me/'.setting('whatsapp').'?text='.rawurlencode($text);
    }
}
