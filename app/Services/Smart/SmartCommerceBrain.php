<?php

namespace App\Services\Smart;

use App\Models\FeatureEvent;
use App\Models\Governorate;
use App\Models\Product;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\SmartFeatureStat;
use App\Models\SmartInsight;
use App\Models\Variant;
use App\Services\Cart;
use App\Services\OrderPlacer;
use App\Services\ProductAffinity;
use App\Support\GeminiClient;
use App\Support\HerbEffects;
use App\Support\ProductUsage;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class SmartCommerceBrain
{
    public function __construct(
        protected GeminiClient $gemini,
        protected ProductAffinity $affinity,
        protected Cart $cart,
        protected OrderPlacer $placer,
    ) {}

    /** @return array<string, mixed> */
    public function costPerDay(Product $product): array
    {
        $this->track('cost_per_day', ['product_id' => $product->id]);
        $variant = $product->defaultVariant;
        $price = (int) ($variant?->price ?? 0);
        $grams = $this->variantGrams($variant);
        $dose = (float) ($product->dose_grams ?: 0);
        $days = (int) ($product->take_days ?: 0);

        $daysPerPack = ($dose > 0 && $grams > 0) ? (int) floor($grams / $dose) : 0;
        if ($daysPerPack <= 0 && $days > 0) {
            $daysPerPack = $days;
        }
        $perDay = ($daysPerPack > 0 && $price > 0) ? round($price / $daysPerPack, 1) : null;

        return [
            'per_day_egp' => $perDay,
            'days_per_pack' => $daysPerPack ?: null,
            'note' => $perDay
                ? "تقريبًا {$perDay} جنيه في اليوم لو التزمت بالجرعة الافتراضية."
                : 'حدد الحجم والجرعة عشان نحسب التكلفة اليومية بدقة.',
            'source' => 'heuristic',
        ];
    }

    /** @return array<string, mixed> */
    public function doseAdvisor(Product $product, ?float $weightKg = null, ?string $goal = null): array
    {
        $this->track('dose_advisor', ['product_id' => $product->id]);
        $base = (float) ($product->dose_grams ?: 2);
        $adj = $base;
        if ($weightKg && $weightKg < 55) {
            $adj = max(0.5, $base * 0.85);
        } elseif ($weightKg && $weightKg > 90) {
            $adj = $base * 1.1;
        }

        $prompt = <<<PROMPT
منتج: {$product->name}, جرعة افتراضية {$product->dose_grams}g, هدف: {$goal}, وزن: {$weightKg}kg.
أرجع JSON قصير: {"suggest_grams":number,"note":"عامية مصرية بدون علاج"}
PROMPT;
        $ai = $this->gemini->generateJson($prompt);
        if ($ai && isset($ai['suggest_grams'])) {
            return ['suggest_grams' => (float) $ai['suggest_grams'], 'note' => (string) ($ai['note'] ?? ''), 'source' => 'gemini'];
        }

        return [
            'suggest_grams' => round($adj, 2),
            'note' => 'ابدأ بالجرعة الخفيفة أسبوعين — لو عندك ضغط أو أدوية راجع دكتور قبل ما تزود.',
            'source' => 'heuristic',
        ];
    }

    /** @return array<string, mixed> */
    public function brewTimer(Product $product): array
    {
        $this->track('brew_timer', ['product_id' => $product->id]);
        $form = (string) ($product->form_type ?: '');
        $steps = match (true) {
            str_contains($form, 'شاي') || str_contains($form, 'زهر') => [
                ['step' => 'اغلي المية', 'minutes' => 0],
                ['step' => 'انقع على نار هادية', 'minutes' => 7],
                ['step' => 'اتركه يختمر', 'minutes' => 3],
            ],
            str_contains($form, 'بودر') => [
                ['step' => 'مية دافية مش سخنة جدًا', 'minutes' => 0],
                ['step' => 'قلب واتركه دقيقة', 'minutes' => 1],
            ],
            default => [
                ['step' => 'شريحة رفيعة في مية', 'minutes' => 0],
                ['step' => 'غلي خفيف', 'minutes' => 10],
                ['step' => 'تصفية وشرب', 'minutes' => 0],
            ],
        };

        return ['steps' => $steps, 'total_minutes' => collect($steps)->sum('minutes'), 'source' => 'heuristic'];
    }

    /**
     * @return array<string, mixed>
     */
    public function packOptimizer(Product $product, int $targetDays = 30, ?int $budget = null): array
    {
        $this->track('pack_optimizer', ['product_id' => $product->id]);
        $variants = $product->activeVariants->where('is_offer', false)->sortBy(fn (Variant $v) => $this->variantGrams($v));
        $dose = (float) ($product->dose_grams ?: 2);
        $pick = $variants->first(function (Variant $v) use ($dose, $targetDays, $budget) {
            $grams = $this->variantGrams($v);
            $covers = $dose > 0 && $grams > 0 && floor($grams / $dose) >= $targetDays;
            $affordable = $budget === null || (int) $v->price <= $budget;

            return $covers && $affordable;
        }) ?? $variants->sortByDesc(fn (Variant $v) => $this->variantGrams($v))->first();

        $pickGrams = $pick ? $this->variantGrams($pick) : 0;

        return [
            'variant_id' => $pick?->id,
            'label' => $pick?->label,
            'price' => $pick?->price,
            'covers_days' => ($pick && $dose > 0 && $pickGrams > 0) ? (int) floor($pickGrams / $dose) : null,
            'source' => 'heuristic',
        ];
    }

    /** @return array<string, mixed> */
    public function goalPaths(): array
    {
        $this->track('goal_paths');
        $paths = [
            ['goal' => 'energy', 'title' => 'طاقة الصبح', 'slug_hint' => 'ginseng'],
            ['goal' => 'calm', 'title' => 'هدوء المساء', 'slug_hint' => 'meditation'],
            ['goal' => 'libido', 'title' => 'حيوية الرجالة', 'slug_hint' => 'tongkat'],
        ];
        $out = [];
        foreach ($paths as $path) {
            $col = 'effect_'.$path['goal'];
            $p = Product::active()->where($col, '>=', 6)->orderByDesc($col)->first();
            $out[] = array_merge($path, ['product_slug' => $p?->slug]);
        }

        return ['paths' => $out, 'source' => 'heuristic'];
    }

    /** @return array<string, mixed> */
    public function stackSuggest(?string $goal = null): array
    {
        $this->track('stack_builder', ['goal' => $goal]);
        $col = match ($goal) {
            'calm' => 'effect_calm',
            'libido' => 'effect_libido',
            'focus' => 'effect_focus',
            default => 'effect_energy',
        };
        $primary = Product::active()->where($col, '>=', 6)->orderByDesc($col)->first();
        $stack = $primary ? $this->affinity->frequentlyBoughtWith($primary, 2) : collect();
        $slugs = collect([$primary?->slug])->merge($stack->pluck('slug'))->filter()->unique()->values()->all();

        return ['product_slugs' => $slugs, 'note' => 'ابدأ بمنتج واحد أسبوع قبل ما تضيف التاني.', 'source' => 'heuristic'];
    }

    /**
     * @param  array<string, mixed>  $profile
     * @return array<string, mixed>
     */
    public function cautionCheck(array $profile): array
    {
        $this->track('caution_checker');
        $meds = (string) ($profile['medication'] ?? $profile['meds'] ?? '');
        $flags = [];
        if (in_array($meds, ['pressure', 'heart', 'blood_thinners'], true)) {
            $flags[] = 'ضغط أو قلب أو مميعات: استشر طبيب قبل المنشطات القوية.';
        }
        if ($meds === 'diabetes') {
            $flags[] = 'سكر: راقب مستواك لو في روتين يومي جديد.';
        }

        $ai = $this->gemini->generateJson('ملف: '.json_encode($profile, JSON_UNESCAPED_UNICODE).'. JSON: {"flags":["تحذيرات قصيرة"],"severity":"low|medium|high"}');
        if ($ai && is_array($ai['flags'] ?? null)) {
            return ['flags' => $ai['flags'], 'severity' => $ai['severity'] ?? 'medium', 'source' => 'gemini'];
        }

        return [
            'flags' => $flags ?: ['مش تشخيص طبي — ابدأ بجرعة خفيفة ووقف لو في أعراض غريبة.'],
            'severity' => $flags ? 'medium' : 'low',
            'source' => 'heuristic',
        ];
    }

    /** @return array<string, mixed> */
    public function symptomMatch(string $text): array
    {
        $this->track('symptom_matcher');
        $ai = $this->gemini->generateJson("أعراض (ليس تشخيص): {$text}. JSON:{\"disclaimer\":\"...\",\"product_slugs\":[]}");
        if ($ai) {
            return [
                'disclaimer' => (string) ($ai['disclaimer'] ?? 'ده توجيه عام مش بديل دكتور.'),
                'product_slugs' => Arr::wrap($ai['product_slugs'] ?? []),
                'source' => 'gemini',
            ];
        }
        $intent = str_contains(mb_strtolower($text), 'تعبة') ? 'effect_energy' : 'effect_calm';
        $slug = Product::active()->orderByDesc($intent)->value('slug');

        return [
            'disclaimer' => 'مش تشخيص طبي — لو الأعراض مستمرة روح دكتور.',
            'product_slugs' => array_filter([$slug]),
            'source' => 'heuristic',
        ];
    }

    /** @return array<string, mixed> */
    public function shippingEta(?int $governorateId, ?int $variantId = null, int $qty = 1): array
    {
        $this->track('shipping_eta');
        $gov = $governorateId ? Governorate::find($governorateId) : null;
        if ($variantId) {
            $v = Variant::find($variantId);
            $sub = (int) ($v?->price ?? 0) * max(1, $qty);
            $fee = $v ? $this->placer->shippingForSingle($v, $gov, $sub) : null;
        } else {
            $sub = $this->cart->subtotal();
            $fee = $this->cart->shippingFor($gov);
        }

        return [
            'delivery_time' => $gov?->delivery_time,
            'shipping_fee' => $fee,
            'subtotal' => $sub ?? 0,
            'note' => $gov?->delivery_time
                ? 'التوصيل تقريبي — بنأكد على واتساب بعد الطلب.'
                : 'اختار المحافظة عشان نحسب الشحن.',
            'source' => 'heuristic',
        ];
    }

    /** @return array<string, mixed> */
    public function demandSignal(Product $product): array
    {
        $this->track('demand_signal', ['product_id' => $product->id]);
        $score = $product->smart_demand_score;
        if ($score === null) {
            $variantIds = $product->variants()->pluck('id');
            $orders = $variantIds->isEmpty() ? 0 : OrderItem::query()->whereIn('variant_id', $variantIds)->count();
            $score = min(100, max(10, (int) ($orders * 7 + ($product->is_featured ? 15 : 0))));
        }
        $label = match (true) {
            $score >= 75 => 'طلب عالي آخر فترة',
            $score >= 45 => 'طلب مستقر',
            default => 'متاح — فرصة تجربة هادية',
        };

        return ['score' => (int) $score, 'label' => $label, 'source' => 'heuristic'];
    }

    /** @return array<string, mixed> */
    public function reorderPlan(Product $product): array
    {
        $this->track('reorder_planner', ['product_id' => $product->id]);
        $days = (int) ($product->take_days ?: 28);
        $remind = now()->addDays(max(7, (int) ($days * 0.75)))->toDateString();

        return [
            'suggested_reorder_on' => $remind,
            'note' => "لو بتاخد بانتظام، فكّر تعيد الطلب قبل {$remind}.",
            'source' => 'heuristic',
        ];
    }

    /** @param  list<int>  $productIds */
    public function routinePlanner(array $productIds): array
    {
        $this->track('routine_planner');
        $products = Product::query()->whereIn('id', $productIds)->get();
        $am = $products->sortByDesc('effect_energy')->first();
        $pm = $products->sortByDesc('effect_calm')->first();

        return [
            'morning' => $am ? ['slug' => $am->slug, 'tip' => $am->dose_timing ?: 'بعد الريق'] : null,
            'evening' => $pm ? ['slug' => $pm->slug, 'tip' => 'قبل النوم بساعتين'] : null,
            'source' => 'heuristic',
        ];
    }

    /** @return array<string, mixed> */
    public function cartOfferMatch(): array
    {
        $this->track('cart_offer_matcher');
        $lines = $this->cart->lines();
        $variantIds = $lines->pluck('variant.id')->filter();
        $offers = Variant::offers()->whereNotIn('id', $variantIds)->take(3)->get();

        return [
            'offers' => $offers->map(fn (Variant $v) => [
                'variant_id' => $v->id,
                'label' => $v->label,
                'product_slug' => $v->product?->slug,
            ])->all(),
            'source' => 'heuristic',
        ];
    }

    /** @return array<string, mixed> */
    public function waComposer(string $intent, array $context = []): array
    {
        $this->track('wa_composer');
        $body = match ($intent) {
            'order' => 'السلام عليكم، عايز أطلب: '.($context['items'] ?? '...').' — محافظة: '.($context['gov'] ?? '...'),
            'dose' => 'السلام عليكم، عندي سؤال عن جرعة '.($context['product'] ?? 'المنتج').' وحالتي: '.($context['note'] ?? ''),
            default => 'السلام عليكم، محتاج مساعدة أختار منتج مناسب لهدف: '.($context['goal'] ?? 'طاقة/هدوء'),
        };

        return ['text' => $body, 'source' => 'heuristic'];
    }

    /** @return array<string, mixed> */
    public function authenticity(Product $product): array
    {
        $this->track('authenticity_strip', ['product_id' => $product->id]);
        $strip = collect([
            $product->origin_country ? 'منشأ: '.$product->origin_country : null,
            $product->purity_note,
            $product->form_type ? 'الشكل: '.$product->form_type : null,
        ])->filter()->values()->all();

        return ['lines' => $strip, 'source' => 'catalog'];
    }

    /**
     * @param  list<int>  $productIds
     * @return array<string, mixed>
     */
    public function compareVerdict(array $productIds, ?string $goal = null): array
    {
        $this->track('compare_verdict');
        $products = Product::query()->whereIn('id', $productIds)->get();
        $dim = match ($goal) {
            'calm' => 'effect_calm',
            'libido' => 'effect_libido',
            'focus' => 'effect_focus',
            'immunity' => 'effect_immunity',
            default => 'effect_energy',
        };
        $winner = $products->sortByDesc($dim)->first();
        $ai = $this->gemini->generateJson('قارن: '.$products->pluck('name')->implode(' vs ').". هدف: {$goal}. JSON:{\"verdict\":\"...\",\"winner_slug\":\"\"}");
        if ($ai && filled($ai['verdict'] ?? null)) {
            return [
                'verdict' => (string) $ai['verdict'],
                'winner_slug' => (string) ($ai['winner_slug'] ?? $winner?->slug),
                'source' => 'gemini',
            ];
        }

        return [
            'verdict' => $winner
                ? "لو هدفك واضح على {$goal}، {$winner->name} أقوى في البيانات اللي عندنا — بس الذوق والتحمل يختلف."
                : 'اختار حسب الهدف والشكل اللي تقدر تلتزم بيه.',
            'winner_slug' => $winner?->slug,
            'source' => 'heuristic',
        ];
    }

    /** @return array<string, mixed> */
    public function reviewSummary(Product $product): array
    {
        $this->track('review_summary', ['product_id' => $product->id]);
        if (filled($product->ai_review_summary)) {
            return ['summary' => $product->ai_review_summary, 'source' => 'cached'];
        }
        $reviews = $product->approvedReviews()->limit(15)->get();
        if ($reviews->isEmpty()) {
            return ['summary' => 'لسه مفيش مراجعات كفاية — كون أول واحد يشارك تجربته.', 'source' => 'heuristic'];
        }
        $text = $reviews->map(fn (Review $r) => "{$r->rating}/5: {$r->body}")->implode("\n");
        $ai = $this->gemini->generateText("لخّص مراجعات العملاء بجملتين عامية مصرية:\n{$text}");
        if ($ai) {
            SmartInsight::remember('review_summary', Product::class, $product->id, ['summary' => $ai], 'gemini', now()->addDays(3));

            return ['summary' => $ai, 'source' => 'gemini'];
        }
        $avg = round((float) $reviews->avg('rating'), 1);

        return ['summary' => "متوسط {$avg} من {$reviews->count()} رأي — العملاء بيتحدثوا عن التجربة والالتزام بالروتين.", 'source' => 'heuristic'];
    }

    /** @return array<string, mixed> */
    public function savingsHint(Product $product): array
    {
        $this->track('savings_hint', ['product_id' => $product->id]);
        $variants = $product->activeVariants->where('is_offer', false)->sortBy('price');
        $small = $variants->first();
        $large = $variants->sortByDesc(fn (Variant $v) => $this->variantGrams($v))->first();
        if (! $small || ! $large || $small->id === $large->id) {
            return ['hint' => null, 'source' => 'heuristic'];
        }
        $gSmall = $this->variantGrams($small);
        $gLarge = $this->variantGrams($large);
        $spgSmall = $gSmall > 0 ? $small->price / $gSmall : null;
        $spgLarge = $gLarge > 0 ? $large->price / $gLarge : null;
        if ($spgSmall && $spgLarge && $spgLarge < $spgSmall) {
            $pct = (int) round((1 - $spgLarge / $spgSmall) * 100);

            return ['hint' => "العبوة الأكبر أوفر تقريبًا {$pct}% للجرام لو هتكمل شهر.", 'source' => 'heuristic'];
        }

        return ['hint' => 'قارن العروض النشطة في صفحة المنتج قبل ما تختار الحجم.', 'source' => 'heuristic'];
    }

    /** @return array<string, mixed> */
    public function faqRank(Product $product): array
    {
        $this->track('faq_ranker', ['product_id' => $product->id]);
        $questions = $product->publishedQuestions()->limit(20)->get();
        $ranked = $questions->sortByDesc(fn ($q) => mb_strlen((string) ($q->question ?? '')))->take(5)->map(fn ($q) => [
            'id' => $q->id,
            'body' => $q->question,
            'answer' => $q->answer,
        ])->values()->all();
        if ($ranked === []) {
            $usage = ProductUsage::forSlug($product->slug);

            return [
                'faqs' => [
                    ['id' => null, 'body' => 'إزاي أستخدمه؟', 'answer' => $usage['how_to_use'] ?? 'اتبع طريقة الاستخدام في صفحة المنتج.'],
                ],
                'source' => 'heuristic',
            ];
        }

        return ['faqs' => $ranked, 'source' => 'heuristic'];
    }

    /** @return array<string, mixed> */
    public function usageProgress(Product $product, int $daysDone = 0): array
    {
        $this->track('usage_progress', ['product_id' => $product->id]);
        $take = (int) ($product->take_days ?: 28);
        $rest = (int) ($product->rest_days ?: 0);
        $phase = $daysDone < $take ? 'take' : 'rest';

        return [
            'days_done' => $daysDone,
            'take_days' => $take,
            'rest_days' => $rest,
            'phase' => $phase,
            'note' => $phase === 'take'
                ? "كمل {$take} يوم قبل ما تقيّم — فاضل ".max(0, $take - $daysDone).' يوم.'
                : 'وقت راحة — ممكن تقلل الجرعة أو توقف حسب ما جسمك بيقول.',
            'source' => 'heuristic',
        ];
    }

    /** @return array<string, mixed> */
    public function goalBundles(?string $goal = null): array
    {
        $this->track('goal_bundles');
        $stack = $this->stackSuggest($goal);

        return [
            'title' => match ($goal) {
                'libido' => 'باقة حيوية',
                'calm' => 'باقة هدوء',
                default => 'باقة طاقة',
            },
            'product_slugs' => $stack['product_slugs'],
            'source' => 'heuristic',
        ];
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    protected function track(string $featureKey, array $meta = []): void
    {
        SmartFeatureStat::bump($featureKey, 'impressions');
        FeatureEvent::track('smart_'.$featureKey, $meta);
    }

    protected function variantGrams(?Variant $variant): float
    {
        if (! $variant) {
            return 0;
        }
        if (preg_match('/(\d+(?:\.\d+)?)\s*جرام/u', $variant->name, $m)) {
            return (float) $m[1];
        }

        return 0;
    }
}