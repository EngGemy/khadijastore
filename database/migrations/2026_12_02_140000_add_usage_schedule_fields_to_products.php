<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->decimal('dose_grams', 8, 2)->nullable()->after('how_to_use');
            $t->unsignedTinyInteger('take_days')->nullable()->after('dose_grams');
            $t->unsignedTinyInteger('rest_days')->nullable()->after('take_days');
            $t->string('dose_timing')->nullable()->after('rest_days');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->dropColumn(['dose_grams', 'take_days', 'rest_days', 'dose_timing']);
        });
    }
};
