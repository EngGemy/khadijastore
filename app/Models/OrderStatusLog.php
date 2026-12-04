<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStatusLog extends Model
{
    protected $guarded = [];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fromLabel(): string
    {
        return $this->from_status
            ? (OrderStatus::tryFrom($this->from_status)?->getLabel() ?? $this->from_status)
            : '—';
    }

    public function toLabel(): string
    {
        return OrderStatus::tryFrom($this->to_status)?->getLabel() ?? $this->to_status;
    }
}
