<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('image')->nullable();
            $t->unsignedInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('subtitle')->nullable();
            $t->string('badge')->nullable();               // «الأكثر مبيعًا» / «جديد»
            $t->text('description')->nullable();
            $t->json('benefits')->nullable();              // list of short lines (no medical claims)
            $t->text('how_to_use')->nullable();
            $t->string('video')->nullable();               // path on public disk
            $t->string('video_poster')->nullable();
            $t->boolean('is_featured')->default(false);    // «منتج الأسبوع» on the home page
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $t->string('meta_title')->nullable();
            $t->string('meta_description')->nullable();
            $t->timestamps();
        });

        Schema::create('product_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->string('alt')->nullable();
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        // A variant is anything a customer can buy: a size, a bundle, or an offer.
        Schema::create('variants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('name');                            // «200 جرام» / «عرض القوة»
            $t->string('note')->nullable();                // «200 جرام جنسنج + 50 جرام تونكات»
            $t->unsignedInteger('price')->nullable();      // EGP; null = «اسأل عن السعر»
            $t->unsignedInteger('old_price')->nullable();  // only a real previous price
            $t->boolean('is_offer')->default(false);       // shows on the offers page / home deals
            $t->string('offer_image')->nullable();
            $t->timestamp('offer_ends_at')->nullable();
            $t->boolean('free_shipping')->default(false);
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('governorates', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->unsignedInteger('shipping_fee')->default(0);
            $t->string('delivery_time')->nullable();       // «2-3 أيام»
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('status')->default('new');
            $t->string('source')->default('checkout');     // checkout | quick
            $t->string('customer_name');
            $t->string('phone');
            $t->foreignId('governorate_id')->nullable()->constrained()->nullOnDelete();
            $t->string('area')->nullable();
            $t->string('address')->nullable();
            $t->text('notes')->nullable();
            $t->unsignedInteger('subtotal')->default(0);
            $t->unsignedInteger('shipping_fee')->default(0);
            $t->unsignedInteger('total')->default(0);
            $t->text('admin_notes')->nullable();
            $t->string('utm_source')->nullable();
            $t->string('ip')->nullable();
            $t->timestamp('confirmed_at')->nullable();
            $t->timestamp('shipped_at')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'created_at']);
            $t->index('phone');
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->nullable()->constrained()->nullOnDelete();
            $t->string('product_name');
            $t->string('variant_name');
            $t->unsignedInteger('price');
            $t->unsignedInteger('qty');
            $t->unsignedInteger('line_total');
            $t->timestamps();
        });

        // Reviews are only shown after the admin approves them. Real customers only.
        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('city')->nullable();
            $t->unsignedTinyInteger('rating')->default(5);
            $t->text('body')->nullable();
            $t->string('screenshot')->nullable();          // a real WhatsApp / Messenger screenshot
            $t->string('video')->nullable();               // a real unboxing video
            $t->boolean('is_verified')->default(false);    // matched to a real order
            $t->boolean('is_approved')->default(false);
            $t->boolean('is_featured')->default(false);
            $t->string('phone')->nullable();
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['settings', 'reviews', 'order_items', 'orders', 'governorates', 'variants', 'product_images', 'products', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
