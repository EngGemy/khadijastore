<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_verified' => 'boolean',
        'is_approved' => 'boolean',
        'is_featured' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('is_approved', true)->latest();
    }

    public function getInitialAttribute(): string
    {
        return mb_substr(trim($this->name), 0, 1);
    }

    public function getScreenshotUrlAttribute(): ?string
    {
        return media_url($this->screenshot);
    }

    public function getVideoUrlAttribute(): ?string
    {
        return media_url($this->video);
    }
}
