<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * IndexNow: tells Bing, Yandex, Naver, Seznam (and everything built on Bing: ChatGPT search, Copilot, DuckDuckGo)
 * that a URL changed, so new prices and products show up in hours instead of weeks.
 */
class IndexNow
{
    private const ENDPOINT = 'https://api.indexnow.org/indexnow';

    /** @var array<string, true> */
    private static array $pending = [];

    /** Stable per-install key derived from APP_KEY, served at /{key}.txt. */
    public static function key(): string
    {
        return substr(hash('sha256', config('app.key').'|indexnow'), 0, 32);
    }

    /** Only real public hosts can be verified by the search engines. */
    public static function enabled(): bool
    {
        $host = parse_url(url('/'), PHP_URL_HOST);

        return app()->isProduction() && $host && ! in_array($host, ['localhost', '127.0.0.1'], true) && ! str_ends_with($host, '.test');
    }

    /** Collects URLs during the request and submits them once, after the response is sent. */
    public static function queue(string ...$urls): void
    {
        if (! self::enabled()) {
            return;
        }
        if (! self::$pending) {
            app()->terminating(fn () => self::submit(array_keys(self::$pending)));
        }
        foreach ($urls as $u) {
            self::$pending[$u] = true;
        }
    }

    /** @param array<int, string> $urls */
    public static function submit(array $urls): bool
    {
        self::$pending = [];
        $urls = array_values(array_unique(array_filter($urls)));
        if (! $urls || ! self::enabled()) {
            return false;
        }

        try {
            $res = Http::timeout(8)->acceptJson()->post(self::ENDPOINT, [
                'host' => parse_url(url('/'), PHP_URL_HOST),
                'key' => self::key(),
                'keyLocation' => url('/'.self::key().'.txt'),
                'urlList' => array_slice($urls, 0, 10000),
            ]);

            return $res->successful();
        } catch (\Throwable $e) {
            Log::warning('IndexNow submit failed: '.$e->getMessage());

            return false;
        }
    }
}
