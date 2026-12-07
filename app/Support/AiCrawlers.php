<?php

namespace App\Support;

/**
 * AI / search crawlers we welcome (GEO). Shared by robots.txt and hit logging.
 */
class AiCrawlers
{
    /** @var list<string> */
    public const BOTS = [
        'GPTBot', 'OAI-SearchBot', 'ChatGPT-User',
        'ClaudeBot', 'Claude-User', 'Claude-SearchBot', 'anthropic-ai',
        'PerplexityBot', 'Perplexity-User',
        'Google-Extended', 'Applebot', 'Applebot-Extended',
        'Bingbot', 'DuckAssistBot', 'Amazonbot', 'meta-externalagent', 'cohere-ai', 'MistralAI-User', 'YouBot', 'CCBot',
    ];

    /** Paths we never log (admin, cart, assets). */
    public static function shouldSkipPath(string $path): bool
    {
        $path = '/'.ltrim($path, '/');

        if ($path === '/' || $path === '') {
            return false;
        }

        foreach (['/admin', '/livewire', '/cart', '/checkout', '/order/', '/quick-order', '/shipping', '/offline', '/build/', '/icons/', '/splash/', '/seed/', '/storage/', '/_boost'] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        if (preg_match('/\.(css|js|map|png|jpe?g|gif|webp|svg|ico|woff2?|ttf|eot|mp4|webm|txt|xml|webmanifest)$/i', $path)) {
            // Still log SEO/GEO endpoints
            if (in_array(basename($path), ['robots.txt', 'sitemap.xml', 'llms.txt', 'llms-full.txt', 'ai.txt', 'humans.txt', 'feed.xml'], true)
                || str_ends_with($path, '.md')
                || str_starts_with($path, '/feeds/')) {
                return false;
            }

            return true;
        }

        return false;
    }

    public static function detect(?string $userAgent): ?string
    {
        if (! $userAgent) {
            return null;
        }

        foreach (self::BOTS as $bot) {
            if (stripos($userAgent, $bot) !== false) {
                return $bot;
            }
        }

        return null;
    }

    /** Friendly Arabic labels for the admin UI. */
    public static function label(string $bot): string
    {
        return match (true) {
            str_contains($bot, 'GPT') || str_contains($bot, 'OAI') || str_contains($bot, 'ChatGPT') => 'ChatGPT / OpenAI',
            str_contains($bot, 'Claude') || str_contains($bot, 'anthropic') => 'Claude',
            str_contains($bot, 'Perplexity') => 'Perplexity',
            str_contains($bot, 'Google') => 'Google AI',
            str_contains($bot, 'Apple') => 'Apple',
            str_contains($bot, 'Bing') => 'Bing',
            str_contains($bot, 'Duck') => 'DuckDuckGo',
            str_contains($bot, 'Amazon') => 'Amazon',
            str_contains($bot, 'meta') => 'Meta AI',
            str_contains($bot, 'cohere') => 'Cohere',
            str_contains($bot, 'Mistral') => 'Mistral',
            str_contains($bot, 'YouBot') => 'You.com',
            str_contains($bot, 'CCBot') => 'Common Crawl',
            default => $bot,
        };
    }
}
