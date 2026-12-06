<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductQuestion extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_published' => 'boolean',
        'answered_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_published', true)->whereNotNull('answer')->latest();
    }

    public function scopePending(Builder $q): Builder
    {
        return $q->whereNull('answer')->orWhere('is_published', false);
    }
}
