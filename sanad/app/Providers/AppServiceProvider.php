<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Governorate;
use App\Models\Product;
use App\Models\Variant;
use App\Services\Cart;
use App\Support\IndexNow;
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
        // Instant re-crawl (IndexNow) whenever something customers and answer engines see changes.
        $product = fn (Product $p) => IndexNow::queue(route('product', $p), route('shop'), url('/'), url('/llms.txt'),
            ...($p->category ? [route('shop', ['category' => $p->category->slug])] : []));
        Product::saved($product);
        Product::deleted($product);
        Variant::saved(function (Variant $v) use ($product) {
            if ($v->product) {
                $product($v->product);
                IndexNow::queue(route('offers'));
            }
        });
        Category::saved(fn (Category $c) => IndexNow::queue(route('shop', ['category' => $c->slug]), route('about')));

        View::composer('layouts.store', function ($view) {
            $view->with([
                'cartCount' => app(Cart::class)->count(),
                'navCategories' => Schema::hasTable('categories') ? Category::active()->get(['id', 'name', 'slug']) : collect(),
                'announcements' => collect(preg_split('/\r?\n/', (string) setting('announcements')))->filter()->values(),
                'governorates' => Schema::hasTable('governorates') ? Governorate::active()->get(['id', 'name', 'shipping_fee', 'delivery_time']) : collect(),
            ]);
        });
    }
}
