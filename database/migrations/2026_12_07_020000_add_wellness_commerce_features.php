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

            $add('effect_energy', fn ($t) => $t->unsignedTinyInteger('effect_energy')->nullable());
            $add('effect_vitality', fn ($t) => $t->unsignedTinyInteger('effect_vitality')->nullable());
            $add('effect_focus', fn ($t) => $t->unsignedTinyInteger('effect_focus')->nullable());
            $add('effect_immunity', fn ($t) => $t->unsignedTinyInteger('effect_immunity')->nullable());
            $add('effect_libido', fn ($t) => $t->unsignedTinyInteger('effect_libido')->nullable());
            $add('effect_calm', fn ($t) => $t->unsignedTinyInteger('effect_calm')->nullable());
            $add('origin_country', fn ($t) => $t->string('origin_country', 80)->nullable());
            $add('purity_note', fn ($t) => $t->string('purity_note', 160)->nullable());
            $add('form_type', fn ($t) => $t->string('form_type', 40)->nullable());
            $add('best_for', fn ($t) => $t->json('best_for')->nullable());
            $add('pairs_with', fn ($t) => $t->json('pairs_with')->nullable());
            $add('compare_blurb', fn ($t) => $t->text('compare_blurb')->nullable());
            $add('show_dose_calculator', fn ($t) => $t->boolean('show_dose_calculator')->default(true));
            $add('urgency_label', fn ($t) => $t->string('urgency_label', 80)->nullable());
            $add('usage_methods', fn ($t) => $t->json('usage_methods')->nullable());
            $add('dose_grams', fn ($t) => $t->decimal('dose_grams', 8, 2)->nullable());
            $add('take_days', fn ($t) => $t->unsignedInteger('take_days')->nullable());
            $add('rest_days', fn ($t) => $t->unsignedInteger('rest_days')->nullable());
            $add('dose_timing', fn ($t) => $t->string('dose_timing', 40)->nullable());
        });

        if (! Schema::hasTable('herb_guides')) {
            Schema::create('herb_guides', function (Blueprint $t) {
                $t->id();
                $t->string('title');
                $t->string('slug')->unique();
                $t->string('excerpt', 280)->nullable();
                $t->longText('body');
                $t->string('cover')->nullable();
                $t->string('topic', 40)->default('usage');
                $t->json('product_ids')->nullable();
                $t->boolean('is_active')->default(true);
                $t->boolean('is_featured')->default(false);
                $t->unsignedInteger('sort')->default(0);
                $t->string('cta_label', 80)->nullable();
                $t->string('cta_url')->nullable();
                $t->string('meta_title')->nullable();
                $t->string('meta_description', 180)->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('comparisons')) {
            Schema::create('comparisons', function (Blueprint $t) {
                $t->id();
                $t->string('title');
                $t->string('slug')->unique();
                $t->string('subtitle')->nullable();
                $t->text('intro')->nullable();
                $t->json('product_ids');
                $t->json('highlight_rows')->nullable();
                $t->text('verdict')->nullable();
                $t->foreignId('cta_variant_id')->nullable()->constrained('variants')->nullOnDelete();
                $t->boolean('is_active')->default(true);
                $t->boolean('is_featured')->default(false);
                $t->unsignedInteger('sort')->default(0);
                $t->string('meta_title')->nullable();
                $t->string('meta_description', 180)->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('quiz_questions')) {
            Schema::create('quiz_questions', function (Blueprint $t) {
                $t->id();
                $t->string('question');
                $t->json('options');
                $t->boolean('is_active')->default(true);
                $t->unsignedInteger('sort')->default(0);
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('product_questions')) {
            Schema::create('product_questions', function (Blueprint $t) {
                $t->id();
                $t->foreignId('product_id')->constrained()->cascadeOnDelete();
                $t->string('name', 80);
                $t->string('phone', 40)->nullable();
                $t->text('question');
                $t->text('answer')->nullable();
                $t->boolean('is_published')->default(false);
                $t->timestamp('answered_at')->nullable();
                $t->timestamps();
                $t->index(['product_id', 'is_published']);
            });
        }

        if (! Schema::hasTable('feature_events')) {
            Schema::create('feature_events', function (Blueprint $t) {
                $t->id();
                $t->string('event', 40);
                $t->json('meta')->nullable();
                $t->string('ip_hash', 64)->nullable();
                $t->timestamps();
                $t->index(['event', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_events');
        Schema::dropIfExists('product_questions');
        Schema::dropIfExists('quiz_questions');
        Schema::dropIfExists('comparisons');
        Schema::dropIfExists('herb_guides');

        Schema::table('products', function (Blueprint $t) {
            foreach ([
                'effect_energy', 'effect_vitality', 'effect_focus', 'effect_immunity',
                'effect_libido', 'effect_calm', 'origin_country', 'purity_note',
                'form_type', 'best_for', 'pairs_with', 'compare_blurb',
                'show_dose_calculator', 'urgency_label',
            ] as $col) {
                if (Schema::hasColumn('products', $col)) {
                    $t->dropColumn($col);
                }
            }
        });
    }
};
