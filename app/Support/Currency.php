<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Storefront money: catalog stays in the source currency (EGP).
 * When Libyan display is on, amounts convert with the world USD rate
 * (USD→LYD / USD→EGP) so a rate change updates every price automatically.
 */
class Currency
{
    public const SOURCE = 'EGP';

    public const LYD = 'LYD';

    /** Fallback: 6.534457 LYD / 54.145128 EGP (open.er-api, 19 Dec 2026). */
    public const FALLBACK_LYD_PER_EGP = 0.120684;

    public const FALLBACK_USD_EGP = 54.145128;

    public const FALLBACK_USD_LYD = 6.534457;

    private static bool $sourcePrices = false;

    public static function useSourcePrices(bool $source = true): void
    {
        self::$sourcePrices = $source;
    }

    public static function enabled(): bool
    {
        return strtoupper((string) setting('store_currency', self::LYD)) === self::LYD;
    }

    public static function converting(): bool
    {
        return self::enabled() && ! self::$sourcePrices && ! self::requestUsesSourcePrices() && self::rate() > 0;
    }

    public static function displayCode(): string
    {
        return self::converting() || (self::enabled() && ! self::$sourcePrices && ! self::requestUsesSourcePrices())
            ? self::LYD
            : self::SOURCE;
    }

    public static function symbol(?string $code = null): string
    {
        $code ??= self::displayCode();

        return $code === self::LYD ? 'د.ل' : 'ج';
    }

    public static function name(?string $code = null): string
    {
        $code ??= self::displayCode();

        return $code === self::LYD ? 'دينار ليبي' : 'جنيه';
    }

    public static function auto(): bool
    {
        return filter_var(setting('fx_auto', '1'), FILTER_VALIDATE_BOOLEAN);
    }

    public static function rate(): float
    {
        if (self::auto()) {
            self::refreshIfStale();
            $usdEgp = (float) setting('fx_usd_egp');
            $usdLyd = (float) setting('fx_usd_lyd');
            if ($usdEgp > 0 && $usdLyd > 0) {
                return $usdLyd / $usdEgp;
            }
        }

        $manual = (float) setting('fx_lyd_per_egp');

        return $manual > 0 ? $manual : self::FALLBACK_LYD_PER_EGP;
    }

    public static function convert(int|float|null $amount): int|float|null
    {
        if ($amount === null || ! self::converting()) {
            return $amount;
        }

        return self::toDisplay($amount);
    }

    /** Convert a source (EGP) amount to the storefront currency, even from admin. */
    public static function toDisplay(int|float|null $amount): int|float|null
    {
        if ($amount === null) {
            return null;
        }
        if (! self::enabled()) {
            return $amount;
        }

        $converted = (float) $amount * self::rate();
        if (is_int($amount) || $amount == (int) $amount) {
            if ((int) $amount === 0) {
                return 0;
            }

            return max(1, (int) round($converted));
        }

        return round($converted, 2);
    }

    public static function format(?int $amount, ?string $code = null): string
    {
        if ($amount === null) {
            return 'اسأل عن السعر';
        }

        $code ??= self::displayCode();

        return number_format($amount).' '.self::symbol($code);
    }

    public static function refreshIfStale(): void
    {
        $updated = setting('fx_updated_at');
        if ($updated && now()->diffInHours($updated) < 12 && (float) setting('fx_usd_egp') > 0) {
            return;
        }

        self::refresh();
    }

    public static function refresh(): bool
    {
        if (! Cache::add('fx_refresh_lock', 1, 30)) {
            return (float) setting('fx_usd_egp') > 0;
        }

        try {
            $response = Http::timeout(6)->acceptJson()->get('https://open.er-api.com/v6/latest/USD');
            $rates = $response->json('rates');
            $usdEgp = (float) ($rates['EGP'] ?? 0);
            $usdLyd = (float) ($rates['LYD'] ?? 0);
            if (! $response->successful() || $usdEgp <= 0 || $usdLyd <= 0) {
                return false;
            }

            Setting::put([
                'fx_usd_egp' => (string) $usdEgp,
                'fx_usd_lyd' => (string) $usdLyd,
                'fx_lyd_per_egp' => (string) round($usdLyd / $usdEgp, 6),
                'fx_updated_at' => now()->toIso8601String(),
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::warning('FX refresh failed: '.$e->getMessage());

            return false;
        } finally {
            Cache::forget('fx_refresh_lock');
        }
    }

    public static function previewLine(): string
    {
        $rate = self::rate();
        $sample = (int) self::toDisplay(1000);
        $usdEgp = (float) (setting('fx_usd_egp') ?: self::FALLBACK_USD_EGP);
        $usdLyd = (float) (setting('fx_usd_lyd') ?: self::FALLBACK_USD_LYD);
        $when = setting('fx_updated_at') ?: 'لسه';

        return '١ دولار = '.number_format($usdEgp, 2).' جنيه = '.number_format($usdLyd, 3)
            .' دينار · ١٠٠٠ جنيه ≈ '.number_format($sample).' د.ل · المعامل '
            .number_format($rate, 4).' · آخر تحديث: '.$when;
    }

    private static function requestUsesSourcePrices(): bool
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return true;
        }

        $request = request();
        if (! $request) {
            return false;
        }

        if ($request->is('admin') || $request->is('admin/*')) {
            return true;
        }

        $referer = (string) $request->headers->get('referer', '');

        return str_contains($referer, '/admin');
    }
}
