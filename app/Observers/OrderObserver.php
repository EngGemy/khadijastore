<?php

namespace App\Observers;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\User;
use App\Services\Inventory;
use Filament\Notifications\Actions\Action;
use Filament\Notifications\Notification;

class OrderObserver
{
    /** Bell notification for the team on every new order. */
    public function created(Order $order): void
    {
        OrderStatusLog::create([
            'order_id' => $order->id,
            'user_id' => auth()->id(),
            'from_status' => null,
            'to_status' => $order->status instanceof OrderStatus ? $order->status->value : (string) $order->status,
            'note' => 'إنشاء الطلب',
        ]);

        // items are added right after create; defer so the total is right
        dispatch(function () use ($order) {
            $order->refresh();
            Notification::make()
                ->title("طلب جديد {$order->code}")
                ->body("{$order->customer_name} · {$order->total} ج · ".($order->source === 'quick' ? 'طلب سريع' : 'من السلة'))
                ->icon('heroicon-o-shopping-bag')
                ->iconColor('warning')
                ->actions([Action::make('open')->label('افتح الطلب')->url(OrderResource::getUrl('edit', ['record' => $order]))])
                ->sendToDatabase(User::all());
        })->afterResponse();
    }

    public function updated(Order $order): void
    {
        if (! $order->wasChanged('status')) {
            return;
        }

        $previous = $order->getOriginal('status');
        $previousValue = $previous instanceof OrderStatus ? $previous->value : (string) $previous;
        $toValue = $order->status instanceof OrderStatus ? $order->status->value : (string) $order->status;

        OrderStatusLog::create([
            'order_id' => $order->id,
            'user_id' => auth()->id(),
            'from_status' => $previousValue ?: null,
            'to_status' => $toValue,
            'note' => $order->cancel_reason,
        ]);

        if (! class_exists(Inventory::class)) {
            return;
        }

        $inventory = app(Inventory::class);

        if (in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Returned], true)) {
            $inventory->restoreForOrder($order);
        }
    }
}
