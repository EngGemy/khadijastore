<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $guarded = [];

    protected $casts = [
        'last_ordered_at' => 'datetime',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    public static function findByPhone(?string $phone): ?self
    {
        $normalized = normalize_eg_phone($phone);

        return $normalized ? static::query()->where('phone', $normalized)->first() : null;
    }

    /** Create/update the customer card whenever an order is saved. */
    public static function syncFromOrder(Order $order): ?self
    {
        $phone = normalize_eg_phone($order->phone);
        if (! $phone || blank($order->customer_name)) {
            return null;
        }

        $customer = static::query()->firstOrNew(['phone' => $phone]);
        $customer->name = $order->customer_name;
        $customer->governorate_id = $order->governorate_id ?: $customer->governorate_id;
        $customer->area = filled($order->area) ? $order->area : $customer->area;
        $customer->address = filled($order->address) ? $order->address : $customer->address;
        $customer->last_ordered_at = $order->created_at ?? now();
        $customer->save();

        $customer->orders_count = Order::query()
            ->where(fn ($q) => $q->where('customer_id', $customer->id)->orWhere('phone', $phone))
            ->count();
        $customer->saveQuietly();

        if ($order->customer_id !== $customer->id) {
            $order->forceFill(['customer_id' => $customer->id, 'phone' => $phone])->saveQuietly();
        } elseif ($order->phone !== $phone) {
            $order->forceFill(['phone' => $phone])->saveQuietly();
        }

        return $customer;
    }

    /** Local form for display: 01xxxxxxxxx */
    public function getPhoneLocalAttribute(): ?string
    {
        return eg_phone_local($this->phone);
    }
}
