<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Observers\OrderObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[ObservedBy(OrderObserver::class)]
class Order extends Model
{
    protected $guarded = [];

    protected $casts = [
        'status' => OrderStatus::class,
        'confirmed_at' => 'datetime',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $o) {
            $o->code ??= 'SND-'.strtoupper(Str::random(6));
        });

        static::updating(function (Order $o) {
            if ($o->isDirty('status')) {
                match ($o->status) {
                    OrderStatus::Confirmed => $o->confirmed_at ??= now(),
                    OrderStatus::Shipped => $o->shipped_at ??= now(),
                    OrderStatus::Delivered => $o->delivered_at ??= now(),
                    default => null,
                };
            }
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    public function recalc(): void
    {
        $this->subtotal = (int) $this->items()->sum('line_total');
        $this->total = $this->subtotal + $this->shipping_fee;
        $this->saveQuietly();
    }

    /** Egyptian number in international form for wa.me / tel: links. */
    public function getPhoneIntlAttribute(): string
    {
        return '2'.ltrim(preg_replace('/\D/', '', $this->phone), '+');
    }

    public function getWhatsappUrlAttribute(): string
    {
        $items = $this->items->map(fn ($i) => "• {$i->product_name} ({$i->variant_name}) × {$i->qty}")->implode("\n");
        $msg = "أهلًا {$this->customer_name}، معاك سند\nبنأكد طلبك رقم {$this->code}:\n{$items}\nالإجمالي {$this->total} جنيه (الدفع عند الاستلام).\nنأكد الطلب؟";

        return 'https://wa.me/'.$this->phone_intl.'?text='.rawurlencode($msg);
    }
}
