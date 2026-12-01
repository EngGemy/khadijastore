<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\StoreController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StoreController::class, 'home'])->name('home');
Route::get('/shop', [StoreController::class, 'shop'])->name('shop');
Route::get('/offers', [StoreController::class, 'offers'])->name('offers');
Route::get('/p/{product}', [StoreController::class, 'product'])->name('product');
Route::get('/contact', [StoreController::class, 'contact'])->name('contact');

Route::get('/cart', [CartController::class, 'show'])->name('cart');
Route::middleware('throttle:60,1')->group(function () {
    Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
    Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
    Route::get('/cart/summary', [CartController::class, 'summary'])->name('cart.summary');
    Route::get('/shipping', [CartController::class, 'shipping'])->name('shipping');
});

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
Route::middleware('throttle:8,1')->group(function () {
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::post('/quick-order', [CheckoutController::class, 'quick'])->name('quick');
    Route::post('/p/{product}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
});
Route::get('/order/{code}', [CheckoutController::class, 'done'])->name('order.done');
