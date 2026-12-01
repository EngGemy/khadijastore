<?php

namespace App\Providers;

use App\Models\Governorate;
use App\Services\Cart;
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
        View::composer('layouts.store', function ($view) {
            $view->with([
                'cartCount' => app(Cart::class)->count(),
                'announcements' => collect(preg_split('/\r?\n/', (string) setting('announcements')))->filter()->values(),
                'governorates' => Schema::hasTable('governorates') ? Governorate::active()->get(['id', 'name', 'shipping_fee', 'delivery_time']) : collect(),
            ]);
        });
    }
}
