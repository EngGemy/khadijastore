<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\BlockedPhone;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Variant;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderPlacer
{
    /**
     * @param  array<int, array{variant: Variant, qty: int, price?: int, variant_name?: string, product_name?: string}>  $lines
     */
    public function place(array $lines, array $customer, string $source, int $shippingFee): Order
    {
        return DB::transaction(function () use ($lines, $customer, $source, $shippingFee) {
            $phone = normalize_phone($customer['phone'], 'EG') ?? $customer['phone'];
            if (BlockedPhone::isBlocked($phone, 'EG')) {
                throw new RuntimeException('مش هنقدر نستقبل الطلب من الرقم ده. لو في مشكلة كلمنا على واتساب.');
            }

            $order = Order::create([
                'status' => OrderStatus::New,
                'source' => $source,
                'customer_name' => $customer['name'],
                'phone' => $phone,
                'country_code' => 'EG',
                'governorate_id' => $customer['governorate_id'] ?? null,
                'area' => $customer['area'] ?? null,
                'address' => $customer['address'] ?? null,
                'notes' => $customer['notes'] ?? null,
                'shipping_fee' => $shippingFee,
                'currency' => currency_code(),
                'utm_source' => session('utm_source'),
                'ip' => request()->ip(),
            ]);

            foreach ($lines as $l) {
                /** @var Variant $v */
                $v = $l['variant'];
                $v->loadMissing('product');
                $order->items()->create([
                    'variant_id' => $v->id,
                    'product_name' => $l['product_name'] ?? $v->product->name,
                    'variant_name' => $l['variant_name'] ?? $v->name,
                    'price' => array_key_exists('price', $l) ? (int) $l['price'] : (int) $v->price,
                    'qty' => $l['qty'],
                ]);
            }

            $order->recalc();

            return $order->fresh(['items', 'customer']);
        });
    }

    public function shippingForSingle(Variant $v, ?Governorate $gov, int $subtotal, bool $anyFreeShipping = false): int
    {
        if (! $gov || $v->free_shipping || $anyFreeShipping) {
            return 0;
        }
        $freeOver = (int) shop_amount((int) setting('free_shipping_over'));

        return $freeOver && $subtotal >= $freeOver ? 0 : $gov->shipping_fee;
    }
}
