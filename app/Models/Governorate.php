<?php

namespace App\Models;

use App\Support\Currency;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Governorate extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function getShippingFeeAttribute(mixed $value): int
    {
        return (int) Currency::convert((int) $value);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort')->orderBy('name');
    }
}
