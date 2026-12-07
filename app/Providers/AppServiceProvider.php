<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Governorate;
use App\Models\Product;
use App\Models\Variant;
use App\Services\Cart;
use App\Support\IndexNow;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('helpers.php');
        $this->app->singleton(Cart::class);
    }

    public function boot(): void
    {
        $this->configureRateLimiting();

        // Flush storefront caches when catalogue data changes (social proof, etc.).
        $flushCatalogue = function () {
            Cache::forget('social_proof_products');
        };

        // Instant re-crawl (IndexNow) whenever something customers and answer engines see changes.
        $product = function (Product $p) use ($flushCatalogue) {
            $flushCatalogue();
            IndexNow::queue(route('product', $p), route('shop'), url('/'), url('/llms.txt'),
                ...($p->category ? [route('shop', ['category' => $p->category->slug])] : []));
        };
        Product::saved($product);
        Product::deleted($product);
        Variant::saved(function (Variant $v) use ($product, $flushCatalogue) {
            $flushCatalogue();
            if ($v->product) {
                $product($v->product);
                IndexNow::queue(route('offers'));
            }
        });
        Variant::deleted($flushCatalogue);
        Category::saved(function (Category $c) use ($flushCatalogue) {
            $flushCatalogue();
            IndexNow::queue(route('shop', ['category' => $c->slug]), route('about'));
        });
        Category::deleted($flushCatalogue);

        View::composer('layouts.store', function ($view) {
            $view->with([
                'cartCount' => app(Cart::class)->count(),
                'navCategories' => Schema::hasTable('categories') ? Category::active()->get(['id', 'name', 'slug']) : collect(),
                'announcements' => collect(preg_split('/\r?\n/', (string) setting('announcements')))->filter()->values(),
                'governorates' => Schema::hasTable('governorates') ? Governorate::active()->get(['id', 'name', 'shipping_fee', 'delivery_time']) : collect(),
                // Error pages (404/500) also use this layout — always provide audience.
                'audience' => $view->getData()['audience'] ?? \App\Support\Audience::current(),
            ]);
        });
    }

    /**
     * Keep checkout/quick-order off the same bucket as reviews/leads so
     * a few failed form tries (or shared LAN IP) don't block real orders.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('orders', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip());
        });

        RateLimiter::for('leads', function (Request $request) {
            return Limit::perMinute(12)->by($request->ip());
        });
    }
}
