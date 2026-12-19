<?php

namespace App\Http\Controllers;

use App\Models\Governorate;
use App\Models\Variant;
use App\Services\AutoPairOffer;
use App\Services\Cart;
use App\Services\OrderPlacer;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(
        private Cart $cart,
        private AutoPairOffer $pairOffers,
        private OrderPlacer $placer,
    ) {}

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

        $attached = $this->cart->add($variant->id, $data['qty'] ?? 1, withPairOffers: true);

        $message = 'اتضاف للسلة';
        if ($attached !== []) {
            $pct = $attached[0]['discount_pct'] ?? $this->pairOffers->discountPercent();
            $names = collect($attached)->pluck('product')->implode(' و');
            $message = count($attached) === 1
                ? "اتضاف للسلة · ومعاه {$names} بخصم {$pct}٪"
                : "اتضاف للسلة · ومعاه عرض تكميلي على {$names} بخصم {$pct}٪";
        }

        return response()->json([
            'message' => $message,
            'cart' => $this->cart->toArray(),
            'pair_offers' => $attached,
            'pixel' => ['content_ids' => [(string) $variant->id], 'value' => $variant->price * ($data['qty'] ?? 1), 'currency' => currency_code()],
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['variant_id' => ['required', 'integer'], 'qty' => ['required', 'integer', 'min:0', 'max:'.Cart::MAX_QTY]]);
        $this->cart->set($data['variant_id'], $data['qty']);

        return response()->json(['cart' => $this->cart->toArray()]);
    }

    public function summary()
    {
        return response()->json(['cart' => $this->cart->toArray()]);
    }

    /** Live shipping quote when the customer picks a governorate. */
    public function shipping(Request $request)
    {
        $gov = Governorate::find($request->integer('governorate_id'));
        $variant = $request->filled('variant_id')
            ? Variant::with('product')->find($request->integer('variant_id'))
            : null;
        $qty = max(1, $request->integer('qty', 1));

        if ($variant) {
            $selected = $request->has('pair_variant_ids')
                ? array_map('intval', (array) $request->input('pair_variant_ids', []))
                : null;

            $addons = $variant->product
                ? $this->pairOffers->filterSelected($variant->product, $selected, [$variant->id])
                : collect();

            $sub = (int) $variant->price * $qty
                + (int) $addons->sum(fn (array $l) => $l['price'] * $l['qty']);
            $anyFree = (bool) $variant->free_shipping
                || $addons->contains(fn (array $l) => (bool) $l['variant']->free_shipping);
            $fee = $this->placer->shippingForSingle($variant, $gov, $sub, $anyFree);

            return response()->json([
                'subtotal' => $sub,
                'shipping' => $fee,
                'total' => $sub + $fee,
                'delivery_time' => $gov?->delivery_time,
                'pair_offers' => $addons->map(fn (array $l) => [
                    'variant_id' => $l['variant']->id,
                    'product' => $l['product_name'],
                    'variant' => $l['variant']->name,
                    'price' => $l['price'],
                    'list_price' => $l['list_price'],
                    'discount_pct' => $l['discount_pct'],
                ])->values()->all(),
            ]);
        }

        $sub = $this->cart->subtotal();
        $fee = $this->cart->shippingFor($gov);

        return response()->json(['subtotal' => $sub, 'shipping' => $fee, 'total' => $sub + $fee, 'delivery_time' => $gov?->delivery_time]);
    }
}
