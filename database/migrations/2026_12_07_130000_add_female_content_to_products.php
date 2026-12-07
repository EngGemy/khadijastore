<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->text('description_female')->nullable()->after('description');
            $table->json('benefits_female')->nullable()->after('benefits');
            $table->text('how_to_use_female')->nullable()->after('how_to_use');
            $table->json('usage_methods_female')->nullable()->after('usage_methods');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'description_female',
                'benefits_female',
                'how_to_use_female',
                'usage_methods_female',
            ]);
        });
    }
};
