<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->softDeletes()->after('updated_at');
        });

        Schema::table('customers', function (Blueprint $t) {
            $t->softDeletes()->after('updated_at');
        });

        Schema::create('deletion_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('user_name')->nullable();
            $t->string('user_email')->nullable();
            $t->string('subject_type');
            $t->unsignedBigInteger('subject_id');
            $t->string('subject_label');
            $t->string('action')->default('delete');
            $t->text('reason')->nullable();
            $t->json('snapshot')->nullable();
            $t->string('ip')->nullable();
            $t->timestamps();

            $t->index(['subject_type', 'subject_id']);
            $t->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deletion_logs');
        Schema::table('orders', function (Blueprint $t) {
            $t->dropSoftDeletes();
        });
        Schema::table('customers', function (Blueprint $t) {
            $t->dropSoftDeletes();
        });
    }
};
