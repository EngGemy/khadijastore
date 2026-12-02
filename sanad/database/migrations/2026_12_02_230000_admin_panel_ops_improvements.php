<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'is_active')) {
                $t->boolean('is_active')->default(true)->after('password');
            }
            if (! Schema::hasColumn('users', 'role')) {
                $t->string('role')->default('admin')->after('is_active'); // admin | staff
            }
        });

        Schema::table('orders', function (Blueprint $t) {
            if (! Schema::hasColumn('orders', 'tracking_number')) {
                $t->string('tracking_number')->nullable()->after('shipped_at');
            }
            if (! Schema::hasColumn('orders', 'carrier')) {
                $t->string('carrier')->nullable()->after('tracking_number');
            }
            if (! Schema::hasColumn('orders', 'shipped_note')) {
                $t->string('shipped_note')->nullable()->after('carrier');
            }
        });

        Schema::table('sales_requests', function (Blueprint $t) {
            if (! Schema::hasColumn('sales_requests', 'country_code')) {
                $t->string('country_code', 2)->default('EG')->after('phone');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $cols = array_values(array_filter(['is_active', 'role'], fn ($c) => Schema::hasColumn('users', $c)));
            if ($cols) {
                $t->dropColumn($cols);
            }
        });

        Schema::table('orders', function (Blueprint $t) {
            $cols = array_values(array_filter(
                ['tracking_number', 'carrier', 'shipped_note'],
                fn ($c) => Schema::hasColumn('orders', $c)
            ));
            if ($cols) {
                $t->dropColumn($cols);
            }
        });

        Schema::table('sales_requests', function (Blueprint $t) {
            if (Schema::hasColumn('sales_requests', 'country_code')) {
                $t->dropColumn('country_code');
            }
        });
    }
};
