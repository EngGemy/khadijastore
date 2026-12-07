<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Comparison;
use App\Models\Governorate;
use App\Models\HerbGuide;
use App\Models\Product;
use App\Models\Review;
use App\Models\Variant;
use App\Services\ProductAffinity;
use App\Support\Audience;
use App\Support\HerbEffects;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    private const WITH = ['images', 'activeVariants', 'category'];

    public function home(Request $request)
    {
        if ($request->filled('utm_source')) {
            session(['utm_source' => $request->string('utm_source')->limit(60)->toString()]);
        }

        $recentIds = collect(session('recent_products', []))->take(4);
        $recent = $recentIds->isNotEmpty()
            ? Product::active()->with(self::WITH)->whereIn('id', $recentIds)->get()
                ->sortBy(fn ($p) => $recentIds->search($p->id))->values()
            : collect();

        return view('store.home', [
            'categories' => Category::active()->get(),
            'deals' => Variant::offers()->with('product.images')->take(8)->get(),
            'featured' => Product::active()->with(self::WITH)->where('is_featured', true)->latest('updated_at')->first(),
            'top' => Product::active()->with(self::WITH)->take(8)->get(),
            'reviews' => Review::visible()->where('is_featured', true)->with('product')->take(8)->get(),
            'comparisons' => Comparison::active()->where('is_featured', true)->take(3)->get(),
            'guides' => HerbGuide::active()->where('is_featured', true)->take(3)->get(),
            'posts' => BlogPost::published()->take(3)->get(),
            'recent' => $recent,
        ]);
    }

    public function shop(Request $request)
    {
        $q = Product::active()->with(self::WITH);
        $category = null;
        if ($slug = $request->query('category')) {
            $category = Category::where('slug', $slug)->first();
            $q->where('category_id', $category?->id);
        }
        if ($term = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('subtitle', 'like', "%{$term}%"));
        }

        return view('store.shop', [
            'products' => $q->get(),
            'categories' => Category::active()->get(),
            'category' => $category,
            'term' => $term ?? '',
        ]);
    }

    public function offers()
    {
        return view('store.offers', ['offers' => Variant::offers()->with('product.images')->get()]);
    }

    public function product(Product $product, ProductAffinity $affinity)
    {
        abort_unless($product->is_active, 404);
        $product->load(['images', 'activeVariants', 'category']);

        $recent = collect(session('recent_products', []))
            ->reject(fn ($id) => (int) $id === $product->id)
            ->prepend($product->id)
            ->unique()
            ->take(8)
            ->values()
            ->all();
        session(['recent_products' => $recent]);

        $reviews = $product->approvedReviews()->get();
        $related = Product::active()->with(self::WITH)->whereKeyNot($product->id)
            ->orderByRaw('category_id = ? desc', [$product->category_id])->take(4)->get();
        $boughtWith = $affinity->frequentlyBoughtWith($product, 4);
        $paired = $product->pairedProducts(4);
        $questions = $product->publishedQuestions()->take(8)->get();
        $compareCandidates = Product::active()->with(self::WITH)
            ->whereKeyNot($product->id)
            ->when($product->category_id, fn ($q) => $q->orderByRaw('category_id = ? desc', [$product->category_id]))
            ->take(6)
            ->get();

        return view('store.product', [
            'product' => $product,
            'reviews' => $reviews,
            'related' => $related,
            'boughtWith' => $boughtWith,
            'paired' => $paired,
            'questions' => $questions,
            'compareCandidates' => $compareCandidates,
            'dimensions' => HerbEffects::dimensionsFor(Audience::current()),
        ]);
    }

    public function contact()
    {
        return view('store.contact', ['faq' => store_faq()]);
    }

    public function about()
    {
        $categories = Category::active()->with(['products' => fn ($q) => $q->where('is_active', true)->with('activeVariants')])->get()
            ->filter(fn ($c) => $c->products->isNotEmpty())->values();

        return view('store.about', [
            'categories' => $categories,
            'reviews' => Review::visible()->get(['rating']),
            'govCount' => Governorate::active()->count(),
            'faq' => store_faq(),
        ]);
    }

    /** Shareable / printable product catalogue for customers. */
    public function catalog()
    {
        $categories = Category::active()
            ->with(['products' => fn ($q) => $q->where('is_active', true)->with(self::WITH)->orderBy('sort')->orderBy('name')])
            ->orderBy('sort')
            ->get()
            ->filter(fn ($c) => $c->products->isNotEmpty())
            ->values();

        return view('store.catalog', [
            'categories' => $categories,
            'offers' => Variant::offers()->with('product.images')->take(6)->get(),
            'productCount' => $categories->sum(fn ($c) => $c->products->count()),
        ]);
    }
}
