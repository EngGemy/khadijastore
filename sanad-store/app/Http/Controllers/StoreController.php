<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\Variant;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    private const WITH = ['images', 'activeVariants', 'category'];

    public function home(Request $request)
    {
        if ($request->filled('utm_source')) {
            session(['utm_source' => $request->string('utm_source')->limit(60)->toString()]);
        }

        return view('store.home', [
            'categories' => Category::active()->get(),
            'deals' => Variant::offers()->with('product.images')->take(6)->get(),
            'featured' => Product::active()->with(self::WITH)->where('is_featured', true)->first(),
            'top' => Product::active()->with(self::WITH)->take(8)->get(),
            'reviews' => Review::visible()->where('is_featured', true)->with('product')->take(8)->get(),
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

    public function product(Product $product)
    {
        abort_unless($product->is_active, 404);
        $product->load(['images', 'activeVariants', 'category']);

        $reviews = $product->approvedReviews()->get();
        $related = Product::active()->with(self::WITH)->whereKeyNot($product->id)
            ->orderByRaw('category_id = ? desc', [$product->category_id])->take(4)->get();

        return view('store.product', compact('product', 'reviews', 'related'));
    }

    public function contact()
    {
        $faq = collect(preg_split('/\r?\n/', (string) setting('faq')))->filter()->map(function ($line) {
            [$q, $a] = array_pad(explode('|', $line, 2), 2, '');

            return ['q' => trim($q), 'a' => trim($a)];
        });

        return view('store.contact', compact('faq'));
    }
}
