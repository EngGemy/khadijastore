<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\QuickOrderRequest;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Variant;
use App\Services\AutoPairOffer;
use App\Services\Cart;
use App\Services\OrderPlacer;

class CheckoutController extends Controller
{
    public function __construct(
        private Cart $cart,
        private OrderPlacer $placer,
        private AutoPairOffer $pairOffers,
    ) {}

    public function show()
    {
        $lines = $this->cart->lines();
        if ($lines->isEmpty()) {
            return redirect()->route('cart')->with('toast', 'السلة فاضية');
        }

        return view('store.checkout', [
            'lines' => $lines,
            'subtotal' => $this->cart->subtotal(),
            'governorates' => Governorate::active()->get(),
        ]);
    }

    public function store(CheckoutRequest $request)
    {
        $lines = $this->cart->lines();
        if ($lines->isEmpty()) {
            return redirect()->route('cart')->with('toast', 'السلة فاضية');
        }

        $placeLines = $lines->map(fn (array $l) => [
            'variant' => $l['variant'],
            'qty' => $l['qty'],
            'price' => $l['price'],
            'variant_name' => $l['auto_offer']
                ? $this->pairOffers->variantLabel($l['variant'], $l['discount_pct'])
                : $l['variant']->name,
        ])->all();

        $gov = Governorate::find($request->integer('governorate_id'));
        try {
            $order = $this->placer->place($placeLines, $request->validated(), 'checkout', $this->cart->shippingFor($gov));
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['phone' => $e->getMessage()]);
        }
        $this->cart->clear();
        session()->put('last_order', $order->code);

        return redirect()->route('order.done', $order->code);
    }

    /** «اطلب سريع»: one product (+ optional auto pair offers), name + phone + address, no cart. */
    public function quick(QuickOrderRequest $request)
    {
        $variant = Variant::with('product')->whereKey($request->integer('variant_id'))->where('is_active', true)->whereNotNull('price')->firstOrFail();
        $qty = $request->integer('qty');
        $gov = Governorate::find($request->integer('governorate_id'));

        $selected = $request->has('pair_variant_ids')
            ? array_map('intval', (array) $request->input('pair_variant_ids', []))
            : null;

        $addons = $this->pairOffers->filterSelected($variant->product, $selected, [$variant->id]);

        $lines = [[
            'variant' => $variant,
            'qty' => $qty,
            'price' => (int) $variant->price,
        ]];

        foreach ($addons as $addon) {
            $lines[] = [
                'variant' => $addon['variant'],
                'qty' => $addon['qty'],
                'price' => $addon['price'],
                'product_name' => $addon['product_name'],
                'variant_name' => $addon['label'],
            ];
        }

        $subtotal = collect($lines)->sum(fn (array $l) => $l['price'] * $l['qty']);
        $anyFree = collect($lines)->contains(fn (array $l) => (bool) $l['variant']->free_shipping);
        $fee = $this->placer->shippingForSingle($variant, $gov, $subtotal, $anyFree);

        try {
            $order = $this->placer->place($lines, $request->validated(), 'quick', $fee);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        session()->put('last_order', $order->code);

        return response()->json(['redirect' => route('order.done', $order->code)]);
    }

    public function done(string $code)
    {
        // only the browser that placed the order can see its details
        abort_unless(session('last_order') === $code, 404);
        $order = Order::with('items', 'governorate')->where('code', $code)->firstOrFail();

        return view('store.done', compact('order'));
    }
}
