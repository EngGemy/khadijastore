<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class OrderInvoiceController extends Controller
{
    public function show(Request $request, Order $order): View
    {
        $order->load(['items.variant.product.images', 'governorate']);

        return $this->render($request, collect([$order]));
    }

    public function bulk(Request $request): View
    {
        $ids = collect(explode(',', (string) $request->query('ids')))
            ->map(fn ($id) => (int) trim($id))
            ->filter()
            ->unique()
            ->values();

        abort_if($ids->isEmpty(), 404);

        $orders = Order::query()
            ->with(['items.variant.product.images', 'governorate'])
            ->whereIn('id', $ids)
            ->orderByDesc('id')
            ->get();

        abort_if($orders->isEmpty(), 404);

        return $this->render($request, $orders);
    }

    protected function render(Request $request, Collection $orders): View
    {
        $size = $request->query('size') === '80mm' ? '80mm' : 'a4';

        return view('filament.orders.invoice', [
            'order' => $orders->first(),
            'orders' => $orders,
            'size' => $size,
        ]);
    }
}
