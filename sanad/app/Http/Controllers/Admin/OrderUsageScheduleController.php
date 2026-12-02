<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\UsagePlanGenerator;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderUsageScheduleController extends Controller
{
    public function show(Request $request, Order $order, UsagePlanGenerator $generator): View
    {
        $order->load(['items.variant.product', 'governorate']);

        $token = (string) $request->query('token', '');
        abort_if($token === '', 404);

        $plan = $generator->recall($token);
        abort_if(! $plan || (int) ($plan['order_id'] ?? 0) !== (int) $order->id, 404);

        return view('filament.orders.usage-schedule', [
            'order' => $order,
            'plan' => $plan,
            'productName' => $plan['product_name'],
            'schedule' => $plan['schedule'],
            'coach' => $plan['coach'],
            'intake' => $plan['intake'] ?? [],
        ]);
    }
}
