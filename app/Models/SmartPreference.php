<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmartPreference extends Model
{
    protected $guarded = [];

    protected $casts = [
        'value' => 'array',
    ];

    public static function visitorHash(): string
    {
        return hash('sha256', request()->ip().'|'.config('app.key'));
    }

    public static function getFor(string $key, mixed $default = null): mixed
    {
        $row = static::query()
            ->where('visitor_hash', self::visitorHash())
            ->where('pref_key', $key)
            ->first();

        return $row ? $row->value : $default;
    }

    public static function put(string $key, mixed $value): self
    {
        return static::query()->updateOrCreate(
            ['visitor_hash' => self::visitorHash(), 'pref_key' => $key],
            ['value' => is_array($value) ? $value : ['v' => $value]]
        );
    }
}