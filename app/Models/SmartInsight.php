<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmartInsight extends Model
{
    protected $guarded = [];

    protected $casts = [
        'payload' => 'array',
        'expires_at' => 'datetime',
    ];

    /** Active insights that have not expired (named to avoid clashing with Model::fresh()). */
    public function scopeCurrent(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public static function remember(string $featureKey, ?string $subjectType, ?int $subjectId, array $payload, string $source = 'heuristic', ?\DateTimeInterface $expires = null): self
    {
        return static::query()->updateOrCreate(
            [
                'feature_key' => $featureKey,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
            ],
            [
                'payload' => $payload,
                'source' => $source,
                'expires_at' => $expires,
            ]
        );
    }
}