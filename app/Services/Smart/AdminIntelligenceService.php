<?php

namespace App\Services\Smart;

use App\Models\FeatureEvent;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\SmartFeatureStat;
use App\Models\Variant;
use App\Support\GeminiClient;
use Illuminate\Support\Facades\DB;

class AdminIntelligenceService
{
    public function __construct(protected GeminiClient $gemini) {}

    /** @return array<string, mixed> */
    public function reviewSentiment(Review $review): array
    {
        SmartFeatureStat::bump('review_sentiment', 'impressions');
        $ai = $this->gemini->generateJson("صنّف مشاعر: {$review->body}. JSON:{\"label\":\"positive|neutral|negative\",\"score\":0-100}");
        if ($ai) {
            return ['sentiment' => $ai, 'source' => 'gemini'];
        }
        $label = $review->rating >= 4 ? 'positive' : ($review->rating <= 2 ? 'negative' : 'neutral');

        return ['sentiment' => ['label' => $label, 'score' => $review->rating * 20], 'source' => 'heuristic'];
    }

    /** @return array<string, mixed> */
    public function demandForecast(int $days = 14): array
    {
        SmartFeatureStat::bump('demand_forecast', 'impressions');
        $since = now()->subDays($days);
        $rows = DB::table('order_items')
            ->join('variants', 'variants.id', '=', 'order_items.variant_id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.created_at', '>=', $since)
            ->select('variants.product_id', DB::raw('SUM(order_items.qty) as units'))
            ->groupBy('variants.product_id')
            ->orderByDesc('units')
            ->limit(10)
            ->get();

        return [
            'window_days' => $days,
            'top' => $rows->map(fn ($r) => [
                'product_id' => (int) $r->product_id,
                'units' => (int) $r->units,
                'next_week_est' => (int) ceil($r->units / max(1, $days) * 7),
            ])->all(),
            'source' => 'orders',
        ];
    }

    /** @return array<string, mixed> */
    public function reorderSuggestions(): array
    {
        SmartFeatureStat::bump('reorder_suggestions', 'impressions');
        $low = Variant::query()
            ->where('is_active', true)
            ->whereNotNull('stock')
            ->where('stock', '<=', 8)
            ->with('product')
            ->limit(15)
            ->get();

        return [
            'items' => $low->map(fn (Variant $v) => [
                'variant_id' => $v->id,
                'product' => $v->product?->name,
                'stock' => $v->stock,
            ])->all(),
            'source' => 'inventory',
        ];
    }

    /** @return array<string, mixed> */
    public function ltvScoring(string $phone): array
    {
        SmartFeatureStat::bump('ltv_scoring', 'impressions');
        $orders = Order::query()->where('phone', $phone)->get();
        $total = (int) $orders->sum('total');
        $tier = match (true) {
            $total >= 5000 => 'gold',
            $total >= 2000 => 'silver',
            $orders->count() >= 2 => 'repeat',
            default => 'new',
        };

        return ['orders' => $orders->count(), 'total_egp' => $total, 'tier' => $tier, 'source' => 'heuristic'];
    }

    /** @return array<string, mixed> */
    public function churnRisk(int $inactiveDays = 60): array
    {
        SmartFeatureStat::bump('churn_risk', 'impressions');
        $cut = now()->subDays($inactiveDays);
        $phones = Order::query()
            ->select('phone', DB::raw('MAX(created_at) as last_order'))
            ->groupBy('phone')
            ->havingRaw('MAX(created_at) < ?', [$cut])
            ->orderBy('last_order')
            ->limit(20)
            ->get();

        return ['inactive_days' => $inactiveDays, 'customers' => $phones->all(), 'source' => 'orders'];
    }

    /** @return array<string, mixed> */
    public function abandonedIntent(int $hours = 24): array
    {
        SmartFeatureStat::bump('abandoned_intent', 'impressions');
        $since = now()->subHours($hours);
        $hits = FeatureEvent::query()
            ->where('created_at', '>=', $since)
            ->whereIn('event', ['compare_view', 'quiz_complete', 'smart_search'])
            ->count();
        $checkouts = Order::query()->where('created_at', '>=', $since)->count();

        return ['signals' => $hits, 'orders' => $checkouts, 'gap' => max(0, $hits - $checkouts), 'source' => 'events'];
    }

    /** @return array<string, mixed> */
    public function waFollowupDraft(Order $order): array
    {
        SmartFeatureStat::bump('wa_followup_drafts', 'impressions');
        $ai = $this->gemini->generateText("رسالة واتساب متابعة طلب {$order->code} باسم العميل، عامية مصرية قصيرة");
        if ($ai) {
            return ['text' => $ai, 'source' => 'gemini'];
        }

        return ['text' => "أهلاً، معاك سند — بنأكد طلب {$order->code} ونوصلك أقرب وقت. أي سؤال عن الاستخدام قولّنا.", 'source' => 'heuristic'];
    }

