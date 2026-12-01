<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            // Internal quote pricing by weight. Never shown on the storefront.
            $t->decimal('cost_per_gram', 10, 4)->nullable();
            $t->decimal('price_per_gram', 10, 4)->nullable();
            $t->decimal('discount_price_per_gram', 10, 4)->nullable(); // optional, lower than price_per_gram
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->dropColumn(['cost_per_gram', 'price_per_gram', 'discount_price_per_gram']);
        });
    }
};
