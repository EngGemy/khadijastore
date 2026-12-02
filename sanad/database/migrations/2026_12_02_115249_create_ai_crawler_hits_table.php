<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_crawler_hits', function (Blueprint $t) {
            $t->id();
            $t->string('bot', 64);
            $t->string('path', 500);
            $t->date('hit_date');
            $t->unsignedInteger('hits')->default(1);
            $t->string('last_user_agent', 500)->nullable();
            $t->string('last_ip', 45)->nullable();
            $t->timestamps();

            $t->unique(['bot', 'path', 'hit_date']);
            $t->index(['hit_date', 'bot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_crawler_hits');
    }
};
