<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\UsagePlan;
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

    public function showSaved(Order $order, UsagePlan $plan): View
    {
        abort_unless((int) $plan->order_id === (int) $order->id, 404);

        $order->load(['items.variant.product', 'governorate']);
        $payload = $plan->toViewPlan();

        return view('filament.orders.usage-schedule', [
            'order' => $order,
            'plan' => $payload,
            'productName' => $payload['product_name'],
            'schedule' => $payload['schedule'],
            'coach' => $payload['coach'],
            'intake' => $payload['intake'] ?? [],
        ]);
    }
}
