<?php

namespace App\Support;

/** Converts a whole EGP amount into Arabic words for invoices and quotes. */
class ArabicMoney
{
    public static function pounds(int $amount): string
    {
        $amount = max(0, $amount);

        if ($amount === 0) {
            return 'صفر جنيه';
        }

        $words = self::number($amount);

        return $words.' جنيه مصري';
    }

    public static function dinars(int $amount): string
    {
        $amount = max(0, $amount);

        if ($amount === 0) {
            return 'صفر دينار';
        }

        return self::number($amount).' دينار ليبي';
    }

    public static function forCurrency(int $amount, ?string $currency = null): string
    {
        return strtoupper((string) $currency) === 'LYD' ? self::dinars($amount) : self::pounds($amount);
    }

    private static function number(int $n): string
    {
        if ($n < 0) {
            return 'سالب '.self::number(abs($n));
        }

        $ones = ['', 'واحد', 'اثنان', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة'];
        $teens = ['عشرة', 'أحد عشر', 'اثنا عشر', 'ثلاثة عشر', 'أربعة عشر', 'خمسة عشر', 'ستة عشر', 'سبعة عشر', 'ثمانية عشر', 'تسعة عشر'];
        $tens = ['', 'عشرة', 'عشرون', 'ثلاثون', 'أربعون', 'خمسون', 'ستون', 'سبعون', 'ثمانون', 'تسعون'];
        $hundreds = ['', 'مائة', 'مائتان', 'ثلاثمائة', 'أربعمائة', 'خمسمائة', 'ستمائة', 'سبعمائة', 'ثمانمائة', 'تسعمائة'];

        if ($n < 10) {
            return $ones[$n];
        }
        if ($n < 20) {
            return $teens[$n - 10];
        }
        if ($n < 100) {
            $t = intdiv($n, 10);
            $o = $n % 10;

            return $o ? $ones[$o].' و'.$tens[$t] : $tens[$t];
        }
        if ($n < 1000) {
            $h = intdiv($n, 100);
            $rest = $n % 100;

            return $rest ? $hundreds[$h].' و'.self::number($rest) : $hundreds[$h];
        }
        if ($n < 1_000_000) {
            $th = intdiv($n, 1000);
            $rest = $n % 1000;
            $head = match (true) {
                $th === 1 => 'ألف',
                $th === 2 => 'ألفان',
                $th >= 3 && $th <= 10 => self::number($th).' آلاف',
                default => self::number($th).' ألف',
            };

            return $rest ? $head.' و'.self::number($rest) : $head;
        }

        $m = intdiv($n, 1_000_000);
        $rest = $n % 1_000_000;
        $head = match (true) {
            $m === 1 => 'مليون',
            $m === 2 => 'مليونان',
            $m >= 3 && $m <= 10 => self::number($m).' ملايين',
            default => self::number($m).' مليون',
        };

        return $rest ? $head.' و'.self::number($rest) : $head;
    }
}
