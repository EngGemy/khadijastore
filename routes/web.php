<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ExperienceController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SalesRequestController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SmartController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\WellnessController;
use Illuminate\Support\Facades\Route;

// SEO / AI-search / PWA plumbing
Route::controller(SeoController::class)->group(function () {
    Route::get('/robots.txt', 'robots')->name('robots');
    Route::get('/sitemap.xml', 'sitemap')->name('sitemap');
    Route::get('/llms.txt', 'llms')->name('llms');
    Route::get('/llms-full.txt', 'llmsFull')->name('llms.full');
    Route::get('/ai.txt', 'aiTxt')->name('ai.txt');
    Route::get('/humans.txt', 'humansTxt')->name('humans.txt');
    Route::get('/feed.xml', 'blogFeed')->name('feed.blog');
    Route::get('/feeds/products.json', 'productsFeed')->name('feeds.products');
    Route::get('/feeds/facts.json', 'factsFeed')->name('feeds.facts');
    Route::get('/p/{slug}.md', 'productMarkdown')->where('slug', '[^/]+')->name('product.md');
    Route::get('/manifest.webmanifest', 'manifest')->name('manifest');
    Route::get('/offline', 'offline')->name('offline');
    Route::get('/{key}.txt', 'indexNowKey')->where('key', '[a-f0-9]{32}')->name('indexnow.key');
});

Route::controller(ExperienceController::class)->group(function () {
    Route::get('/experience', 'showcase')->name('experience');
    Route::get('/knowledge', 'knowledge')->name('knowledge');
    Route::get('/cite', 'cite')->name('cite');
    Route::get('/topics', 'topicsIndex')->name('topics');
    Route::get('/topics/{topic}', 'topicsShow')->where('topic', '[a-z0-9\-]+')->name('topics.show');
    Route::get('/experience/seasonal-tip', 'seasonalTip')->name('experience.seasonal');
    Route::get('/experience/glossary', 'glossary')->name('experience.glossary');
});

Route::get('/currency/{code}', function (string $code) {
    $code = strtoupper($code);
    abort_unless(in_array($code, ['EGP', 'LYD'], true), 404);

    return redirect()->back(fallback: route('home'))
        ->withCookie(cookie(\App\Support\Currency::COOKIE, $code, 60 * 24 * 180));
})->where('code', 'EGP|LYD|egp|lyd')->name('currency.switch');

Route::get('/', [StoreController::class, 'home'])->name('home');
Route::get('/shop', [StoreController::class, 'shop'])->name('shop');
Route::get('/catalog', [StoreController::class, 'catalog'])->name('catalog');
Route::get('/offers', [StoreController::class, 'offers'])->name('offers');
Route::get('/p/{product}', [StoreController::class, 'product'])->name('product');
Route::get('/contact', [StoreController::class, 'contact'])->name('contact');
Route::get('/about', [StoreController::class, 'about'])->name('about');

Route::get('/compare', [WellnessController::class, 'compareIndex'])->name('compare');
Route::get('/compare/{comparison}', [WellnessController::class, 'compareShow'])->name('compare.show');
Route::get('/guides', [WellnessController::class, 'guides'])->name('guides');
Route::get('/guides/{guide}', [WellnessController::class, 'guide'])->name('guides.show');
Route::get('/blog', [BlogController::class, 'index'])->name('blog');
Route::get('/blog/category/{category}', [BlogController::class, 'category'])->name('blog.category');
Route::get('/blog/tag/{tag}', [BlogController::class, 'tag'])->name('blog.tag');
Route::get('/blog/{post}', [BlogController::class, 'show'])->name('blog.show');
Route::get('/quiz', [WellnessController::class, 'quiz'])->name('quiz');
Route::get('/wishlist', [WellnessController::class, 'wishlist'])->name('wishlist');
Route::middleware('throttle:30,1')->group(function () {
    Route::post('/quiz', [WellnessController::class, 'quizResult'])->name('quiz.result');
    Route::post('/p/{product}/ask', [WellnessController::class, 'askQuestion'])->name('product.ask');
    Route::post('/recent', [WellnessController::class, 'trackRecent'])->name('recent.track');
});

