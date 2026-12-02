<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\QuickOrderRequest;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Variant;
use App\Services\Cart;
use App\Services\OrderPlacer;

class CheckoutController extends Controller
{
    public function __construct(private Cart $cart, private OrderPlacer $placer) {}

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

        $gov = Governorate::find($request->integer('governorate_id'));
        try {
            $order = $this->placer->place(
                $lines->all(),
                $request->validated(),
                'checkout',
                $this->cart->shippingFor($gov),
                $request->input('coupon_code'),
            );
        } catch (\InvalidArgumentException|\RuntimeException $e) {
            return back()->withInput()->withErrors(['coupon_code' => $e->getMessage()]);
        }
        $this->cart->clear();
        session()->put('last_order', $order->code);

        return redirect()->route('order.done', $order->code);
    }

    /** «اطلب سريع»: one product, name + phone + address, no cart. */
    public function quick(QuickOrderRequest $request)
    {
        $variant = Variant::with('product')->whereKey($request->integer('variant_id'))->where('is_active', true)->whereNotNull('price')->firstOrFail();
        $qty = $request->integer('qty');
        $gov = Governorate::find($request->integer('governorate_id'));
        $fee = $this->placer->shippingForSingle($variant, $gov, $variant->price * $qty);

        $order = $this->placer->place([['variant' => $variant, 'qty' => $qty]], $request->validated(), 'quick', $fee);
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
