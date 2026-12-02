<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Variant;
use Illuminate\Support\Facades\DB;

class OrderPlacer
{
    /**
     * @param  array<int, array{variant: Variant, qty: int}>  $lines
     */
    public function place(array $lines, array $customer, string $source, int $shippingFee): Order
    {
        return DB::transaction(function () use ($lines, $customer, $source, $shippingFee) {
            $phone = normalize_eg_phone($customer['phone']) ?? $customer['phone'];

            $order = Order::create([
                'status' => OrderStatus::New,
                'source' => $source,
                'customer_name' => $customer['name'],
                'phone' => $phone,
                'governorate_id' => $customer['governorate_id'] ?? null,
                'area' => $customer['area'] ?? null,
                'address' => $customer['address'] ?? null,
                'notes' => $customer['notes'] ?? null,
                'shipping_fee' => $shippingFee,
                'utm_source' => session('utm_source'),
                'ip' => request()->ip(),
            ]);

            foreach ($lines as $l) {
                /** @var Variant $v */
                $v = $l['variant'];
                $order->items()->create([
                    'variant_id' => $v->id,
                    'product_name' => $v->product->name,
                    'variant_name' => $v->name,
                    'price' => $v->price,
                    'qty' => $l['qty'],
                ]);
            }

            $order->recalc();

            return $order->fresh(['items', 'customer']);
        });
    }

    public function shippingForSingle(Variant $v, ?Governorate $gov, int $subtotal): int
    {
        if (! $gov || $v->free_shipping) {
            return 0;
        }
        $freeOver = (int) setting('free_shipping_over');

        return $freeOver && $subtotal >= $freeOver ? 0 : $gov->shipping_fee;
    }
}
