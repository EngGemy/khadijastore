<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $t) {
            $t->string('country_code', 8)->default('EG')->after('phone');
            $t->string('phone_alt', 32)->nullable()->after('country_code');
            $t->string('whatsapp', 32)->nullable()->after('phone_alt');
        });

        Schema::table('orders', function (Blueprint $t) {
            $t->string('country_code', 8)->default('EG')->after('phone');
            $t->string('phone_alt', 32)->nullable()->after('country_code');
            $t->string('whatsapp', 32)->nullable()->after('phone_alt');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $t) {
            $t->dropColumn(['country_code', 'phone_alt', 'whatsapp']);
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->dropColumn(['country_code', 'phone_alt', 'whatsapp']);
        });
    }
};
