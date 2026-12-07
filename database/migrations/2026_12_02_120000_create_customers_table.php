<?php

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customers')) {
            Schema::create('customers', function (Blueprint $t) {
                $t->id();
                $t->string('phone', 20)->unique(); // 00201xxxxxxxxx
                $t->string('name');
                $t->foreignId('governorate_id')->nullable()->constrained()->nullOnDelete();
                $t->string('area')->nullable();
                $t->string('address')->nullable();
                $t->text('notes')->nullable();
                $t->unsignedInteger('orders_count')->default(0);
                $t->timestamp('last_ordered_at')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasColumn('orders', 'customer_id')) {
            Schema::table('orders', function (Blueprint $t) {
                $t->foreignId('customer_id')->nullable()->after('phone')->constrained()->nullOnDelete();
            });
        }

        // Backfill without SoftDeletes scope — deleted_at may not exist yet.
        Order::withoutGlobalScopes()->orderBy('id')->chunkById(100, function ($orders) {
            foreach ($orders as $order) {
                $phone = normalize_eg_phone($order->phone);
                if (! $phone) {
                    continue;
                }

                if ($order->phone !== $phone) {
                    $order->phone = $phone;
                    $order->saveQuietly();
                }

                Customer::syncFromOrder($order);
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'customer_id')) {
            Schema::table('orders', function (Blueprint $t) {
                $t->dropConstrainedForeignId('customer_id');
            });
        }
        Schema::dropIfExists('customers');
    }
};
