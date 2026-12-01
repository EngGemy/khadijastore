<?php

namespace App\Observers;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use App\Models\User;
use Filament\Notifications\Actions\Action;
use Filament\Notifications\Notification;

class OrderObserver
{
    /** Bell notification for the team on every new order. */
    public function created(Order $order): void
    {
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
}