Route::get('/cart', [CartController::class, 'show'])->name('cart');
Route::middleware('throttle:60,1')->group(function () {
    Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
    Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
    Route::get('/cart/summary', [CartController::class, 'summary'])->name('cart.summary');
    Route::get('/shipping', [CartController::class, 'shipping'])->name('shipping');
});

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
Route::middleware('throttle:orders')->group(function () {
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::post('/quick-order', [CheckoutController::class, 'quick'])->name('quick');
});
Route::middleware('throttle:leads')->group(function () {
    Route::post('/p/{product}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::post('/sales-requests', [SalesRequestController::class, 'store'])->name('sales-requests.store');
});
Route::get('/order/{code}', [CheckoutController::class, 'done'])->name('order.done');

Route::prefix('smart')->middleware('throttle:45,1')->group(function () {
    Route::get('/', [SmartController::class, 'hubPage'])->name('smart.hub');
    Route::get('/goals', [SmartController::class, 'goalsPage'])->name('smart.goals');
    Route::get('/stack', [SmartController::class, 'stackPage'])->name('smart.stack');
    Route::get('/symptom', [SmartController::class, 'symptomPage'])->name('smart.symptom');

    Route::get('/features', [SmartController::class, 'features'])->name('smart.features');
    Route::get('/features/{key}', [SmartController::class, 'feature'])->name('smart.feature');

    Route::post('/concierge', [SmartController::class, 'concierge'])->name('smart.concierge');
    Route::post('/search', [SmartController::class, 'search'])->name('smart.search');
    Route::get('/rail', [SmartController::class, 'rail'])->name('smart.rail');
    Route::get('/personalize', [SmartController::class, 'rail'])->name('smart.personalize');
    Route::match(['get', 'post'], '/recent', [SmartController::class, 'recent'])->name('smart.recent');
    Route::post('/wishlist-insights', [SmartController::class, 'wishlistInsights'])->name('smart.wishlist');
    Route::match(['get', 'post'], '/preferences', [SmartController::class, 'preferences'])->name('smart.preferences');
    Route::post('/empty-state', [SmartController::class, 'emptyState'])->name('smart.empty');

    Route::post('/caution-check', [SmartController::class, 'cautionCheck'])->name('smart.caution');
    Route::post('/stack-builder', [SmartController::class, 'stackBuilder'])->name('smart.stack-builder');
    Route::get('/goal-paths', [SmartController::class, 'goalPaths'])->name('smart.goal-paths');
    Route::get('/goal-bundles', [SmartController::class, 'goalBundles'])->name('smart.goal-bundles');
    Route::post('/symptom-match', [SmartController::class, 'symptomMatch'])->name('smart.symptom-match');
    Route::post('/compare-verdict', [SmartController::class, 'compareVerdict'])->name('smart.compare-verdict');
    Route::post('/shipping-eta', [SmartController::class, 'shippingEta'])->name('smart.shipping');
    Route::post('/routine-plan', [SmartController::class, 'routinePlan'])->name('smart.routine');
    Route::get('/cart-offers', [SmartController::class, 'cartOffers'])->name('smart.cart-offers');
    Route::post('/wa-compose', [SmartController::class, 'waCompose'])->name('smart.wa');

    Route::post('/p/{product}/qa', [SmartController::class, 'instantQa'])->name('smart.qa');
    Route::get('/p/{product}/cost-per-day', [SmartController::class, 'costPerDay'])->name('smart.cost');
    Route::post('/p/{product}/dose', [SmartController::class, 'doseAdvisor'])->name('smart.dose');
    Route::get('/p/{product}/brew-timer', [SmartController::class, 'brewTimer'])->name('smart.brew');
    Route::post('/p/{product}/pack', [SmartController::class, 'packOptimizer'])->name('smart.pack');
    Route::get('/p/{product}/review-summary', [SmartController::class, 'reviewSummary'])->name('smart.reviews');
    Route::get('/p/{product}/demand', [SmartController::class, 'demandSignal'])->name('smart.demand');
    Route::get('/p/{product}/reorder-plan', [SmartController::class, 'reorderPlan'])->name('smart.reorder');
    Route::get('/p/{product}/authenticity', [SmartController::class, 'authenticity'])->name('smart.auth');
    Route::get('/p/{product}/savings', [SmartController::class, 'savingsHint'])->name('smart.savings');
    Route::get('/p/{product}/faqs', [SmartController::class, 'faqRank'])->name('smart.faqs');
    Route::get('/p/{product}/usage-progress', [SmartController::class, 'usageProgress'])->name('smart.progress');
});
