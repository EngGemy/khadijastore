<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Product $product)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'city' => ['nullable', 'string', 'max:60'],
            'phone' => ['nullable', 'string', 'max:20'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['required', 'string', 'min:5', 'max:1000'],
            'website' => ['prohibited'],
        ], [
            'name.required' => 'اكتب اسمك',
            'body.required' => 'اكتب رأيك',
            'body.min' => 'اكتب رأيك بتفصيل أكتر شوية',
        ]);

        // verified = the phone matches a delivered order that contained this product
        $phone = normalize_eg_phone($data['phone'] ?? '')
            ?? preg_replace('/\D/', '', (string) ($data['phone'] ?? ''));
        $order = $phone ? Order::where('phone', $phone)->where('status', 'delivered')
            ->whereHas('items.variant', fn ($q) => $q->where('product_id', $product->id))->latest()->first() : null;

        Review::create([
            'product_id' => $product->id,
            'order_id' => $order?->id,
            'name' => $data['name'],
            'city' => $data['city'] ?? null,
            'phone' => $phone ?: null,
            'rating' => $data['rating'],
            'body' => $data['body'],
            'is_verified' => (bool) $order,
            'is_approved' => false,
        ]);

        return back()->with('toast', 'شكرًا! رأيك هيظهر بعد المراجعة');
    }
}
