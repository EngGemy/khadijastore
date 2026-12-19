<?php

use App\Http\Controllers\SeoController;
use App\Support\IndexNow;
use App\Support\Splash;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('blog:generate --count=2')
    ->dailyAt('09:00')
    ->timezone('Africa/Cairo')
    ->withoutOverlapping();

Schedule::command('currency:refresh')
    ->hourly()
    ->withoutOverlapping();

Artisan::command('seo:indexnow', function () {
    if (! IndexNow::enabled()) {
        $this->warn('IndexNow is off: needs APP_ENV=production and APP_URL set to the real domain. Key file: '.url('/'.IndexNow::key().'.txt'));

        return 1;
    }
    preg_match_all('#<loc>([^<]+)</loc>#', app(SeoController::class)->sitemap()->getContent(), $m);
    $urls = array_map('html_entity_decode', $m[1]);
    $ok = IndexNow::submit($urls);
    $this->{$ok ? 'info' : 'error'}(($ok ? 'Submitted ' : 'Failed to submit ').count($urls).' URLs to IndexNow (Bing, Yandex, ChatGPT search, Copilot).');

    return $ok ? 0 : 1;
})->purpose('Tell IndexNow search engines about every public URL (run once after deploy)');

Artisan::command('pwa:splash', function () {
    $n = Splash::generate(public_path('icons/icon-512.png'));
    $this->info("Generated {$n} iOS launch screens in public/splash");
})->purpose('Draw the iOS launch screens of the installed app from the logo');
