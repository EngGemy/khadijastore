<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * iOS launch screens for the installed app (apple-touch-startup-image).
 * Without them iOS shows a blank white screen while the app opens.
 * Regenerate after changing the logo: php artisan pwa:splash
 */
class Splash
{
    public const BG = [20, 31, 22]; // #141F16, same as theme_color

    /** [css width, css height, pixel ratio] of every portrait iPhone / iPad screen. */
    public const DEVICES = [
        [440, 956, 3], [430, 932, 3], [428, 926, 3], [414, 896, 3], [414, 896, 2], [414, 736, 3],
        [402, 874, 3], [393, 852, 3], [390, 844, 3], [375, 812, 3], [375, 667, 2], [360, 780, 3], [320, 568, 2],
        [1024, 1366, 2], [834, 1194, 2], [820, 1180, 2], [810, 1080, 2], [768, 1024, 2], [744, 1133, 2],
    ];

    public static function file(int $w, int $h, int $r): string
    {
        return 'splash/'.($w * $r).'x'.($h * $r).'.png';
    }

    public static function links(): HtmlString
    {
        $html = '';
        foreach (self::DEVICES as [$w, $h, $r]) {
            if (is_file(public_path(self::file($w, $h, $r)))) {
                $html .= '<link rel="apple-touch-startup-image" media="screen and (device-width: '.$w.'px) and (device-height: '.$h.'px) and (-webkit-device-pixel-ratio: '.$r.') and (orientation: portrait)" href="'.asset(self::file($w, $h, $r)).'">'."\n    ";
            }
        }

        return new HtmlString(rtrim($html));
    }

    /** Draws every launch screen with GD: brand background, soft gold glow, centred logo. */
    public static function generate(string $logoPath): int
    {
        $logo = imagecreatefrompng($logoPath);
        $dir = public_path('splash');
        is_dir($dir) || mkdir($dir, 0755, true);
        $count = 0;

        foreach (self::DEVICES as [$w, $h, $r]) {
            [$pw, $ph] = [$w * $r, $h * $r];
            $img = imagecreatetruecolor($pw, $ph);
            imagefill($img, 0, 0, imagecolorallocate($img, ...self::BG));
            imagealphablending($img, true);

            $size = (int) round(min($pw, $ph) * 0.36);
            [$cx, $cy] = [intdiv($pw, 2), (int) round($ph * 0.46)];

            $glow = imagecolorallocatealpha($img, 217, 164, 65, 125);
            for ($i = 40; $i >= 1; $i--) {
                $d = $size + (int) round($i * $size * 0.022);
                imagefilledellipse($img, $cx, $cy, $d, $d, $glow);
            }

            imagecopyresampled($img, $logo, $cx - intdiv($size, 2), $cy - intdiv($size, 2), 0, 0, $size, $size, imagesx($logo), imagesy($logo));
            imagepng($img, public_path(self::file($w, $h, $r)), 9);
            imagedestroy($img);
            $count++;
        }
        imagedestroy($logo);

        return $count;
    }
}
