<?php

namespace App\Support;

use App\Models\Product;
use App\Services\UsageScheduleBuilder;

/**
 * Builds the customer-facing dosage table for a price quote.
 * Doses stay at the product default; diabetes only adds caution notes.
 */
class QuoteDosePlanner
{
    /**
     * @return array{
     *     product_id: int,
     *     name: string,
     *     grams: ?float,
     *     grams_label: string,
     *     dose_grams: ?float,
     *     dose_label: string,
     *     timing: string,
     *     take_days: ?int,
     *     rest_days: int,
     *     cycle_label: string,
     *     take_days_covered: ?int,
     *     calendar_days: ?int,
     *     coverage_label: string,
     *     note: string,
     *     external: bool,
     *     missing_dose: bool
     * }
     */
    /**
     * @param  array{dose_grams?: mixed, take_days?: mixed, rest_days?: mixed, dose_timing?: mixed}  $override
     */
    public static function row(Product $product, ?float $grams, bool $diabetic, array $override = []): array
    {
        $name = (string) $product->name;

        if (ReethaCopy::isProduct($product)) {
            return [
                'product_id' => (int) $product->id,
                'name' => $name,
                'grams' => $grams,
                'grams_label' => self::gramsLabel($grams),
                'dose_grams' => null,
                'dose_label' => 'استخدام خارجي',
                'timing' => 'حسب طريقة التحضير',
                'take_days' => null,
                'rest_days' => 0,
                'cycle_label' => 'خارجي فقط',
                'take_days_covered' => null,
                'calendar_days' => null,
                'coverage_label' => 'مش للاستخدام الداخلي',
                'note' => 'الريتا استخدام خارجي فقط (شامبو / غسول). متتشربش ومتتاكلش.',
                'external' => true,
                'missing_dose' => false,
            ];
        }

        $defaults = QuoteDoseDefaults::forProduct($product);
        $dose = filled($override['dose_grams'] ?? null) ? (float) $override['dose_grams'] : (float) ($defaults['dose_grams'] ?? 0);
        $hasDose = $dose > 0;
        $take = filled($override['take_days'] ?? null) ? (int) $override['take_days'] : (int) ($defaults['take_days'] ?? 0);
        $rest = array_key_exists('rest_days', $override) && $override['rest_days'] !== null && $override['rest_days'] !== ''
            ? max(0, (int) $override['rest_days'])
            : max(0, (int) ($defaults['rest_days'] ?? 0));
        $timing = trim((string) ($override['dose_timing'] ?? '')) ?: (trim((string) ($defaults['dose_timing'] ?? '')) ?: 'حسب الاتفاق');

        $takeCovered = ($hasDose && $grams !== null && $grams > 0)
            ? (int) floor($grams / $dose)
            : null;
        $calendar = self::calendarDays($takeCovered, $take, $rest);

        $note = $diabetic
            ? 'مريض سكر: راجع الطبيب قبل الاستخدام وراقب السكر. الجرعة المعروضة عامة ومش بديل عن العلاج أو أدوية السكر.'
            : 'الجرعة عامة حسب بيانات المنتج، وتتظبط حسب الحالة بعد السؤال.';

        if (! $hasDose) {
            $note = $diabetic
                ? 'مريض سكر: الجرعة اليومية مش متسجلة للمنتج ده. متبدأش قبل ما تسأل الطبيب.'
                : 'الجرعة اليومية مش متسجلة للمنتج ده. وضّحها للعميل قبل الإرسال.';
        }

        return [
            'product_id' => (int) $product->id,
            'name' => $name,
            'grams' => $grams,
            'grams_label' => self::gramsLabel($grams),
            'dose_grams' => $hasDose ? $dose : null,
            'dose_label' => $hasDose ? self::fmt($dose).' جرام يوميًا' : 'غير محددة',
            'timing' => $timing,
            'take_days' => $take > 0 ? $take : null,
            'rest_days' => $rest,
            'cycle_label' => self::cycleLabel($take, $rest),
            'take_days_covered' => $takeCovered,
            'calendar_days' => $calendar,
            'coverage_label' => self::coverageLabel($takeCovered, $calendar),
            'note' => $note,
            'external' => false,
            'missing_dose' => ! $hasDose,
        ];
    }

    public static function gramsFromVariant(?string $variantName, int $qty): ?float
    {
        return UsageScheduleBuilder::parseGrams($variantName, max(1, $qty));
    }

    public static function calendarDays(?int $takeCovered, int $takeDays, int $restDays): ?int
    {
        if ($takeCovered === null) {
            return null;
        }

        if ($takeDays <= 0 || $restDays <= 0) {
            return $takeCovered;
        }

        $fullCycles = intdiv($takeCovered, $takeDays);
        $remain = $takeCovered % $takeDays;
        $span = ($fullCycles * ($takeDays + $restDays)) + $remain;

        // Rest days after the last finished cycle are unused once the quantity is gone.
        if ($remain === 0 && $fullCycles > 0) {
            $span -= $restDays;
        }

        return max(0, $span);
    }

    public static function gramsLabel(?float $grams): string
    {
        if ($grams === null || $grams <= 0) {
            return '—';
        }

        $label = self::fmt($grams).' جرام';
        if ($grams >= 1000) {
            $label .= ' ('.self::fmt($grams / 1000).' كيلو)';
        }

        return $label;
    }

    private static function cycleLabel(int $take, int $rest): string
    {
        if ($take <= 0 && $rest <= 0) {
            return 'يومي';
        }

        if ($rest <= 0) {
            return $take > 0 ? $take.' يوم استخدام' : 'يومي';
        }

        return $take.' أخذ + '.$rest.' راحة';
    }

    private static function coverageLabel(?int $takeCovered, ?int $calendar): string
    {
        if ($takeCovered === null) {
            return '—';
        }

        if ($calendar !== null && $calendar !== $takeCovered) {
            return $takeCovered.' يوم جرعة · حوالي '.$calendar.' يوم تقويمي';
        }

        return 'حوالي '.$takeCovered.' يوم';
    }

    private static function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
    }
}
