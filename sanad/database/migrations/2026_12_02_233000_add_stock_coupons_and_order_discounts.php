<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('variants', function (Blueprint $t) {
            // null = لا نتابع المخزون (كمية مفتوحة)
            $t->unsignedInteger('stock')->nullable()->after('cost');
        });

        Schema::create('coupons', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('type')->default('percent'); // percent | fixed
            $t->unsignedInteger('value');
            $t->unsignedInteger('min_subtotal')->nullable();
            $t->unsignedInteger('max_discount')->nullable();
            $t->unsignedInteger('usage_limit')->nullable();
            $t->unsignedInteger('used_count')->default(0);
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->boolean('is_active')->default(true);
            $t->string('note')->nullable();
            $t->timestamps();
        });

        Schema::table('orders', function (Blueprint $t) {
            $t->foreignId('coupon_id')->nullable()->after('shipping_fee')->constrained()->nullOnDelete();
            $t->string('coupon_code')->nullable()->after('coupon_id');
            $t->unsignedInteger('discount_amount')->default(0)->after('coupon_code');
            $t->boolean('stock_deducted')->default(false)->after('shipped_note');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->dropConstrainedForeignId('coupon_id');
            $t->dropColumn(['coupon_code', 'discount_amount', 'stock_deducted']);
        });

        Schema::dropIfExists('coupons');

        Schema::table('variants', function (Blueprint $t) {
            $t->dropColumn('stock');
        });
    }
};
