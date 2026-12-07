<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stock_movements')) {
            Schema::create('stock_movements', function (Blueprint $t) {
                $t->id();
                $t->foreignId('variant_id')->constrained()->cascadeOnDelete();
                $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
                $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $t->string('type'); // adjust | deduct | restore | restock
                $t->integer('qty_before')->nullable();
                $t->integer('qty_delta');
                $t->integer('qty_after')->nullable();
                $t->string('note')->nullable();
                $t->timestamps();
                $t->index(['variant_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('whatsapp_templates')) {
            Schema::create('whatsapp_templates', function (Blueprint $t) {
                $t->id();
                $t->string('name');
                $t->string('slug')->unique();
                $t->string('trigger')->nullable(); // new|confirmed|shipped|delivered|cancelled|returned|custom
                $t->text('body');
                $t->boolean('is_active')->default(true);
                $t->unsignedInteger('sort')->default(0);
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('blocked_phones')) {
            Schema::create('blocked_phones', function (Blueprint $t) {
                $t->id();
                $t->string('phone', 40)->unique();
                $t->string('reason')->nullable();
                $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('order_status_logs')) {
            Schema::create('order_status_logs', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->constrained()->cascadeOnDelete();
                $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $t->string('from_status')->nullable();
                $t->string('to_status');
                $t->string('note')->nullable();
                $t->timestamps();
                $t->index(['order_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('banners')) {
            Schema::create('banners', function (Blueprint $t) {
                $t->id();
                $t->string('title');
                $t->string('subtitle')->nullable();
                $t->string('cta_label')->nullable();
                $t->string('cta_url')->nullable();
                $t->string('image')->nullable();
                $t->string('bg_color')->nullable();
                $t->string('placement')->default('home'); // home | strip
                $t->boolean('is_active')->default(true);
                $t->timestamp('starts_at')->nullable();
                $t->timestamp('ends_at')->nullable();
                $t->unsignedInteger('sort')->default(0);
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('faqs')) {
            Schema::create('faqs', function (Blueprint $t) {
                $t->id();
                $t->string('question');
                $t->text('answer');
                $t->boolean('is_active')->default(true);
                $t->boolean('show_on_home')->default(true);
                $t->unsignedInteger('sort')->default(0);
                $t->timestamps();
            });
        }

        Schema::table('orders', function (Blueprint $t) {
            if (! Schema::hasColumn('orders', 'cancel_reason')) {
                $t->string('cancel_reason')->nullable()->after('admin_notes');
            }
        });

        Schema::table('customers', function (Blueprint $t) {
            if (! Schema::hasColumn('customers', 'tier')) {
                $t->string('tier')->default('regular')->after('notes'); // regular | repeat | vip
            }
        });

        Schema::table('products', function (Blueprint $t) {
            if (! Schema::hasColumn('products', 'internal_notes')) {
                $t->text('internal_notes')->nullable()->after('meta_description');
            }
        });

        Schema::table('variants', function (Blueprint $t) {
            if (! Schema::hasColumn('variants', 'stock')) {
                $t->unsignedInteger('stock')->nullable()->after('cost');
            }
            if (! Schema::hasColumn('variants', 'low_stock_threshold')) {
                $t->unsignedInteger('low_stock_threshold')->nullable();
            }
        });

        Schema::table('orders', function (Blueprint $t) {
            if (! Schema::hasColumn('orders', 'stock_deducted')) {
                $t->boolean('stock_deducted')->default(false);
            }
        });

        $this->seedWhatsappTemplates();
        $this->migrateFaqsFromSettings();
    }

    public function down(): void
    {
        Schema::table('variants', function (Blueprint $t) {
            if (Schema::hasColumn('variants', 'low_stock_threshold')) {
                $t->dropColumn('low_stock_threshold');
            }
        });
        Schema::table('products', function (Blueprint $t) {
            if (Schema::hasColumn('products', 'internal_notes')) {
                $t->dropColumn('internal_notes');
            }
        });
        Schema::table('customers', function (Blueprint $t) {
            if (Schema::hasColumn('customers', 'tier')) {
                $t->dropColumn('tier');
            }
        });
        Schema::table('orders', function (Blueprint $t) {
            if (Schema::hasColumn('orders', 'cancel_reason')) {
                $t->dropColumn('cancel_reason');
            }
        });

        foreach (['faqs', 'banners', 'order_status_logs', 'blocked_phones', 'whatsapp_templates', 'stock_movements'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function seedWhatsappTemplates(): void
    {
        $now = now();
        $rows = [
            ['name' => 'تأكيد الطلب', 'slug' => 'confirm', 'trigger' => 'confirmed', 'body' => "أهلًا {name}، معاك سند.\nتم تأكيد طلبك رقم {code} ✅\n{items}\nالإجمالي {total} جنيه\n(الدفع عند الاستلام)", 'sort' => 1],
            ['name' => 'تم الشحن', 'slug' => 'shipped', 'trigger' => 'shipped', 'body' => "أهلًا {name}، معاك سند.\nطلبك رقم {code} اتشحن وهو في الطريق ليك 🚚\n{tracking}\n{items}\nالإجمالي {total} جنيه", 'sort' => 2],
            ['name' => 'تم الاستلام', 'slug' => 'delivered', 'trigger' => 'delivered', 'body' => "أهلًا {name}،\nتم استلام طلبك رقم {code} ✅ شكرًا إنك اخترت سند.\nلو حابب تعيد الطلب قريب كلمنا.", 'sort' => 3],
            ['name' => 'استفسار تأكيد', 'slug' => 'confirm-ask', 'trigger' => 'new', 'body' => "أهلًا {name}، معاك سند بخصوص طلبك رقم {code}.\nينفع نأكد العنوان والتوصيل؟\n{address}", 'sort' => 4],
            ['name' => 'تذكير إعادة طلب', 'slug' => 'reorder', 'trigger' => 'custom', 'body' => "أهلًا {name}، معاك سند.\nقرب معاد تجديد منتجك. لو حابب نجهّزلك طلب جديد قولنا.", 'sort' => 5],
        ];

        foreach ($rows as $row) {
            DB::table('whatsapp_templates')->updateOrInsert(
                ['slug' => $row['slug']],
                array_merge($row, ['is_active' => true, 'created_at' => $now, 'updated_at' => $now]),
            );
        }
    }

    private function migrateFaqsFromSettings(): void
    {
        $raw = DB::table('settings')->where('key', 'faq')->value('value');
        if (! $raw) {
            $raw = "الدفع إزاي؟|كاش لما الطلب يوصلك، مفيش أي دفع مقدم.\nبتوصلوا فين؟|لكل محافظات مصر لحد باب البيت.\nينفع أطلب أكتر من منتج؟|أيوه، ضيف كل اللي عايزه في السلة واطلب مرة واحدة.\nالتوصيل بياخد قد إيه؟|حسب المحافظة، وبنكلمك نأكد قبل ما الطلب يطلع.";
        }

        $now = now();
        $sort = 0;
        foreach (preg_split('/\r?\n/', (string) $raw) as $line) {
            $line = trim($line);
            if ($line === '' || ! str_contains($line, '|')) {
                continue;
            }
            [$q, $a] = array_pad(explode('|', $line, 2), 2, '');
            $q = trim($q);
            $a = trim($a);
            if ($q === '' || $a === '') {
                continue;
            }
            DB::table('faqs')->insert([
                'question' => $q,
                'answer' => $a,
                'is_active' => true,
                'show_on_home' => $sort < 4,
                'sort' => $sort++,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
