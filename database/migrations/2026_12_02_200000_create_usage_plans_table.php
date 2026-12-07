<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('usage_plans')) {
            return;
        }

        Schema::create('usage_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('token', 64)->unique();
            $t->string('headline')->nullable();
            $t->string('product_name')->nullable();
            $t->string('customer_name')->nullable();
            $t->string('customer_phone')->nullable();
            $t->string('source')->default('fallback');
            $t->text('customer_notes')->nullable();
            $t->json('intake')->nullable();
            $t->json('coach')->nullable();
            $t->json('schedule')->nullable();
            $t->json('items')->nullable();
            $t->timestamps();

            $t->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usage_plans');
    }
};
