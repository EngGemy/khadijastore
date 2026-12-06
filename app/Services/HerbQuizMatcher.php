<?php

namespace App\Services;

use App\Models\Product;
use App\Models\QuizQuestion;
use App\Support\HerbEffects;
use Illuminate\Support\Collection;

class HerbQuizMatcher
{
    /**
     * @param  array<int, int>  $answers  question_id => option index
     * @return array{scores: array<string, float>, products: Collection<int, Product>, summary: string}
     */
    public function match(array $answers): array
    {
        $dims = array_fill_keys(array_keys(HerbEffects::dimensions()), 0.0);
        $boostSlugs = [];

        $questions = QuizQuestion::active()->whereIn('id', array_keys($answers))->get()->keyBy('id');

        foreach ($answers as $qid => $optIndex) {
            $q = $questions->get((int) $qid);
            if (! $q) {
                continue;
            }
            $opt = $q->options[(int) $optIndex] ?? null;
            if (! is_array($opt)) {
                continue;
            }
            foreach (($opt['scores'] ?? []) as $key => $val) {
                if (array_key_exists($key, $dims)) {
                    $dims[$key] += (float) $val;
                }
            }
            foreach (($opt['product_slugs'] ?? []) as $slug) {
                $boostSlugs[] = (string) $slug;
            }
        }

        $products = Product::active()
            ->with(['images', 'activeVariants', 'category'])
            ->get()
            ->map(function (Product $p) use ($dims, $boostSlugs) {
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
                    $score += 25;
                }
                $p->quiz_score = $score;

                return $p;
            })
            ->filter(fn (Product $p) => ($p->quiz_score ?? 0) > 0)
            ->sortByDesc('quiz_score')
            ->take(3)
            ->values();

        if ($products->isEmpty()) {
            $products = Product::active()->with(['images', 'activeVariants', 'category'])
                ->where('is_featured', true)->take(3)->get();
        }

        $topDim = collect($dims)->sortDesc()->keys()->first();
        $label = HerbEffects::dimensions()[$topDim]['label'] ?? 'التوازن';

        return [
            'scores' => $dims,
            'products' => $products,
            'summary' => 'مناسب أكتر لـ «'.$label.'» — اختيارات مرتبة حسب إجاباتك (مش تشخيص طبي).',
        ];
    }
}
