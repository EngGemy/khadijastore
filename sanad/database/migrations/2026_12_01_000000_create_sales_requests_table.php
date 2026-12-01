<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A consultation, a call or a follow-up: from the website form or added by the team.
        Schema::create('sales_requests', function (Blueprint $t) {
            $t->id();
            $t->string('type')->default('call');              // consultation | call | follow_up
            $t->string('status')->default('open');            // open | done | cancelled
            $t->string('source')->default('manual');          // site | manual
            $t->string('customer_name');
            $t->string('phone');
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->text('message')->nullable();                  // what the customer wrote
            $t->timestamp('scheduled_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->text('notes')->nullable();                    // internal, never shown to the customer
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->string('ip')->nullable();
            $t->timestamps();
            $t->index(['status', 'scheduled_at']);
            $t->index('phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_requests');
    }
};
