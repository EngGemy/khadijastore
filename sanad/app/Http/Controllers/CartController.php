<?php

namespace App\Http\Controllers;

use App\Models\Governorate;
use App\Models\Variant;
use App\Services\Cart;
use App\Services\CouponService;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class CartController extends Controller
{
    public function __construct(private Cart $cart) {}

    public function show()
    {
        return view('store.cart', ['lines' => $this->cart->lines(), 'subtotal' => $this->cart->subtotal()]);
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:'.Cart::MAX_QTY],
        ]);
        $variant = Variant::whereKey($data['variant_id'])->where('is_active', true)->whereNotNull('price')->first();
        if (! $variant) {
            return response()->json(['message' => 'المنتج ده مش متاح للطلب أونلاين دلوقتي، كلمنا واتساب.'], 422);
        }

        try {
            $this->cart->add($variant->id, $data['qty'] ?? 1);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'اتضاف للسلة',
            'cart' => $this->cart->toArray(),
            'pixel' => ['content_ids' => [(string) $variant->id], 'value' => $variant->price * ($data['qty'] ?? 1), 'currency' => 'EGP'],
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['variant_id' => ['required', 'integer'], 'qty' => ['required', 'integer', 'min:0', 'max:'.Cart::MAX_QTY]]);
        try {
            $this->cart->set($data['variant_id'], $data['qty']);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['cart' => $this->cart->toArray()]);
    }

    public function coupon(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:40']]);
        try {
            $resolved = app(CouponService::class)->resolve($data['code'], $this->cart->subtotal());
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'code' => $resolved['coupon']->code,
            'discount' => $resolved['discount'],
            'subtotal' => $this->cart->subtotal(),
        ]);
    }

    public function summary()
    {
        return response()->json(['cart' => $this->cart->toArray()]);
    }

    /** Live shipping quote when the customer picks a governorate. */
    public function shipping(Request $request)
    {
        $gov = Governorate::find($request->integer('governorate_id'));
        $variant = $request->filled('variant_id') ? Variant::find($request->integer('variant_id')) : null;
        $qty = max(1, $request->integer('qty', 1));

        if ($variant) {
            $sub = (int) $variant->price * $qty;
            $fee = app(\App\Services\OrderPlacer::class)->shippingForSingle($variant, $gov, $sub);
        } else {
            $sub = $this->cart->subtotal();
            $fee = $this->cart->shippingFor($gov);
        }

        return response()->json(['subtotal' => $sub, 'shipping' => $fee, 'total' => $sub + $fee, 'delivery_time' => $gov?->delivery_time]);
    }
}
