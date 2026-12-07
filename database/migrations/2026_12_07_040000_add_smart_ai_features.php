<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $cols = Schema::getColumnListing('products');
            $add = function (string $name, callable $fn) use ($t, $cols) {
                if (! in_array($name, $cols, true)) {
                    $fn($t);
                }
            };

            $add('ai_review_summary', fn ($t) => $t->text('ai_review_summary')->nullable());
            $add('ai_seo_score', fn ($t) => $t->unsignedTinyInteger('ai_seo_score')->nullable());
            $add('smart_demand_score', fn ($t) => $t->unsignedTinyInteger('smart_demand_score')->nullable());
        });

        if (! Schema::hasTable('smart_insights')) {
            Schema::create('smart_insights', function (Blueprint $t) {
                $t->id();
                $t->string('feature_key', 64)->index();
                $t->string('subject_type', 80)->nullable();
                $t->unsignedBigInteger('subject_id')->nullable();
                $t->json('payload');
                $t->string('source', 20)->default('heuristic');
                $t->timestamp('expires_at')->nullable()->index();
                $t->timestamps();
                $t->index(['subject_type', 'subject_id', 'feature_key']);
            });
        }

        if (! Schema::hasTable('smart_conversations')) {
            Schema::create('smart_conversations', function (Blueprint $t) {
                $t->id();
                $t->string('session_id', 64)->index();
                $t->string('feature_key', 64)->default('concierge_chat');
                $t->json('messages');
                $t->json('meta')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('smart_preferences')) {
            Schema::create('smart_preferences', function (Blueprint $t) {
                $t->id();
                $t->string('visitor_hash', 64)->index();
                $t->string('pref_key', 64);
                $t->json('value');
                $t->timestamps();
                $t->unique(['visitor_hash', 'pref_key']);
            });
        }

        if (! Schema::hasTable('smart_feature_stats')) {
            Schema::create('smart_feature_stats', function (Blueprint $t) {
                $t->id();
                $t->string('feature_key', 64);
                $t->date('stat_date');
                $t->unsignedInteger('impressions')->default(0);
                $t->unsignedInteger('completions')->default(0);
                $t->unsignedInteger('errors')->default(0);
                $t->timestamps();
                $t->unique(['feature_key', 'stat_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('smart_feature_stats');
        Schema::dropIfExists('smart_preferences');
        Schema::dropIfExists('smart_conversations');
        Schema::dropIfExists('smart_insights');

        Schema::table('products', function (Blueprint $t) {
            foreach (['ai_review_summary', 'ai_seo_score', 'smart_demand_score'] as $col) {
                if (Schema::hasColumn('products', $col)) {
                    $t->dropColumn($col);
                }
            }
        });
    }
};