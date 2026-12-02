<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;

class AiCrawlerHit extends Model
{
    protected $guarded = [];

    protected $casts = [
        'hit_date' => 'date',
        'hits' => 'integer',
    ];

    public function scopeRecent(Builder $q, int $days = 14): Builder
    {
        return $q->where('hit_date', '>=', today()->subDays($days - 1)->toDateString());
    }

    /** Upsert one daily hit for bot + path. */
    public static function record(string $bot, string $path, ?string $userAgent, ?string $ip): void
    {
        $trimmed = ltrim(mb_substr($path, 0, 500), '/');
        $path = $trimmed === '' ? '/' : '/'.$trimmed;
        $date = today()->toDateString();
        $ua = $userAgent ? mb_substr($userAgent, 0, 500) : null;
        $ip = $ip ? mb_substr($ip, 0, 45) : null;

        $existing = static::query()
            ->where('bot', $bot)
            ->where('path', $path)
            ->whereDate('hit_date', $date)
            ->first();

        if ($existing) {
            $existing->hits = ((int) $existing->hits) + 1;
            if ($ua) {
                $existing->last_user_agent = $ua;
            }
            if ($ip) {
                $existing->last_ip = $ip;
            }
            $existing->save();

            return;
        }

        try {
            static::create([
                'bot' => $bot,
                'path' => $path,
                'hit_date' => $date,
                'hits' => 1,
                'last_user_agent' => $ua,
                'last_ip' => $ip,
            ]);
        } catch (UniqueConstraintViolationException) {
            static::query()
                ->where('bot', $bot)
                ->where('path', $path)
                ->whereDate('hit_date', $date)
                ->increment('hits');
        }
    }
}
