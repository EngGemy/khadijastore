<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'usage_methods')) {
            Schema::table('products', function (Blueprint $t) {
                $t->json('usage_methods')->nullable()->after('how_to_use');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'usage_methods')) {
            Schema::table('products', function (Blueprint $t) {
                $t->dropColumn('usage_methods');
            });
        }
    }
};
