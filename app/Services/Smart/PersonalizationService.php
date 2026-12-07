<?php

namespace App\Services\Smart;

use App\Models\FeatureEvent;
use App\Models\Product;
use App\Models\SmartFeatureStat;
use App\Models\SmartPreference;
use App\Services\ProductAffinity;
use Illuminate\Support\Collection;

class PersonalizationService
{
    public function __construct(protected ProductAffinity $affinity) {}

    /**
     * @return array{items:list<array{slug:string,name:string,cover:?string}>,source:string}
     */
    public function rail(?Product $context = null, int $limit = 8): array
    {
        SmartFeatureStat::bump('personalized_rail', 'impressions');
        FeatureEvent::track('smart_rail', ['context' => $context?->id]);

        $prefs = SmartPreference::getFor('goals', []);
        $goal = is_array($prefs) ? ($prefs['goal'] ?? null) : null;

        if ($context) {
            $items = $this->affinity->frequentlyBoughtWith($context, $limit);
        } else {
            $items = $this->byGoal($goal, $limit);
        }

        if ($items->isEmpty()) {
            $items = Product::active()->with(['images', 'activeVariants'])->where('is_featured', true)->take($limit)->get();
        }

        SmartFeatureStat::bump('personalized_rail', 'completions');

        return [
            'items' => $items->map(fn (Product $p) => [
                'slug' => $p->slug,
                'name' => $p->name,
                'cover' => $p->cover,
            ])->values()->all(),
            'source' => 'affinity',
        ];
    }

    /** @return Collection<int, Product> */
    protected function byGoal(?string $goal, int $limit): Collection
    {
        $col = match ($goal) {
            'energy' => 'effect_energy',
            'calm' => 'effect_calm',
            'libido' => 'effect_libido',
            'focus' => 'effect_focus',
            'immunity' => 'effect_immunity',
            default => null,
        };
        $q = Product::active()->with(['images', 'activeVariants']);
        if ($col) {
            $q->where($col, '>=', 6)->orderByDesc($col);
        }

        return $q->take($limit)->get();
    }

    /**
     * @param  list<int>  $productIds
     * @return array{message:string,offers:list<string>}
     */
    public function wishlistInsights(array $productIds): array
    {
        SmartFeatureStat::bump('wishlist_insights', 'impressions');
        $products = Product::active()->with('activeVariants')->whereIn('id', $productIds)->get();
        $offers = $products->flatMap(fn (Product $p) => $p->activeVariants->where('is_offer', true)->pluck('label'))
            ->filter()->unique()->take(3)->values()->all();

        return [
            'message' => $offers === []
                ? 'منتجاتك في المفضلة لسه متاحة — لو هدفك واضح، جرّب مقارنة الأحجام قبل ما تطلب.'
                : 'في عروض نشطة على حاجات في مفضلتك — راجع السلة قبل ما الطلب يعدّي.',
            'offers' => $offers,
        ];
    }

    /**
     * @return array{recent:list<array{slug:string,name:string}>,source:string}
     */
    public function recentContinuity(array $ids): array
    {
        SmartFeatureStat::bump('recent_continuity', 'impressions');
        $ids = collect($ids)->map(fn ($id) => (int) $id)->filter()->unique()->take(12)->values();
        if ($ids->isEmpty()) {
            return ['recent' => [], 'source' => 'heuristic'];
        }

        $products = Product::active()->whereIn('id', $ids)->get()
            ->sortBy(fn ($p) => $ids->search($p->id))->values();

        return [
            'recent' => $products->map(fn (Product $p) => ['slug' => $p->slug, 'name' => $p->name])->all(),
            'source' => 'session',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function rememberPreferences(array $payload): array
    {
        SmartFeatureStat::bump('preference_memory', 'completions');
        foreach (['goal', 'form', 'timing'] as $k) {
            if (array_key_exists($k, $payload)) {
                SmartPreference::put($k, $payload[$k]);
            }
        }
        SmartPreference::put('goals', $payload);

        return ['saved' => true, 'prefs' => SmartPreference::getFor('goals', [])];
    }

    public function getPreferences(): array
    {
        SmartFeatureStat::bump('preference_memory', 'impressions');

        return [
            'goal' => SmartPreference::getFor('goal'),
            'form' => SmartPreference::getFor('form'),
            'timing' => SmartPreference::getFor('timing'),
            'goals' => SmartPreference::getFor('goals', []),
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{title:string,body:string,cta:string}
     */
    public function emptyState(string $kind, array $context = []): array
    {
        SmartFeatureStat::bump('smart_empty_states', 'impressions');

        return match ($kind) {
            'cart' => [
                'title' => 'السلة فاضية لسه',
                'body' => 'جاوب كويز سريع أو ابحث «طاقة صبح» ونشوفلك أنسب منتج.',
                'cta' => 'ابدأ الكويز',
            ],
            'search' => [
                'title' => 'مافيش نتيجة قريبة',
                'body' => 'جرب كلمات زي «جينسنج»، «تونكات»، أو «هدوء مساء».',
                'cta' => 'شوف كل المنتجات',
            ],
            default => [
                'title' => 'مفيش حاجة هنا دلوقتي',
                'body' => 'ارجع للمتجر أو كلمنا واتساب.',
                'cta' => 'المتجر',
            ],
        };
    }
}