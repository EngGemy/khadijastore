<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class WhatsappTemplate extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort');
    }

    public function render(Order $order): string
    {
        $order->loadMissing(['items', 'governorate']);
        $items = $order->items->map(fn ($i) => "• {$i->product_name} ({$i->variant_name}) × {$i->qty}")->implode("\n");
        $address = implode('، ', array_filter([$order->governorate?->name, $order->area, $order->address]));

        return strtr($this->body, [
            '{name}' => $order->customer_name,
            '{code}' => $order->code,
            '{items}' => $items,
            '{total}' => number_format((int) $order->total),
            '{phone}' => $order->phone,
            '{address}' => $address,
            '{tracking}' => trim($order->trackingWhatsappLine()) ?: '—',
            '{status}' => $order->status->getLabel(),
        ]);
    }

    public function waUrl(Order $order): string
    {
        return 'https://wa.me/'.$order->phone_intl.'?text='.rawurlencode($this->render($order));
    }
}
