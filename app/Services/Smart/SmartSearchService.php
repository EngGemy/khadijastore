<?php

namespace App\Services\Smart;

use App\Models\FeatureEvent;
use App\Models\Product;
use App\Models\SmartFeatureStat;
use App\Support\GeminiClient;
use App\Support\HerbEffects;
use Illuminate\Support\Collection;

class SmartSearchService
{
    public const FEATURE = 'smart_search';

    public function __construct(protected GeminiClient $gemini) {}

    /**
     * @return array{results:list<array{slug:string,name:string,hint:string}>,source:string,intent:?string}
     */
    public function search(string $query, bool $voiceUi = false): array
    {
        $key = $voiceUi ? 'voice_search_ui' : self::FEATURE;
        SmartFeatureStat::bump($key, 'impressions');
        FeatureEvent::track('smart_search', ['q' => mb_substr($query, 0, 80), 'voice' => $voiceUi]);

        $query = trim($query);
        if ($query === '') {
            return ['results' => [], 'source' => 'heuristic', 'intent' => null];
        }

        $catalog = Product::active()->with(['images', 'activeVariants', 'category'])->get();
        $ai = $this->gemini->generateJson(<<<PROMPT
بحث في متجر أعشاب مصري. استفسار العميل: "{$query}"
المنتجات:
{$this->catalogText($catalog)}
أرجع JSON: {"intent":"هدف بكلمة","slugs":["حتى 8 slugs"]}
PROMPT);

        if ($ai && is_array($ai['slugs'] ?? null)) {
            $results = $this->mapSlugs($catalog, $ai['slugs']);
            if ($results !== []) {
                SmartFeatureStat::bump($key, 'completions');

                return ['results' => $results, 'source' => 'gemini', 'intent' => $ai['intent'] ?? null];
            }
        }

        $results = $this->heuristicSearch($catalog, $query);
        SmartFeatureStat::bump($key, 'completions');

        return ['results' => $results, 'source' => 'heuristic', 'intent' => $this->detectIntent($query)];
    }

    /**
     * @param  Collection<int, Product>  $catalog
     */
    protected function catalogText(Collection $catalog): string
    {
        return $catalog->map(fn (Product $p) => "{$p->slug}|{$p->name}|".collect($p->best_for ?: [])->implode(','))->implode("\n");
    }

    /**
     * @param  Collection<int, Product>  $catalog
     * @param  list<string>  $slugs
     * @return list<array{slug:string,name:string,hint:string}>
     */
    protected function mapSlugs(Collection $catalog, array $slugs): array
    {
        $allowed = $catalog->keyBy('slug');

        return collect($slugs)->map(fn ($s) => $allowed->get((string) $s))
            ->filter()
            ->take(8)
            ->map(fn (Product $p) => [
                'slug' => $p->slug,
                'name' => $p->name,
                'hint' => $p->subtitle ?: ($p->compare_blurb ? mb_substr($p->compare_blurb, 0, 60) : ''),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Product>  $catalog
     * @return list<array{slug:string,name:string,hint:string}>
     */
    protected function heuristicSearch(Collection $catalog, string $query): array
    {
        $terms = preg_split('/\s+/u', mb_strtolower($query)) ?: [];
        $intent = $this->detectIntent($query);
        $dim = match ($intent) {
            'energy' => 'effect_energy',
            'calm' => 'effect_calm',
            'libido' => 'effect_libido',
            'focus' => 'effect_focus',
            'immunity' => 'effect_immunity',
            default => null,
        };

        $scored = $catalog->map(function (Product $p) use ($terms, $dim) {
            $hay = mb_strtolower($p->name.' '.$p->subtitle.' '.collect($p->best_for ?: [])->implode(' '));
            $score = 0;
            foreach ($terms as $t) {
                if ($t !== '' && str_contains($hay, $t)) {
                    $score += 3;
                }
            }
            if ($dim && ($p->{$dim} ?? 0) >= 6) {
                $score += 5;
            }

            return ['p' => $p, 'score' => $score];
        })->filter(fn ($row) => $row['score'] > 0)
            ->sortByDesc('score')
            ->take(8);

        if ($scored->isEmpty()) {
            $scored = $catalog->take(6)->map(fn ($p) => ['p' => $p, 'score' => 1]);
        }

        return $scored->map(fn ($row) => [
            'slug' => $row['p']->slug,
            'name' => $row['p']->name,
            'hint' => $row['p']->subtitle ?: collect(HerbEffects::scores($row['p']))->filter()->sortDesc()->keys()->first() ?: '',
        ])->values()->all();
    }

    protected function detectIntent(string $query): ?string
    {
        $t = mb_strtolower($query);
        return match (true) {
            str_contains($t, 'طاق') || str_contains($t, 'نشاط') => 'energy',
            str_contains($t, 'هدو') || str_contains($t, 'نوم') => 'calm',
            str_contains($t, 'قدر') || str_contains($t, 'جنس') || str_contains($t, 'انتصاب') => 'libido',
            str_contains($t, 'تركيز') => 'focus',
            str_contains($t, 'مناع') => 'immunity',
            default => null,
        };
    }
}