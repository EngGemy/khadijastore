<?php

namespace App\Models;

use App\Services\DeletionAuditor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'last_ordered_at' => 'datetime',
    ];

    public const TIERS = [
        'regular' => 'عادي',
        'repeat' => 'متكرر',
        'vip' => 'VIP',
    ];

    public function tierLabel(): string
    {
        return self::TIERS[$this->tier ?? 'regular'] ?? 'عادي';
    }

    protected static function booted(): void
    {
        static::deleting(function (Customer $customer) {
            if ($customer->isForceDeleting()) {
                return;
            }

            DeletionAuditor::record($customer);

            // Free unique phone indexes while keeping the audit snapshot.
            $suffix = '__del_'.$customer->id.'_'.time();
            $customer->phone = substr(($customer->phone ?: 'x').$suffix, 0, 40);
            if (filled($customer->phone_alt)) {
                $customer->phone_alt = substr($customer->phone_alt.$suffix, 0, 40);
            }
            if (filled($customer->whatsapp)) {
                $customer->whatsapp = substr($customer->whatsapp.$suffix, 0, 40);
            }
            $customer->saveQuietly();
        });
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    /**
     * Match by main phone, alt, or WhatsApp — using the given country or auto-detect.
     */
    public static function findByPhone(?string $phone, ?string $countryCode = 'EG'): ?self
    {
        $country = detect_phone_country($phone) ?: ($countryCode ?: 'EG');
        $normalized = normalize_phone($phone, $country) ?: normalize_eg_phone($phone);

        if (! $normalized) {
            return null;
        }

        return static::query()
            ->where(function ($q) use ($normalized) {
                $q->where('phone', $normalized)
                    ->orWhere('phone_alt', $normalized)
                    ->orWhere('whatsapp', $normalized);
            })
            ->first();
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

        $customer = static::findByPhone($phone, $country)
            ?? static::query()->firstOrNew(['phone' => $phone]);

        $customer->phone = $phone;
        $customer->name = $order->customer_name;
        $customer->country_code = $country;
        $customer->governorate_id = $order->governorate_id ?: $customer->governorate_id;
        $customer->area = filled($order->area) ? $order->area : $customer->area;
        $customer->address = filled($order->address) ? $order->address : $customer->address;

        // Abroad / extra numbers stick on the customer card when present on the order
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

        if (($customer->tier ?? 'regular') !== 'vip' && $customer->orders_count >= 2) {
            $customer->tier = 'repeat';
        }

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

    public function getPhoneLocalAttribute(): ?string
    {
        return phone_display_local($this->phone, $this->country_code ?: 'EG');
    }

    public function whatsappDigits(): ?string
    {
        $country = $this->country_code ?: 'EG';
        if (filled($this->whatsapp)) {
            return phone_wa($this->whatsapp, $country);
        }

        return phone_wa($this->phone, $country);
    }

    public function hasExtraPhones(): bool
    {
        return filled($this->phone_alt) || filled($this->whatsapp);
    }

    public function isInternational(): bool
    {
        return ($this->country_code ?: 'EG') !== 'EG';
    }
}
