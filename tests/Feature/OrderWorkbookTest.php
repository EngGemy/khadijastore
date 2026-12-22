<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Support\OrderWorkbook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderWorkbookTest extends TestCase
{
    use RefreshDatabase;

    public function test_workbook_file_contains_summary_orders_and_items(): void
    {
        $order = Order::create([
            'customer_name' => 'هدى',
            'phone' => '01011112222',
            'source' => 'checkout',
            'status' => OrderStatus::Confirmed,
            'subtotal' => 500,
            'shipping_fee' => 50,
            'total' => 550,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_name' => 'اشوجندا',
            'variant_name' => '100 جرام',
            'price' => 250,
            'qty' => 2,
            'line_total' => 500,
        ]);

        $path = tempnam(sys_get_temp_dir(), 'sanad-xlsx');
        OrderWorkbook::write(Order::query()->with(['items', 'governorate'])->get(), $path);

        $this->assertFileExists($path);
        $this->assertGreaterThan(1000, filesize($path));

        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $workbook = $zip->getFromName('xl/workbook.xml');
        $zip->close();
        @unlink($path);

        $this->assertNotFalse($workbook);
        $this->assertStringContainsString('الملخص', $workbook);
        $this->assertStringContainsString('الطلبات', $workbook);
        $this->assertStringContainsString('الأصناف', $workbook);
    }

    public function test_admin_can_download_the_orders_workbook(): void
    {
        $user = User::factory()->create([
            'is_active' => true,
            'role' => 'admin',
        ]);
        Order::create([
            'customer_name' => 'سامي',
            'phone' => '01033334444',
            'source' => 'manual',
            'status' => OrderStatus::New,
            'total' => 200,
        ]);

        $this->actingAs($user)
            ->get(route('filament.admin.orders.export'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
