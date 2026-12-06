<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\DeletionLog;
use App\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class DeletionAuditor
{
    public static ?string $pendingReason = null;

    public static function setReason(?string $reason): void
    {
        self::$pendingReason = filled($reason) ? trim($reason) : null;
    }

    public static function record(Model $model, ?string $reason = null): DeletionLog
    {
        $user = Auth::user();
        $reason = $reason ?? self::$pendingReason;
        self::$pendingReason = null;

        return DeletionLog::query()->create([
            'user_id' => $user?->id,
            'user_name' => $user?->name,
            'user_email' => $user?->email,
            'subject_type' => $model::class,
            'subject_id' => $model->getKey(),
            'subject_label' => self::label($model),
            'action' => 'delete',
            'reason' => $reason,
            'snapshot' => self::snapshot($model),
            'ip' => request()?->ip(),
        ]);
    }

    public static function label(Model $model): string
    {
        if ($model instanceof Order) {
            return (string) $model->code;
        }

        if ($model instanceof Customer) {
            return trim(($model->name ?: 'عميل').' · '.($model->phone ?: ''));
        }

        return (string) $model->getKey();
    }

    /** @return array<string, mixed> */
    public static function snapshot(Model $model): array
    {
        if ($model instanceof Order) {
            $model->loadMissing('items');

            return [
                'code' => $model->code,
                'status' => $model->status?->value ?? $model->status,
                'customer_name' => $model->customer_name,
                'phone' => $model->phone,
                'total' => $model->total,
                'subtotal' => $model->subtotal,
                'discount_type' => $model->discount_type,
                'discount_value' => $model->discount_value,
                'discount' => $model->discount,
                'shipping_fee' => $model->shipping_fee,
                'governorate_id' => $model->governorate_id,
                'items' => $model->items->map(fn ($i) => [
                    'product_name' => $i->product_name,
                    'variant_name' => $i->variant_name,
                    'qty' => $i->qty,
                    'price' => $i->price,
                    'line_total' => $i->line_total,
                ])->all(),
            ];
        }

        if ($model instanceof Customer) {
            return [
                'name' => $model->name,
                'phone' => $model->phone,
                'phone_alt' => $model->phone_alt,
                'whatsapp' => $model->whatsapp,
                'country_code' => $model->country_code,
                'governorate_id' => $model->governorate_id,
                'area' => $model->area,
                'address' => $model->address,
                'orders_count' => $model->orders()->count(),
                'last_ordered_at' => optional($model->last_ordered_at)?->toDateTimeString(),
            ];
        }

        return $model->toArray();
    }
}
