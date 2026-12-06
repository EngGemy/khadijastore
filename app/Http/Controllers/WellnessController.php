<?php

namespace App\Http\Controllers;

use App\Models\Comparison;
use App\Models\FeatureEvent;
use App\Models\HerbGuide;
use App\Models\Product;
use App\Models\ProductQuestion;
use App\Models\QuizQuestion;
use App\Services\HerbQuizMatcher;
use App\Support\HerbEffects;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WellnessController extends Controller
{
    public function compareIndex(Request $request)
    {
        $presets = Comparison::active()->get();
        $products = Product::active()->with(['images', 'activeVariants', 'category'])->get();

        $selected = collect(explode(',', (string) $request->query('ids', '')))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->take(4)
            ->values();

        $compare = $selected->isNotEmpty()
            ? $products->whereIn('id', $selected)->sortBy(fn ($p) => $selected->search($p->id))->values()
            : collect();

        if ($compare->count() >= 2) {
            FeatureEvent::track('compare_view', ['ids' => $compare->pluck('id')->all()]);
        }

        return view('store.compare', [
            'presets' => $presets,
            'products' => $products,
            'compare' => $compare,
            'dimensions' => HerbEffects::dimensions(),
        ]);
    }

    public function compareShow(Comparison $comparison)
    {
        abort_unless($comparison->is_active, 404);
        FeatureEvent::track('compare_preset', ['slug' => $comparison->slug]);

        $products = $comparison->products();

        return view('store.compare-show', [
            'comparison' => $comparison,
            'products' => $products,
            'dimensions' => HerbEffects::dimensions(),
            'presets' => Comparison::active()->whereKeyNot($comparison->id)->take(4)->get(),
        ]);
    }

    public function guides()
    {
        return view('store.guides', [
            'guides' => HerbGuide::active()->get(),
            'featured' => HerbGuide::active()->where('is_featured', true)->first(),
            'topics' => HerbGuide::topics(),
        ]);
    }

    public function guide(HerbGuide $guide)
    {
        abort_unless($guide->is_active, 404);
        FeatureEvent::track('guide_view', ['slug' => $guide->slug]);

        return view('store.guide', [
            'guide' => $guide,
            'products' => $guide->products(),
            'related' => HerbGuide::active()->whereKeyNot($guide->id)->where('topic', $guide->topic)->take(3)->get(),
            'topics' => HerbGuide::topics(),
        ]);
    }

    public function quiz()
    {
        $questions = QuizQuestion::active()->get()->map(fn (QuizQuestion $q) => [
            'id' => $q->id,
            'question' => $q->question,
            'options' => collect($q->options)->pluck('label')->values()->all(),
        ])->values()->all();

        return view('store.quiz', [
            'questions' => $questions,
            'dimensions' => HerbEffects::dimensions(),
        ]);
    }

    public function quizResult(Request $request, HerbQuizMatcher $matcher)
    {
        $data = $request->validate([
            'answers' => ['required', 'array', 'min:1'],
            'answers.*' => ['integer', 'min:0', 'max:20'],
        ]);

        $result = $matcher->match($data['answers']);
        FeatureEvent::track('quiz_complete', [
            'top' => $result['products']->pluck('slug')->all(),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'summary' => $result['summary'],
                'scores' => $result['scores'],
                'products' => $result['products']->map(fn (Product $p) => [
                    'name' => $p->name,
                    'slug' => $p->slug,
                    'url' => route('product', $p),
                    'cover' => $p->cover,
                    'subtitle' => $p->subtitle,
                    'badge' => $p->badge,
                    'price' => $p->defaultVariant?->price,
                ]),
            ]);
        }

        return view('store.quiz-result', [
            'summary' => $result['summary'],
            'scores' => $result['scores'],
            'products' => $result['products'],
            'dimensions' => HerbEffects::dimensions(),
        ]);
    }

    public function askQuestion(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:40'],
            'question' => ['required', 'string', 'max:500'],
            'website' => ['nullable', 'max:0'],
        ]);

        ProductQuestion::create([
            'product_id' => $product->id,
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'question' => $data['question'],
        ]);

        FeatureEvent::track('product_question', ['product_id' => $product->id]);

        return back()->with('ok', 'وصّلنا سؤالك — هنرد عليك في أقرب وقت.');
    }

    public function trackRecent(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('is_active', true)],
        ]);

        $ids = collect(session('recent_products', []))
            ->prepend((int) $data['product_id'])
            ->unique()
            ->take(8)
            ->values()
            ->all();

        session(['recent_products' => $ids]);

        return response()->json(['ok' => true]);
    }

    public function wishlist()
    {
        return view('store.wishlist');
    }
}
