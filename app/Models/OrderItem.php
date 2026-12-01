<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        static::saving(fn (OrderItem $i) => $i->line_total = $i->price * $i->qty);
        static::saved(fn (OrderItem $i) => $i->order?->recalc());
        static::deleted(fn (OrderItem $i) => $i->order?->recalc());
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class);
    }
}