    /** @return array<string, mixed> */
    public function orderUpsells(Order $order): array
    {
        SmartFeatureStat::bump('order_upsells', 'impressions');
        $productIds = $order->items()->with('variant.product')->get()
            ->map(fn ($i) => $i->variant?->product_id)->filter()->unique();
        $suggest = Product::active()->whereKeyNot($productIds)->where('is_featured', true)->limit(2)->pluck('slug');

        return ['product_slugs' => $suggest->all(), 'source' => 'heuristic'];
    }

    /** @return array<string, mixed> */
    public function contentGaps(): array
    {
        SmartFeatureStat::bump('content_gaps', 'impressions');
        $active = Product::active()->count();
        $withBlurb = Product::active()->whereNotNull('compare_blurb')->where('compare_blurb', '!=', '')->count();
        $gap = max(0, $active - $withBlurb);

        return ['products_missing_compare_copy' => $gap, 'source' => 'catalog'];
    }

    /** @return array<string, mixed> */
    public function autoEffectTags(Product $product): array
    {
        SmartFeatureStat::bump('auto_effect_tags', 'impressions');
        $ai = $this->gemini->generateJson("اقترح درجات 0-10 لتأثيرات energy,vitality,focus,immunity,libido,calm لـ {$product->name} من وصفه. JSON object");
        if ($ai) {
            return ['effects' => $ai, 'source' => 'gemini'];
        }

        return [
            'effects' => [
                'effect_energy' => $product->effect_energy ?? 5,
                'effect_vitality' => $product->effect_vitality ?? 5,
            ],
            'source' => 'heuristic',
        ];
    }

    /** @return array<string, mixed> */
    public function seoAiScore(Product $product): array
    {
        SmartFeatureStat::bump('seo_ai_scores', 'impressions');
        $score = (int) ($product->ai_seo_score ?? 0);
        if ($score === 0) {
            $score = 40;
            if (filled($product->subtitle)) {
                $score += 15;
            }
            if (filled($product->compare_blurb)) {
                $score += 15;
            }
            if ($product->approvedReviews()->count() >= 3) {
                $score += 10;
            }
            $score = min(100, $score);
        }

        return ['score' => $score, 'source' => 'heuristic'];
    }

    /** @return array<string, mixed> */
    public function dailyOpsBriefing(): array
    {
        SmartFeatureStat::bump('daily_ops_briefing', 'impressions');
        $pendingReviews = Review::query()->where('is_approved', false)->count();
        $todayOrders = Order::query()->whereDate('created_at', today())->count();
        $lowStock = Variant::query()->whereNotNull('stock')->where('stock', '<=', 5)->count();

        return [
            'today_orders' => $todayOrders,
            'pending_reviews' => $pendingReviews,
            'low_stock_variants' => $lowStock,
            'headline' => "اليوم: {$todayOrders} طلب، {$pendingReviews} مراجعة محتاجة موافقة، {$lowStock} صنف مخزون منخفض.",
            'source' => 'ops',
        ];
    }

    /** @return array<string, mixed> */
    public function inquiryCategorizer(string $text): array
    {
        SmartFeatureStat::bump('inquiry_categorizer', 'impressions');
        $t = mb_strtolower($text);
        $cat = match (true) {
            str_contains($t, 'شحن') || str_contains($t, 'توصيل') => 'shipping',
            str_contains($t, 'سعر') || str_contains($t, 'عرض') => 'pricing',
            str_contains($t, 'جرع') || str_contains($t, 'استخدام') => 'usage',
            default => 'general',
        };

        return ['category' => $cat, 'source' => 'heuristic'];
    }

    /** @return array<string, mixed> */
    public function riskPhoneHints(string $phone): array
    {
        SmartFeatureStat::bump('risk_phone_hints', 'impressions');
        $dupes = Order::query()->where('phone', $phone)->where('created_at', '>=', now()->subDay())->count();
        $flags = [];
        if ($dupes >= 3) {
            $flags[] = 'نفس الرقم عمل عدة طلبات خلال 24 ساعة';
        }
        if (strlen(preg_replace('/\D/', '', $phone) ?: '') < 10) {
            $flags[] = 'رقم قصير أو غير مكتمل';
        }

        return ['flags' => $flags, 'source' => 'heuristic'];
    }

