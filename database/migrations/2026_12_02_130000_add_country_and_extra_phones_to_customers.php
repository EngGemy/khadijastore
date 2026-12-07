<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $t) {
            if (! Schema::hasColumn('customers', 'country_code')) {
                $t->string('country_code', 8)->default('EG')->after('phone');
            }
            if (! Schema::hasColumn('customers', 'phone_alt')) {
                $t->string('phone_alt', 32)->nullable()->after('country_code');
            }
            if (! Schema::hasColumn('customers', 'whatsapp')) {
                $t->string('whatsapp', 32)->nullable()->after('phone_alt');
            }
        });

        Schema::table('orders', function (Blueprint $t) {
            if (! Schema::hasColumn('orders', 'country_code')) {
                $t->string('country_code', 8)->default('EG')->after('phone');
            }
            if (! Schema::hasColumn('orders', 'phone_alt')) {
                $t->string('phone_alt', 32)->nullable()->after('country_code');
            }
            if (! Schema::hasColumn('orders', 'whatsapp')) {
                $t->string('whatsapp', 32)->nullable()->after('phone_alt');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $t) {
            $cols = array_values(array_filter(
                ['country_code', 'phone_alt', 'whatsapp'],
                fn ($c) => Schema::hasColumn('customers', $c)
            ));
            if ($cols) {
                $t->dropColumn($cols);
            }
        });
        Schema::table('orders', function (Blueprint $t) {
            $cols = array_values(array_filter(
                ['country_code', 'phone_alt', 'whatsapp'],
                fn ($c) => Schema::hasColumn('orders', $c)
            ));
            if ($cols) {
                $t->dropColumn($cols);
            }
        });
    }
};
