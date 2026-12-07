<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Public site visit counter: displayed total = base (admin) + real session visits.
 */
final class VisitCounter
{
    public const KEY_ENABLED = 'visit_counter_enabled';

    public const KEY_BASE = 'visit_counter_base';

    public const KEY_REAL = 'visit_counter_real';

    private const SESSION = 'sanad_visit_counted';

    private const REAL_CACHE = 'visit_counter_real_v';

    public static function enabled(): bool
    {
        return filter_var(setting(self::KEY_ENABLED, '1'), FILTER_VALIDATE_BOOLEAN);
    }

    public static function base(): int
    {
        return max(0, (int) setting(self::KEY_BASE, 87500));
    }

    public static function real(): int
    {
        return (int) Cache::remember(self::REAL_CACHE, 60, function () {
            return (int) (DB::table('settings')->where('key', self::KEY_REAL)->value('value') ?? 0);
        });
    }

    public static function total(): int
    {
        return self::base() + self::real();
    }

    public static function formatted(): string
    {
        return number_format(self::total());
    }

    public static function record(Request $request): void
    {
        try {
            if (! self::enabled()) {
                return;
            }

            if (! $request->isMethod('GET')) {
                return;
            }

            if ($request->session()->get(self::SESSION)) {
                return;
            }

            if (self::shouldSkip($request)) {
                return;
            }

            self::bump();
            $request->session()->put(self::SESSION, true);
        } catch (Throwable) {
            // Never break the storefront for analytics.
        }
    }

    private static function shouldSkip(Request $request): bool
    {
        $path = '/'.ltrim($request->getPathInfo(), '/');

        foreach (['/admin', '/livewire', '/_boost', '/horizon', '/telescope', '/build/', '/icons/', '/splash/', '/seed/', '/storage/'] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        if (preg_match('/\.(css|js|map|png|jpe?g|gif|webp|svg|ico|woff2?|ttf|eot|mp4|webm|txt|xml|webmanifest)$/i', $path)) {
            return true;
        }

        $purpose = strtolower((string) ($request->headers->get('Sec-Purpose') ?: $request->headers->get('Purpose') ?: ''));
        if (str_contains($purpose, 'prefetch') || str_contains($purpose, 'prerender')) {
            return true;
        }

        if (AiCrawlers::detect($request->userAgent())) {
            return true;
        }

        $ua = (string) $request->userAgent();
        if ($ua === '' || preg_match('/bot|crawl|spider|slurp|facebookexternalhit|twitterbot|linkedinbot|embedly|quora link preview|showyoubot|outbrain|pinterest\/0|slackbot|vkshare|w3c_validator|headless/i', $ua)) {
            return true;
        }

        $accept = (string) $request->header('Accept', '');
        if ($accept !== '' && ! str_contains($accept, 'text/html') && ! str_contains($accept, '*/*')) {
            return true;
        }

        return false;
    }

    private static function bump(): void
    {
        DB::transaction(function () {
            $row = DB::table('settings')->where('key', self::KEY_REAL)->lockForUpdate()->first();
            $next = ((int) ($row->value ?? 0)) + 1;

            if ($row) {
                DB::table('settings')->where('key', self::KEY_REAL)->update(['value' => (string) $next]);
            } else {
                DB::table('settings')->insert(['key' => self::KEY_REAL, 'value' => (string) $next]);
            }
        });

        Cache::forget(self::REAL_CACHE);
        Cache::forget('settings');
    }
}
