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

    public static function findByPhone(?string $phone, ?string $countryCode = 'EG'): ?self
    {
        $normalized = normalize_phone($phone, $countryCode);

        return $normalized ? static::query()->where('phone', $normalized)->first() : null;
    }

    /** Create/update the customer card whenever an order is saved. */
    public static function syncFromOrder(Order $order): ?self
    {
        $country = $order->country_code ?: 'EG';
        $phone = normalize_phone($order->phone, $country);
        if (! $phone || blank($order->customer_name)) {
            return null;
        }

        $phoneAlt = filled($order->phone_alt)
            ? (normalize_phone($order->phone_alt, $country) ?? $order->phone_alt)
            : null;
        $whatsapp = filled($order->whatsapp)
            ? (normalize_phone($order->whatsapp, $country) ?? $order->whatsapp)
            : null;

        $customer = static::query()->firstOrNew(['phone' => $phone]);
        $customer->name = $order->customer_name;
        $customer->country_code = $country;
        $customer->governorate_id = $order->governorate_id ?: $customer->governorate_id;
        $customer->area = filled($order->area) ? $order->area : $customer->area;
        $customer->address = filled($order->address) ? $order->address : $customer->address;
        if ($phoneAlt) {
            $customer->phone_alt = $phoneAlt;
        }
        if ($whatsapp) {
            $customer->whatsapp = $whatsapp;
        }
        $customer->last_ordered_at = $order->created_at ?? now();
        $customer->save();

        $customer->orders_count = Order::query()
            ->where(fn ($q) => $q->where('customer_id', $customer->id)->orWhere('phone', $phone))
            ->count();
        $customer->saveQuietly();

        $orderPatch = [
            'customer_id' => $customer->id,
            'phone' => $phone,
            'country_code' => $country,
        ];
        if ($phoneAlt) {
            $orderPatch['phone_alt'] = $phoneAlt;
        }
        if ($whatsapp) {
            $orderPatch['whatsapp'] = $whatsapp;
        }

        $needsSave = $order->customer_id !== $customer->id
            || $order->phone !== $phone
            || ($order->country_code ?: 'EG') !== $country
            || ($phoneAlt && $order->phone_alt !== $phoneAlt)
            || ($whatsapp && $order->whatsapp !== $whatsapp);

        if ($needsSave) {
            $order->forceFill($orderPatch)->saveQuietly();
        }

        return $customer;
    }

    /** Local form for display */
    public function getPhoneLocalAttribute(): ?string
    {
        return phone_display_local($this->phone, $this->country_code ?: 'EG');
    }

    /** Prefer dedicated WhatsApp number, else main phone. */
    public function whatsappDigits(): ?string
    {
        $country = $this->country_code ?: 'EG';
        if (filled($this->whatsapp)) {
            return phone_wa($this->whatsapp, $country);
        }

        return phone_wa($this->phone, $country);
    }
}
