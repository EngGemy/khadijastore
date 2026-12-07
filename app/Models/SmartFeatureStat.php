<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmartFeatureStat extends Model
{
    protected $guarded = [];

    protected $casts = [
        'stat_date' => 'date',
    ];

    public static function bump(string $featureKey, string $field = 'impressions', int $by = 1): void
    {
        if (! in_array($field, ['impressions', 'completions', 'errors'], true)) {
            return;
        }

        $date = now()->toDateString();

        try {
            $row = static::query()->firstOrCreate(
                ['feature_key' => $featureKey, 'stat_date' => $date],
                ['impressions' => 0, 'completions' => 0, 'errors' => 0]
            );
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            $row = static::query()
                ->where('feature_key', $featureKey)
                ->whereDate('stat_date', $date)
                ->firstOrFail();
        }

        $row->increment($field, $by);
    }
}