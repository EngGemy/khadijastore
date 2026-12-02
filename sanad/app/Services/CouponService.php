<?php

namespace App\Services;

use App\Models\Coupon;
use InvalidArgumentException;

class CouponService
{
    /**
     * @return array{coupon: Coupon, discount: int}
     */
    public function resolve(string $code, int $subtotal): array
    {
        $normalized = Coupon::normalizeCode($code);
        if (! $normalized) {
            throw new InvalidArgumentException('اكتب كود الخصم');
        }

        $coupon = Coupon::query()->where('code', $normalized)->first();
        if (! $coupon || ! $coupon->is_active) {
            throw new InvalidArgumentException('كود الخصم غير صالح');
        }
        if ($coupon->isExpired()) {
            throw new InvalidArgumentException('كود الخصم منتهي أو لسه ما بدأش');
        }
        if ($coupon->isExhausted()) {
            throw new InvalidArgumentException('كود الخصم استُهلك بالكامل');
        }
        if ($coupon->min_subtotal !== null && $subtotal < $coupon->min_subtotal) {
            throw new InvalidArgumentException('الحد الأدنى للطلب '.money((int) $coupon->min_subtotal));
        }

        $discount = $coupon->discountFor($subtotal);
        if ($discount <= 0) {
            throw new InvalidArgumentException('الكود مش بينطبق على المبلغ ده');
        }

        return compact('coupon', 'discount');
    }

    public function markUsed(Coupon $coupon): void
    {
        $coupon->increment('used_count');
    }
}
