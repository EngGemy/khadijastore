<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeminiClient
{
    public function enabled(): bool
    {
        return filled(config('services.gemini.api_key'));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function generateJson(string $prompt, float $temperature = 0.5): ?array
    {
        $text = $this->call($prompt, $temperature, 'application/json');
        if ($text === null) {
            return null;
        }

        $decoded = json_decode($this->extractJson($text), true);

        return is_array($decoded) ? $decoded : null;
    }

    public function generateText(string $prompt, float $temperature = 0.5): ?string
    {
        $text = $this->call($prompt, $temperature);

        return $text !== null ? trim($text) : null;
    }

    protected function call(string $prompt, float $temperature, ?string $mime = null): ?string
    {
        if (! $this->enabled()) {
            return null;
        }

        $key = (string) config('services.gemini.api_key');
        $model = (string) config('services.gemini.model', 'gemini-flash-lite-latest');
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $config = ['temperature' => $temperature];
        if ($mime) {
            $config['responseMimeType'] = $mime;
        }

        try {
            $response = Http::timeout(45)
                ->acceptJson()
                ->asJson()
                ->post($endpoint.'?key='.urlencode($key), [
                    'contents' => [[
                        'role' => 'user',
                        'parts' => [['text' => $prompt]],
                    ]],
                    'generationConfig' => $config,
                ]);

            if (! $response->successful()) {
                Log::warning('GeminiClient HTTP error', [
                    'status' => $response->status(),
                    'body' => mb_substr($response->body(), 0, 500),
                ]);

                return null;
            }

            return (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '') ?: null;
        } catch (Throwable $e) {
            Log::warning('GeminiClient failed', ['message' => $e->getMessage()]);

            return null;
        }
    }

    protected function extractJson(string $text): string
    {
        $text = trim($text);
        if (str_starts_with($text, '{') || str_starts_with($text, '[')) {
            return $text;
        }
        if (preg_match('/[\{\[].*[\}\]]/s', $text, $m)) {
            return $m[0];
        }

        return $text;
    }
}