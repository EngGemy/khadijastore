<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            if (! Schema::hasColumn('products', 'dose_grams')) {
                $t->decimal('dose_grams', 8, 2)->nullable()->after('how_to_use');
            }
            if (! Schema::hasColumn('products', 'take_days')) {
                $t->unsignedTinyInteger('take_days')->nullable()->after('dose_grams');
            }
            if (! Schema::hasColumn('products', 'rest_days')) {
                $t->unsignedTinyInteger('rest_days')->nullable()->after('take_days');
            }
            if (! Schema::hasColumn('products', 'dose_timing')) {
                $t->string('dose_timing')->nullable()->after('rest_days');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $cols = array_values(array_filter(
                ['dose_grams', 'take_days', 'rest_days', 'dose_timing'],
                fn ($c) => Schema::hasColumn('products', $c)
            ));
            if ($cols) {
                $t->dropColumn($cols);
            }
        });
    }
};
