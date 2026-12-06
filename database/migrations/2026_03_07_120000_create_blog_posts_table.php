<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('blog_posts')) {
            return;
        }

        Schema::create('blog_posts', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('excerpt', 320)->nullable();
            $t->longText('body');
            $t->json('sections')->nullable();
            $t->json('faqs')->nullable();
            $t->string('cover')->nullable();
            $t->string('focus_keyword', 120)->nullable();
            $t->string('geo_answer', 500)->nullable();
            $t->json('product_ids')->nullable();
            $t->string('cta_label', 80)->nullable();
            $t->string('cta_url')->nullable();
            $t->string('meta_title')->nullable();
            $t->string('meta_description', 180)->nullable();
            $t->string('source', 20)->default('manual');
            $t->boolean('is_active')->default(true);
            $t->boolean('is_featured')->default(true);
            $t->timestamp('published_at')->nullable()->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_posts');
    }
};
