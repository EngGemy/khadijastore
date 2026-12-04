<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockedPhone extends Model
{
    protected $guarded = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function normalize(?string $phone, string $country = 'EG'): ?string
    {
        return normalize_phone($phone, $country) ?: normalize_eg_phone($phone);
    }

    public static function isBlocked(?string $phone, string $country = 'EG'): bool
    {
        $normalized = self::normalize($phone, $country);
        if (! $normalized) {
            return false;
        }

        return static::query()->where('phone', $normalized)->exists();
    }
}
