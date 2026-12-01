<?php

namespace App\Http\Controllers;

use App\Enums\SalesRequestStatus;
use App\Filament\Resources\SalesRequestResource;
use App\Http\Requests\SalesRequestRequest;
use App\Models\Order;
use App\Models\SalesRequest;
use App\Models\User;
use Filament\Notifications\Actions\Action;
use Filament\Notifications\Notification;

class SalesRequestController extends Controller
{
    public function store(SalesRequestRequest $request)
    {
        $data = $request->validated();
        $order = isset($data['order_code']) ? Order::where('code', $data['order_code'])->first() : null;

        $req = SalesRequest::create([
            'type' => $data['type'],
            'status' => SalesRequestStatus::Open,
            'source' => 'site',
            'customer_name' => $data['name'],
            'phone' => $data['phone'],
            'order_id' => $order?->id,
            'message' => $data['message'] ?? null,
            'scheduled_at' => SalesRequest::presetAt($data['when']),
            'ip' => $request->ip(),
        ]);

        // bell notification for the team, after the customer has their answer
        dispatch(function () use ($req) {
            $req->refresh();
            Notification::make()
                ->title("متابعة جديدة من الموقع · {$req->type->getLabel()}")
                ->body("{$req->customer_name} · {$req->phone}")
                ->icon('heroicon-o-phone-arrow-up-right')
                ->iconColor('warning')
                ->actions([Action::make('open')->label('افتح المتابعة')->url(SalesRequestResource::getUrl('edit', ['record' => $req]))])
                ->sendToDatabase(User::all());
        })->afterResponse();

        return response()->json([
            'message' => 'تمام، استلمنا طلبك وهنكلمك في أقرب وقت',
            'id' => $req->id,
        ]);
    }
}
