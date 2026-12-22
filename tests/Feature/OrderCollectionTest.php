<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource\Pages\EditOrder;
use App\Filament\Resources\OrderResource\Pages\ListOrders;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrderCollectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_collection_amount_stamps_the_collection_time(): void
    {
        $order = Order::create([
            'customer_name' => 'منى',
            'phone' => '01012345678',
            'source' => 'checkout',
            'status' => OrderStatus::Delivered,
            'total' => 450,
        ]);

        $this->assertFalse($order->fresh()->isCollected());
        $this->assertTrue($order->fresh()->isShipped());

        $order->update(['collected_amount' => 450, 'collection_proof' => 'collections/transfer.jpg']);

        $order->refresh();
        $this->assertTrue($order->isCollected());
        $this->assertNotNull($order->collected_at);
        $this->assertSame('collections/transfer.jpg', $order->collection_proof);
    }

    public function test_collection_and_shipping_filters_split_orders(): void
    {
        $waiting = Order::create([
            'customer_name' => 'أحمد',
            'phone' => '01112345678',
            'source' => 'checkout',
            'status' => OrderStatus::Confirmed,
            'total' => 200,
        ]);
        $shipped = Order::create([
            'customer_name' => 'سارة',
            'phone' => '01212345678',
            'source' => 'checkout',
            'status' => OrderStatus::Shipped,
            'total' => 300,
        ]);
        $collected = Order::create([
            'customer_name' => 'هدى',
            'phone' => '01512345678',
            'source' => 'checkout',
            'status' => OrderStatus::Delivered,
            'total' => 500,
            'collected_amount' => 500,
            'collected_at' => now(),
        ]);

        $this->assertTrue(Order::query()->notShipped()->whereKey($waiting->id)->exists());
        $this->assertTrue(Order::query()->awaitingCollection()->whereKey($shipped->id)->exists());
        $this->assertTrue(Order::query()->collected()->whereKey($collected->id)->exists());
        $this->assertFalse(Order::query()->awaitingCollection()->whereKey($collected->id)->exists());
    }

    public function test_admin_can_record_collection_from_the_order_page(): void
    {
        $user = User::factory()->create();
        $order = Order::create([
            'customer_name' => 'كريم',
            'phone' => '01098765432',
            'source' => 'manual',
            'status' => OrderStatus::Shipped,
            'total' => 380,
        ]);

        Livewire::actingAs($user)->test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->fillForm([
                'collected_amount' => 380,
                'collection_note' => 'إنستاباي',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $order->refresh();
        $this->assertSame(380, $order->collected_amount);
        $this->assertSame('إنستاباي', $order->collection_note);
        $this->assertNotNull($order->collected_at);

        Livewire::actingAs($user)->test(ListOrders::class)
            ->set('activeTab', 'collected')
            ->assertOk()
            ->assertCanSeeTableRecords([$order]);
    }
}
