<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'collected_amount')) {
                $table->unsignedInteger('collected_amount')->nullable()->after('total');
            }
            if (! Schema::hasColumn('orders', 'collection_proof')) {
                $table->string('collection_proof')->nullable()->after('collected_amount');
            }
            if (! Schema::hasColumn('orders', 'collected_at')) {
                $table->timestamp('collected_at')->nullable()->after('collection_proof');
            }
            if (! Schema::hasColumn('orders', 'collection_note')) {
                $table->string('collection_note', 160)->nullable()->after('collected_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['collected_amount', 'collection_proof', 'collected_at', 'collection_note'],
                fn ($c) => Schema::hasColumn('orders', $c)
            ));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
