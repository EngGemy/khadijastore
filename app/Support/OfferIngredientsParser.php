<?php

namespace App\Support;

/** Parse attar offer notes like «200 جرام جينسنج + 50 جرام تونكات + هدية: 20 جرام شاي». */
class OfferIngredientsParser
{
    /**
     * @return list<array{name: string, grams: float, gift: bool, raw: string}>
     */
    public static function parse(?string $note): array
    {
        $note = trim((string) $note);
        if ($note === '') {
            return [];
        }

        // Normalize separators and Arabic digits.
        $normalized = strtr($note, [
            '،' => '+',
            ',' => '+',
            '؛' => '+',
            ';' => '+',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        $parts = preg_split('/\s*\+\s*/u', $normalized) ?: [];
        $out = [];

        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }

            $gift = false;
            if (preg_match('/^(?:هدية|هديه)\s*[:：\-]?\s*(.+)$/ui', $part, $m)) {
                $gift = true;
                $part = trim($m[1]);
            }

            if (! preg_match('/(\d+(?:[.,]\d+)?)\s*(?:جرام|جم|g)\s*(.+)$/ui', $part, $m)) {
                // Fallback: "جينسنج 200 جرام"
                if (! preg_match('/(.+?)\s+(\d+(?:[.,]\d+)?)\s*(?:جرام|جم|g)\s*$/ui', $part, $m2)) {
                    continue;
                }
                $grams = (float) str_replace(',', '.', $m2[2]);
                $name = trim($m2[1]);
            } else {
                $grams = (float) str_replace(',', '.', $m[1]);
                $name = trim($m[2]);
            }

            $name = trim(preg_replace('/\s+/u', ' ', $name) ?? $name);
            $name = trim($name, " \t\n\r\0\x0B-–—:");

            if ($name === '' || $grams <= 0) {
                continue;
            }

            $out[] = [
                'name' => $name,
                'grams' => round($grams, 2),
                'gift' => $gift,
                'raw' => $part,
            ];
        }

        return $out;
    }

    public static function looksLikeOfferBundle(?string $note, bool $isOffer = false): bool
    {
        $components = self::parse($note);

        return count($components) >= 2 || ($isOffer && count($components) >= 1);
    }
}