    /** @return array<string, mixed> */
    public function pricingAdvisor(Product $product): array
    {
        SmartFeatureStat::bump('pricing_advisor', 'impressions');
        $cost = (float) ($product->cost_per_gram ?? 0);
        $price = (float) ($product->price_per_gram ?? 0);
        $margin = ($cost > 0 && $price > 0) ? round((1 - $cost / $price) * 100) : null;

        return [
            'margin_pct' => $margin,
            'hint' => $margin !== null && $margin < 25
                ? 'هامش ضيق — راجع التكلفة أو العروض.'
                : 'الهامش يبدو مقبول — راقب الطلب الفعلي.',
            'source' => 'heuristic',
        ];
    }

    /** @return array<string, mixed> */
    public function bundleCreator(): array
    {
        SmartFeatureStat::bump('bundle_creator', 'impressions');
        $featured = Product::active()->where('is_featured', true)->limit(3)->pluck('slug');

        return ['suggested_bundle_slugs' => $featured->all(), 'source' => 'heuristic'];
    }

    /** @return array<string, mixed> */
    public function questionClusters(int $productId): array
    {
        SmartFeatureStat::bump('question_clusters', 'impressions');
        $qs = Product::find($productId)?->questions()->limit(30)->pluck('body') ?? collect();
        $clusters = $qs->map(fn ($q) => mb_substr(trim((string) $q), 0, 40))->unique()->take(8)->values();

        return ['clusters' => $clusters->all(), 'source' => 'heuristic'];
    }

    /** @return array<string, mixed> */
    public function govDemandHeat(int $days = 30): array
    {
        SmartFeatureStat::bump('gov_demand_heat', 'impressions');
        $since = now()->subDays($days);
        $rows = Order::query()
            ->where('created_at', '>=', $since)
            ->select('governorate_id', DB::raw('COUNT(*) as c'))
            ->groupBy('governorate_id')
            ->orderByDesc('c')
            ->limit(10)
            ->get();

        return ['rows' => $rows->all(), 'source' => 'orders'];
    }

    /** @return array<string, mixed> */
    public function featureAdoption(int $days = 7): array
    {
        SmartFeatureStat::bump('feature_adoption', 'impressions');
        $since = now()->subDays($days);
        $events = FeatureEvent::query()
            ->where('created_at', '>=', $since)
            ->where('event', 'like', 'smart_%')
            ->select('event', DB::raw('COUNT(*) as c'))
            ->groupBy('event')
            ->orderByDesc('c')
            ->get();

        return ['events' => $events->all(), 'source' => 'events'];
    }

    /** @return array<string, mixed> */
    public function conversionDropoffs(): array
    {
        SmartFeatureStat::bump('conversion_dropoffs', 'impressions');
        $quiz = FeatureEvent::where('event', 'quiz_complete')->where('created_at', '>=', now()->subDays(7))->count();
        $smart = FeatureEvent::where('event', 'like', 'smart_%')->where('created_at', '>=', now()->subDays(7))->count();
        $orders = Order::where('created_at', '>=', now()->subDays(7))->count();

        return [
            'quiz_completes' => $quiz,
            'smart_events' => $smart,
            'orders' => $orders,
            'note' => 'قارن التفاعل الذكي بالطلبات الفعلية.',
            'source' => 'events',
        ];
    }

    /** @return array<string, mixed> */
    public function spamReviewFlags(Review $review): array
    {
        SmartFeatureStat::bump('spam_review_flags', 'impressions');
        $flags = [];
        if (mb_strlen((string) $review->body) < 8) {
            $flags[] = 'نص قصير جدًا';
        }
        if ($review->rating === 5 && str_contains(mb_strtolower((string) $review->body), 'http')) {
            $flags[] = 'رابط في مراجعة 5 نجوم';
        }

        return ['spam_risk' => $flags !== [], 'flags' => $flags, 'source' => 'heuristic'];
    }

    /** @return array<string, mixed> */
    public function nextBestActions(): array
    {
        SmartFeatureStat::bump('next_best_actions', 'impressions');
        $actions = [];
        if (Review::where('is_approved', false)->exists()) {
            $actions[] = 'راجع المراجعات المعلقة';
        }
        if (Variant::whereNotNull('stock')->where('stock', '<=', 3)->exists()) {
            $actions[] = 'أعد توريد أصناف مخزون منخفض';
        }
        if ($actions === []) {
            $actions[] = 'راجع تقرير الطلب حسب المحافظة';
        }

        return ['actions' => $actions, 'source' => 'heuristic'];
    }

    /** @return array<string, mixed> */
    public function smartStockAlerts(): array
    {
        SmartFeatureStat::bump('smart_stock_alerts', 'impressions');
        $forecast = $this->demandForecast(7);
        $low = $this->reorderSuggestions();

        return ['forecast' => $forecast['top'] ?? [], 'low_stock' => $low['items'] ?? [], 'source' => 'combined'];
    }
}