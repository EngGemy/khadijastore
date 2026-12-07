<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Product;
use App\Support\ExperiencePack;
use App\Support\Llms;
use App\Support\Seo;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ExperienceController extends Controller
{
    public function showcase(): View
    {
        return view('store.experience', [
            'features' => ExperiencePack::all(),
            'count' => ExperiencePack::count(),
        ]);
    }

    public function knowledge(): View
    {
        $categories = Category::active()->with(['products' => fn ($q) => $q->active()->with('activeVariants')])->get();
        $products = Product::active()->with(['category', 'activeVariants'])->orderByDesc('is_featured')->take(16)->get();

        return view('store.knowledge', [
            'facts' => Seo::facts(),
            'categories' => $categories,
            'products' => $products,
            'milestones' => ExperiencePack::milestones(),
            'glossary' => ExperiencePack::glossary(),
            'updated' => Llms::lastUpdated(),
            'topics' => ExperiencePack::topics(),
        ]);
    }

    public function cite(): View
    {
        return view('store.cite', [
            'facts' => Seo::facts(),
            'updated' => Llms::lastUpdated(),
        ]);
    }

    public function topicsIndex(): View
    {
        $topics = collect(ExperiencePack::topics())->map(function (array $t) {
            $t['count'] = ExperiencePack::productsForTopic($t, 50)->count();

            return $t;
        });

        return view('store.topics-index', ['topics' => $topics]);
    }

    public function topicsShow(string $topic): View
    {
        $meta = ExperiencePack::topic($topic);
        abort_unless($meta, 404);

        $products = ExperiencePack::productsForTopic($meta);
        $posts = BlogPost::published()
            ->get()
            ->filter(function (BlogPost $p) use ($meta) {
                $hay = Str::lower(implode(' ', array_filter([
                    $p->title, $p->excerpt, $p->focus_keyword, $p->geo_answer,
                ])));

                foreach ($meta['keywords'] as $kw) {
                    if (Str::contains($hay, Str::lower($kw))) {
                        return true;
                    }
                }

                return false;
            })
            ->take(4)
            ->values();

        return view('store.topics-show', [
            'topic' => $meta,
            'products' => $products,
            'posts' => $posts,
        ]);
    }

    public function seasonalTip(): JsonResponse
    {
        return response()->json(ExperiencePack::seasonalTip());
    }

    public function glossary(): JsonResponse
    {
        return response()->json(['items' => ExperiencePack::glossary()]);
    }
}
