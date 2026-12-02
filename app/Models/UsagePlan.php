<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsagePlan extends Model
{
    protected $guarded = [];

    protected $casts = [
        'intake' => 'array',
        'coach' => 'array',
        'schedule' => 'array',
        'items' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** Payload shape expected by the printable Blade view. */
    public function toViewPlan(): array
    {
        return [
            'order_id' => $this->order_id,
            'customer_name' => $this->customer_name,
            'customer_phone' => $this->customer_phone,
            'product_name' => $this->product_name,
            'items' => $this->items ?? [],
            'coach' => $this->coach ?? [],
            'schedule' => $this->schedule ?? [],
            'customer_notes' => $this->customer_notes,
            'intake' => $this->intake ?? [],
        ];
    }
}
