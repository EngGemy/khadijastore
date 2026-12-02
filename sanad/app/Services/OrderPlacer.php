<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Variant;
use Illuminate\Support\Facades\DB;

class OrderPlacer
{
    public function __construct(
        private Inventory $inventory,
        private CouponService $coupons,
    ) {}

    /**
     * @param  array<int, array{variant: Variant, qty: int}>  $lines
     */
    public function place(array $lines, array $customer, string $source, int $shippingFee, ?string $couponCode = null): Order
    {
        return DB::transaction(function () use ($lines, $customer, $source, $shippingFee, $couponCode) {
            foreach ($lines as $l) {
                $this->inventory->assertAvailable($l['variant'], (int) $l['qty']);
            }

            $phone = normalize_phone($customer['phone'], 'EG') ?? $customer['phone'];
            $subtotal = collect($lines)->sum(fn ($l) => (int) $l['variant']->price * (int) $l['qty']);

            $coupon = null;
            $discount = 0;
            if (filled($couponCode)) {
                $resolved = $this->coupons->resolve((string) $couponCode, $subtotal);
                $coupon = $resolved['coupon'];
                $discount = $resolved['discount'];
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
                'coupon_id' => $coupon?->id,
                'coupon_code' => $coupon?->code,
                'discount_amount' => $discount,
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
            $this->inventory->deductForOrder($order);

            if ($coupon) {
                $this->coupons->markUsed($coupon);
            }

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
