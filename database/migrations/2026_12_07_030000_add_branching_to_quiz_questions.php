<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_questions', function (Blueprint $t) {
            if (! Schema::hasColumn('quiz_questions', 'key')) {
                $t->string('key', 40)->nullable()->after('question');
            }
            if (! Schema::hasColumn('quiz_questions', 'show_if')) {
                $t->json('show_if')->nullable()->after('options');
            }
        });
    }

    public function down(): void
    {
        Schema::table('quiz_questions', function (Blueprint $t) {
            if (Schema::hasColumn('quiz_questions', 'show_if')) {
                $t->dropColumn('show_if');
            }
            if (Schema::hasColumn('quiz_questions', 'key')) {
                $t->dropColumn('key');
            }
        });
    }
};
