<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            if (! Schema::hasColumn('orders', 'discount_type')) {
                $t->string('discount_type')->default('percent')->after('shipping_fee'); // percent | fixed
            }
            if (! Schema::hasColumn('orders', 'discount_value')) {
                $t->unsignedInteger('discount_value')->default(0)->after('discount_type');
            }
            if (! Schema::hasColumn('orders', 'discount')) {
                $t->unsignedInteger('discount')->default(0)->after('discount_value'); // مبلغ الخصم المحسوب بالجنيه
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $cols = array_values(array_filter(
                ['discount_type', 'discount_value', 'discount'],
                fn ($c) => Schema::hasColumn('orders', $c)
            ));
            if ($cols) {
                $t->dropColumn($cols);
            }
        });
    }
};
