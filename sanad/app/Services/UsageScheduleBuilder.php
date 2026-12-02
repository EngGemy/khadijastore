<?php

namespace App\Services;

use Carbon\Carbon;
use InvalidArgumentException;

class UsageScheduleBuilder
{
    /**
     * Build a day-by-day take/rest schedule until the grams run out.
     *
     * @return array{
     *     total_grams: float,
     *     dose_grams: float,
     *     take_days: int,
     *     rest_days: int,
     *     timing: string,
     *     start_date: string,
     *     end_date: string,
     *     total_take_days: int,
     *     total_rest_days: int,
     *     days: list<array{date: string, label: string, weekday: string, type: 'take'|'rest', dose: float|null}>,
     *     weeks: list<array{title: string, days: list<array{date: string, label: string, weekday: string, type: 'take'|'rest', dose: float|null}>}>
     * }
     */
    public function build(
        float $totalGrams,
        float $doseGrams,
        int $takeDays,
        int $restDays,
        Carbon|string $startDate,
        string $timing = 'مساءً',
    ): array {
        if ($totalGrams <= 0) {
            throw new InvalidArgumentException('الكمية لازم تكون أكبر من صفر.');
        }
        if ($doseGrams <= 0) {
            throw new InvalidArgumentException('الجرعة اليومية لازم تكون أكبر من صفر.');
        }
        if ($takeDays < 1) {
            throw new InvalidArgumentException('أيام الاستخدام لازم تكون يوم واحد على الأقل.');
        }
        if ($restDays < 0) {
            throw new InvalidArgumentException('أيام الراحة مش ممكن تكون بالسالب.');
        }

        $start = Carbon::parse($startDate)->startOfDay()->locale('ar');
        $cycleLen = $takeDays + $restDays;
        $remaining = round($totalGrams, 2);
        $days = [];
        $cycleDay = 0;
        $guard = 0;

        while ($remaining > 0.001 && $guard < 730) {
            $date = $start->copy()->addDays($cycleDay);
            $inTake = $cycleLen === 0 || ($cycleDay % $cycleLen) < $takeDays;

            if ($inTake) {
                $dose = min($doseGrams, $remaining);
                $dose = round($dose, 2);
                $days[] = $this->dayRow($date, 'take', $dose);
                $remaining = round($remaining - $dose, 2);
            } else {
                $days[] = $this->dayRow($date, 'rest', null);
            }

            $cycleDay++;
            $guard++;
        }

        $takeCount = count(array_filter($days, fn ($d) => $d['type'] === 'take'));
        $restCount = count($days) - $takeCount;

        $weeks = $this->groupWeeks($days);
        $calendarLimit = 8;
        $calendarWeeks = array_slice($weeks, 0, $calendarLimit);

        return [
            'total_grams' => round($totalGrams, 2),
            'dose_grams' => round($doseGrams, 2),
            'take_days' => $takeDays,
            'rest_days' => $restDays,
            'timing' => $timing,
            'start_date' => $start->toDateString(),
            'end_date' => $days === [] ? $start->toDateString() : $days[array_key_last($days)]['date'],
            'total_take_days' => $takeCount,
            'total_rest_days' => $restCount,
            'days' => $days,
            'weeks' => $weeks,
            'calendar_weeks' => $calendarWeeks,
            'calendar_truncated' => count($weeks) > $calendarLimit,
            'calendar_total_weeks' => count($weeks),
        ];
    }

    /** Guess grams from a variant label like «50 جرام» or «1 كيلو». */
    public static function parseGrams(?string $label, int $qty = 1): ?float
    {
        $label = trim((string) $label);
        if ($label === '') {
            return null;
        }

        $grams = null;
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*ك(?:يلو)?/u', $label, $m)) {
            $grams = (float) str_replace(',', '.', $m[1]) * 1000;
        } elseif (preg_match('/(\d+(?:[.,]\d+)?)\s*ج(?:رام)?/u', $label, $m)) {
            $grams = (float) str_replace(',', '.', $m[1]);
        }

        if ($grams === null) {
            return null;
        }

        return round($grams * max(1, $qty), 2);
    }

    /**
     * Build Saturday→Friday calendar weeks with empty padded cells.
     *
     * @param  list<array{date: string, label: string, weekday: string, day_num: int, type: 'take'|'rest', dose: float|null}>  $days
     * @return list<array{title: string, month: string, cells: list<array{date: string, label: string, weekday: string, day_num: int, type: 'take'|'rest'|'empty', dose: float|null}|null>}>
     */
    protected function groupWeeks(array $days): array
    {
        if ($days === []) {
            return [];
        }

        $byDate = [];
        foreach ($days as $day) {
            $byDate[$day['date']] = $day;
        }

        $first = Carbon::parse($days[0]['date'])->locale('ar');
        $last = Carbon::parse($days[array_key_last($days)]['date'])->locale('ar');

        // Egyptian week: Saturday → Friday
        $cursor = $first->copy()->startOfWeek(Carbon::SATURDAY);
        $end = $last->copy()->endOfWeek(Carbon::FRIDAY);

        $weeks = [];
        while ($cursor->lte($end)) {
            $weekStart = $cursor->copy();
            $cells = [];
            for ($i = 0; $i < 7; $i++) {
                $key = $cursor->toDateString();
                if (isset($byDate[$key])) {
                    $cells[] = $byDate[$key];
                } elseif ($cursor->between($first->copy()->startOfDay(), $last->copy()->endOfDay(), true)) {
                    $cells[] = $this->dayRow($cursor, 'empty', null);
                } else {
                    $cells[] = null;
                }
                $cursor->addDay();
            }

            $hasContent = collect($cells)->contains(fn ($c) => is_array($c) && in_array($c['type'], ['take', 'rest'], true));
            if ($hasContent) {
                $weeks[] = [
                    'title' => 'من '.$weekStart->translatedFormat('j M').' إلى '.$weekStart->copy()->addDays(6)->translatedFormat('j M Y'),
                    'month' => $weekStart->translatedFormat('F Y'),
                    'cells' => $cells,
                    'days' => array_values(array_filter($cells)),
                ];
            }
        }

        return $weeks;
    }

    /** @return array{date: string, label: string, weekday: string, day_num: int, weekday_short: string, type: 'take'|'rest'|'empty', dose: float|null} */
    protected function dayRow(Carbon $date, string $type, ?float $dose): array
    {
        $d = $date->copy()->locale('ar');

        return [
            'date' => $d->toDateString(),
            'label' => $d->translatedFormat('j F Y'),
            'weekday' => $d->translatedFormat('l'),
            'weekday_short' => $d->translatedFormat('D'),
            'day_num' => (int) $d->day,
            'type' => $type,
            'dose' => $dose,
        ];
    }
}
