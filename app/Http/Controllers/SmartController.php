<?php

namespace App\Http\Controllers;

use App\Models\FeatureEvent;
use App\Models\Product;
use App\Models\SmartFeatureStat;
use App\Services\Smart\ConciergeService;
use App\Services\Smart\InstantQaService;
use App\Services\Smart\PersonalizationService;
use App\Services\Smart\SmartCommerceBrain;
use App\Services\Smart\SmartSearchService;
use App\Support\GeminiClient;
use App\Support\SmartFeatureCatalog;
use Illuminate\Http\Request;

class SmartController extends Controller
{
    public function features()
    {
        return response()->json([
            'count' => SmartFeatureCatalog::count(),
            'features' => SmartFeatureCatalog::storefront(),
            'ai_enabled' => app(GeminiClient::class)->enabled(),
        ]);
    }

    public function feature(string $key)
    {
        $feature = SmartFeatureCatalog::byKey($key);
        abort_unless($feature && $feature['side'] === 'store', 404);

        return response()->json(['feature' => $feature]);
    }

    public function concierge(Request $request, ConciergeService $concierge)
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'session_id' => ['nullable', 'string', 'max:64'],
            'history' => ['nullable', 'array'],
            'history.*.role' => ['required_with:history', 'string'],
            'history.*.content' => ['required_with:history', 'string'],
        ]);

        return response()->json($concierge->chat(
            $data['message'],
            $data['session_id'] ?? null,
            $data['history'] ?? []
        ));
    }

    public function instantQa(Request $request, Product $product, InstantQaService $qa)
    {
        $data = $request->validate(['question' => ['required', 'string', 'max:500']]);

        return response()->json($qa->ask($product, $data['question']));
    }

    public function costPerDay(Product $product, SmartCommerceBrain $brain)
    {
        return response()->json($brain->costPerDay($product));
    }

    public function doseAdvisor(Request $request, Product $product, SmartCommerceBrain $brain)
    {
        $data = $request->validate([
            'weight_kg' => ['nullable', 'numeric', 'min:30', 'max:200'],
            'goal' => ['nullable', 'string', 'max:40'],
        ]);

        return response()->json($brain->doseAdvisor($product, $data['weight_kg'] ?? null, $data['goal'] ?? null));
    }

    public function brewTimer(Product $product, SmartCommerceBrain $brain)
    {
        return response()->json($brain->brewTimer($product));
    }

    public function packOptimizer(Request $request, Product $product, SmartCommerceBrain $brain)
    {
        $data = $request->validate([
            'target_days' => ['nullable', 'integer', 'min:7', 'max:120'],
            'budget' => ['nullable', 'integer', 'min:0'],
        ]);

        return response()->json($brain->packOptimizer($product, $data['target_days'] ?? 30, $data['budget'] ?? null));
    }

    public function goalPaths(SmartCommerceBrain $brain)
    {
        return response()->json($brain->goalPaths());
    }

    public function stackBuilder(Request $request, SmartCommerceBrain $brain)
    {
        $data = $request->validate(['goal' => ['nullable', 'string', 'max:40']]);

        return response()->json($brain->stackSuggest($data['goal'] ?? null));
    }

    public function cautionCheck(Request $request, SmartCommerceBrain $brain)
    {
        $data = $request->validate([
            'medication' => ['nullable', 'string', 'max:40'],
            'conditions' => ['nullable', 'array'],
        ]);

        return response()->json($brain->cautionCheck($data));
    }

    public function search(Request $request, SmartSearchService $search)
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'max:200'],
            'voice' => ['nullable', 'boolean'],
        ]);

        return response()->json($search->search($data['q'], (bool) ($data['voice'] ?? false)));
    }

    public function rail(Request $request, PersonalizationService $personalization)
    {
        $product = $request->filled('product') ? Product::where('slug', $request->string('product'))->first() : null;

        return response()->json($personalization->rail($product));
    }

    public function recent(Request $request, PersonalizationService $personalization)
    {
        if ($request->isMethod('post')) {
            $data = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']]);
            FeatureEvent::track('smart_recent_save', ['count' => count($data['ids'])]);
            SmartFeatureStat::bump('recent_continuity', 'completions');

            return response()->json(['ok' => true, 'ids' => $data['ids']]);
        }

        $ids = $request->input('ids', session('recent_product_ids', []));

        return response()->json($personalization->recentContinuity(is_array($ids) ? $ids : []));
    }

    public function wishlistInsights(Request $request, PersonalizationService $personalization)
    {
        $data = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']]);

        return response()->json($personalization->wishlistInsights($data['ids']));
    }

    public function reviewSummary(Product $product, SmartCommerceBrain $brain)
    {
        return response()->json($brain->reviewSummary($product));
    }

    public function demandSignal(Product $product, SmartCommerceBrain $brain)
    {
        return response()->json($brain->demandSignal($product));
    }

    public function shippingEta(Request $request, SmartCommerceBrain $brain)
    {
        $data = $request->validate([
            'governorate_id' => ['nullable', 'integer'],
            'variant_id' => ['nullable', 'integer'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        return response()->json($brain->shippingEta(
            $data['governorate_id'] ?? null,
            $data['variant_id'] ?? null,
            $data['qty'] ?? 1
        ));
    }

    public function reorderPlan(Product $product, SmartCommerceBrain $brain)
    {
        return response()->json($brain->reorderPlan($product));
    }

    public function routinePlan(Request $request, SmartCommerceBrain $brain)
    {
        $data = $request->validate(['product_ids' => ['required', 'array'], 'product_ids.*' => ['integer']]);

        return response()->json($brain->routinePlanner($data['product_ids']));
    }

    public function cartOffers(SmartCommerceBrain $brain)
    {
        return response()->json($brain->cartOfferMatch());
    }

    public function waCompose(Request $request, SmartCommerceBrain $brain)
    {
        $data = $request->validate([
            'intent' => ['required', 'string', 'max:40'],
            'context' => ['nullable', 'array'],
        ]);

        return response()->json($brain->waComposer($data['intent'], $data['context'] ?? []));
    }

    public function authenticity(Product $product, SmartCommerceBrain $brain)
    {
        return response()->json($brain->authenticity($product));
    }

    public function compareVerdict(Request $request, SmartCommerceBrain $brain)
    {
        $data = $request->validate([
            'product_ids' => ['required', 'array', 'min:2', 'max:4'],
            'product_ids.*' => ['integer'],
            'goal' => ['nullable', 'string', 'max:40'],
        ]);

        return response()->json($brain->compareVerdict($data['product_ids'], $data['goal'] ?? null));
    }

    public function symptomMatch(Request $request, SmartCommerceBrain $brain)
    {
        $data = $request->validate(['text' => ['required', 'string', 'max:1000']]);

        return response()->json($brain->symptomMatch($data['text']));
    }

    public function savingsHint(Product $product, SmartCommerceBrain $brain)
    {
        return response()->json($brain->savingsHint($product));
    }

    public function preferences(Request $request, PersonalizationService $personalization)
    {
        if ($request->isMethod('post')) {
            $data = $request->validate([
                'goal' => ['nullable', 'string', 'max:40'],
                'form' => ['nullable', 'string', 'max:40'],
                'timing' => ['nullable', 'string', 'max:40'],
            ]);

            return response()->json($personalization->rememberPreferences($data));
        }

        return response()->json($personalization->getPreferences());
    }

    public function faqRank(Product $product, SmartCommerceBrain $brain)
    {
        return response()->json($brain->faqRank($product));
    }

    public function usageProgress(Request $request, Product $product, SmartCommerceBrain $brain)
    {
        $days = $request->integer('days_done', 0);

        return response()->json($brain->usageProgress($product, max(0, $days)));
    }

    public function goalBundles(Request $request, SmartCommerceBrain $brain)
    {
        $goal = $request->string('goal')->toString() ?: null;

        return response()->json($brain->goalBundles($goal));
    }

    public function emptyState(Request $request, PersonalizationService $personalization)
    {
        $data = $request->validate([
            'kind' => ['required', 'string', 'in:cart,search,default'],
            'context' => ['nullable', 'array'],
        ]);

        return response()->json($personalization->emptyState($data['kind'], $data['context'] ?? []));
    }

    public function hubPage()
    {
        return view('store.smart.hub');
    }

    public function goalsPage()
    {
        return view('store.smart.goals');
    }

    public function stackPage()
    {
        return view('store.smart.stack');
    }

    public function symptomPage()
    {
        return view('store.smart.symptom');
    }
}