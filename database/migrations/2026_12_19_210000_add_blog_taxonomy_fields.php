<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            if (! Schema::hasColumn('blog_posts', 'category')) {
                $table->string('category', 40)->nullable()->index()->after('focus_keyword');
            }
            if (! Schema::hasColumn('blog_posts', 'tags')) {
                $table->json('tags')->nullable()->after('category');
            }
            if (! Schema::hasColumn('blog_posts', 'key_facts')) {
                $table->json('key_facts')->nullable()->after('geo_answer');
            }
        });
    }

    public function down(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            foreach (['key_facts', 'tags', 'category'] as $column) {
                if (Schema::hasColumn('blog_posts', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
