<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeatureEvent extends Model
{
    protected $guarded = [];

    protected $casts = [
        'meta' => 'array',
    ];

    public static function track(string $event, array $meta = []): void
    {
        static::query()->create([
            'event' => $event,
            'meta' => $meta ?: null,
            'ip_hash' => hash('sha256', request()->ip().'|'.config('app.key')),
        ]);
    }
}
