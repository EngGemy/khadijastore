<?php

namespace App\Services;

use App\Models\HerbGuide;
use App\Models\Product;
use App\Models\QuizQuestion;
use App\Models\Variant;
use App\Support\HerbEffects;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class HerbQuizMatcher
{
    public function __construct(protected GeminiQuizAdvisor $advisor) {}

    /**
     * @param  array<int|string, int>  $answers  question_id => option index
     * @return array{
     *   scores: array<string, float>,
     *   products: Collection<int, Product>,
     *   summary: string,
     *   reason: string,
     *   caution: ?string,
     *   guide: ?HerbGuide,
     *   offer_hint: ?string,
     *   offer: ?Variant,
     *   source: string,
     *   profile: array<string, mixed>
     * }
     */
    public function match(array $answers): array
    {
        $questions = QuizQuestion::active()->get()->keyBy('id');
        $dims = array_fill_keys(array_keys(HerbEffects::dimensions()), 0.0);
        $boostSlugs = [];
        $profileAnswers = [];
        $profile = [
            'gender' => null,
            'goal' => null,
            'age' => null,
            'erection' => null,
            'medication' => null,
            'answers' => [],
        ];

        foreach ($answers as $qid => $optIndex) {
            $q = $questions->get((int) $qid);
            if (! $q) {
                continue;
            }
            $opt = $q->options[(int) $optIndex] ?? null;
            if (! is_array($opt)) {
                continue;
            }

            $value = (string) ($opt['value'] ?? $opt['label'] ?? '');
            $key = (string) ($q->key ?: ('q'.$q->id));

            if (array_key_exists($key, $profile) && $key !== 'answers') {
                $profile[$key] = $value !== '' ? $value : null;
            }

            $profileAnswers[] = [
                'question' => $q->question,
                'answer' => (string) ($opt['label'] ?? $value),
                'key' => $key,
                'value' => $value,
            ];

            foreach (($opt['scores'] ?? []) as $dim => $val) {
                if (array_key_exists($dim, $dims)) {
                    $dims[$dim] += (float) $val;
                }
            }
            foreach (($opt['product_slugs'] ?? []) as $slug) {
                $boostSlugs[] = (string) $slug;
            }
        }

        $profile['answers'] = $profileAnswers;

        // Gender-aware score shaping before ranking fallback
        if ($profile['gender'] === 'female') {
            $dims['libido'] *= 0.25;
            $dims['calm'] += 1;
            $dims['immunity'] += 1;
        } elseif ($profile['gender'] === 'male' && in_array($profile['goal'], ['erection', 'libido', 'stamina'], true)) {
            $dims['libido'] += 3;
            $dims['vitality'] += 2;
            $dims['energy'] += 1;
        }

        $scored = Product::active()
            ->with(['images', 'activeVariants', 'category'])
            ->get()
            ->map(function (Product $p) use ($dims, $boostSlugs, $profile) {
                $score = 0.0;
                foreach ($dims as $key => $weight) {
                    if ($weight <= 0) {
                        continue;
                    }
                    $effect = HerbEffects::score($p, $key);
                    if ($effect !== null) {
                        $score += $effect * $weight;
                    }
                }
                if (in_array($p->slug, $boostSlugs, true)) {
                    $score += 28;
                }

                // Soft gender filters
                if ($profile['gender'] === 'female' && str_contains(mb_strtolower($p->name), 'تونكات')) {
                    $score *= 0.55;
                }
                if ($profile['gender'] === 'female' && in_array($p->slug, ['hell-stone-red', 'hell-stone-brown'], true)) {
                    $score *= 0.4;
                }

                $p->quiz_score = $score;

                return $p;
            })
            ->filter(fn (Product $p) => ($p->quiz_score ?? 0) > 0)
            ->sortByDesc('quiz_score')
            ->values();

        if ($scored->isEmpty()) {
            $scored = Product::active()->with(['images', 'activeVariants', 'category'])
                ->where('is_featured', true)->take(3)->get();
        }

        $catalog = Product::active()->with(['images', 'activeVariants', 'category'])->get();
        $advice = $this->advisor->advise($profile, $catalog, $scored->take(3));

        $products = $catalog
            ->whereIn('slug', $advice['product_slugs'])
            ->sortBy(fn (Product $p) => array_search($p->slug, $advice['product_slugs'], true))
            ->values();

        if ($products->isEmpty()) {
            $products = $scored->take(3)->values();
        }

        $guide = null;
        if (! empty($advice['guide_slug'])) {
            $guide = HerbGuide::active()->where('slug', $advice['guide_slug'])->first();
        }

        $offer = null;
        if (in_array($profile['goal'], ['erection', 'libido', 'stamina'], true) || $profile['gender'] === 'male') {
            $offer = Variant::offers()->with('product.images')->orderByDesc('is_offer')->first();
        }

        return [
            'scores' => $dims,
            'products' => $products,
            'summary' => $advice['summary'],
            'reason' => $advice['reason'],
            'caution' => $advice['caution'],
            'guide' => $guide,
            'offer_hint' => $advice['offer_hint'],
            'offer' => $offer,
            'source' => $advice['source'],
            'profile' => $profile,
        ];
    }
}
