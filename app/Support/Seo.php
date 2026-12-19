<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Governorate;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * Structured data (schema.org JSON-LD) for search engines and AI answer engines.
 * Everything is built from live store data, nothing is hard-coded per product.
 */
class Seo
{
    public const CONTEXT = 'https://schema.org';

    public static function script(array $data): HtmlString
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);

        return new HtmlString('<script type="application/ld+json">'.$json.'</script>');
    }

    /** Plain single-line text, safe for meta tags and JSON-LD (word-boundary truncate). */
    public static function plain(?string $text, int $limit = 160): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)) ?? '');

        return title_limit($text, $limit);
    }

    public static function orgId(): string
    {
        return url('/').'/#organization';
    }

    /** International phone number (E.164) built from the WhatsApp setting. */
    public static function phone(): ?string
    {
        $digits = preg_replace('/\D/', '', (string) setting('whatsapp'));

        return $digits ? '+'.$digits : null;
    }

    /** Organization + WebSite, emitted on every page. */
    public static function site(): array
    {
        $logo = [
            '@type' => 'ImageObject',
            'url' => asset('icons/icon-512.png'),
            'width' => 512,
            'height' => 512,
        ];

        $sameAs = collect(['facebook', 'instagram', 'tiktok'])->map(fn ($k) => setting($k))->filter()->values()->all();

        $org = array_filter([
            '@type' => ['OnlineStore', 'Organization'],
            '@id' => self::orgId(),
            'name' => setting('store_name'),
            'alternateName' => ['Sanad', 'سند ستور'],
            'slogan' => setting('tagline'),
            'url' => url('/'),
            'logo' => $logo,
            'image' => asset('seed/products/hero.jpg'),
            'description' => self::plain(seo_text('seo_description'), 300),
            'telephone' => self::phone(),
            'areaServed' => ['@type' => 'Country', 'name' => 'مصر', 'alternateName' => 'Egypt', 'identifier' => 'EG'],
            'address' => ['@type' => 'PostalAddress', 'addressCountry' => 'EG'],
            'currenciesAccepted' => currency_code(),
            'paymentAccepted' => 'الدفع عند الاستلام (Cash on Delivery)',
            'knowsLanguage' => 'ar',
            'knowsAbout' => Category::active()->pluck('name')->all(),
            'contactPoint' => [[
                '@type' => 'ContactPoint',
                'telephone' => self::phone(),
                'contactType' => 'customer service',
                'areaServed' => 'EG',
                'availableLanguage' => ['ar'],
            ]],
            'hasMerchantReturnPolicy' => self::returnPolicy(),
            'sameAs' => $sameAs ?: null,
        ]);

        $site = [
            '@type' => 'WebSite',
            '@id' => url('/').'/#website',
            'url' => url('/'),
            'name' => setting('store_name'),
            'description' => self::plain(seo_text('seo_description'), 200),
            'inLanguage' => 'ar-EG',
            'publisher' => ['@id' => self::orgId()],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('shop').'?q={search_term_string}'],
                'query-input' => 'required name=search_term_string',
            ],
        ];

        return ['@context' => self::CONTEXT, '@graph' => [$org, $site]];
    }

    /** @param array<int, array{0: string, 1: string}> $items [[name, url], ...] */
    public static function breadcrumbs(array $items): array
    {
        return [
            '@context' => self::CONTEXT,
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($items)->values()->map(fn ($i, $n) => [
                '@type' => 'ListItem',
                'position' => $n + 1,
                'name' => $i[0],
                'item' => $i[1],
            ])->all(),
        ];
    }

    public static function itemList(iterable $products, string $name): array
    {
        $items = collect($products)->values()->map(fn (Product $p, $n) => [
            '@type' => 'ListItem',
            'position' => $n + 1,
            'url' => route('product', $p),
            'name' => $p->name,
            'image' => abs_url($p->cover),
        ])->all();

        return ['@context' => self::CONTEXT, '@type' => 'ItemList', 'name' => $name, 'numberOfItems' => count($items), 'itemListElement' => $items];
    }

    /** @param Collection<int, array{q: string, a: string}> $faq */
    public static function faq(Collection $faq): ?array
    {
        if ($faq->isEmpty()) {
            return null;
        }

        return [
            '@context' => self::CONTEXT,
            '@type' => 'FAQPage',
            'inLanguage' => 'ar-EG',
            'mainEntity' => $faq->map(fn ($f) => [
                '@type' => 'Question',
                'name' => $f['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
            ])->values()->all(),
        ];
    }

    /**
     * The store's key facts, in one place, so the About page, llms.txt and the FAQ never contradict each other.
     *
     * @return array<int, array{0: string, 1: string}> [[label, value], ...]
     */
    public static function facts(): array
    {
        $fees = once(fn () => Governorate::active()->get()->pluck('shipping_fee'));
        $days = self::deliveryDays();
        $returnDays = (int) setting('return_days');

        $shipping = match (true) {
            $fees->isEmpty() => null,
            (int) $fees->max() === 0 => 'مجاني لكل المحافظات',
            (int) $fees->min() === (int) $fees->max() => egp((int) $fees->max()).' لأي محافظة',
            default => 'من '.egp((int) $fees->min()).' إلى '.egp((int) $fees->max()).' حسب المحافظة',
        };
        if ($shipping && ($min = setting('free_shipping_over')) && (int) $fees->max() > 0) {
            $shipping .= '، ومجاني للطلبات فوق '.egp((int) shop_amount((int) $min));
        }

        $store = (string) setting('store_name');
        $written = collect(setting_list('about_facts'))
            ->map(fn ($f) => [trim($f['label'] ?? ''), trim(str_replace('{store}', $store, $f['value'] ?? ''))])
            ->filter(fn ($f) => $f[0] !== '' && $f[1] !== '')->values()->all();

        return array_values(array_filter([
            ...$written,
            $shipping ? ['مصاريف الشحن', $shipping] : null,
            $days ? ['مدة التوصيل', $days[0] === $days[1] ? "{$days[0]} يوم" : "من {$days[0]} إلى {$days[1]} أيام"] : null,
            $returnDays > 0 ? ['الاسترجاع', "خلال {$returnDays} يوم".(setting('return_policy') ? ' — '.self::plain(setting('return_policy'), 200) : '')] : null,
            ['طرق الطلب', 'من الموقع («اطلب سريع» أو السلة)، أو واتساب، أو اتصال على '.setting('phone')],
        ]));
    }

    /** "2-4" / "3" (dashboard setting) as [min, max] days, or null if not set. */
    public static function deliveryDays(): ?array
    {
        preg_match_all('/\d+/', strtr((string) setting('delivery_days'), '٠١٢٣٤٥٦٧٨٩', '0123456789'), $m);
        $n = array_map('intval', $m[0]);

        return $n ? [min($n), max($n)] : null;
    }

    /** Shipping inside Egypt, built from the governorates table (the highest fee, so the price is never understated). */
    public static function shippingDetails(bool $free = false): ?array
    {
        $fees = once(fn () => Governorate::active()->get()->pluck('shipping_fee'));
        if ($fees->isEmpty()) {
            return null;
        }

        $days = self::deliveryDays();

        return array_filter([
            '@type' => 'OfferShippingDetails',
            'shippingRate' => ['@type' => 'MonetaryAmount', 'value' => $free ? 0 : (int) $fees->max(), 'currency' => currency_code()],
            'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'EG'],
            'deliveryTime' => $days ? [
                '@type' => 'ShippingDeliveryTime',
                'handlingTime' => ['@type' => 'QuantitativeValue', 'minValue' => 0, 'maxValue' => 1, 'unitCode' => 'DAY'],
                'transitTime' => ['@type' => 'QuantitativeValue', 'minValue' => $days[0], 'maxValue' => $days[1], 'unitCode' => 'DAY'],
            ] : null,
        ]);
    }

    /** Only emitted when the store has actually set a return window in the dashboard. */
    public static function returnPolicy(): ?array
    {
        $days = (int) setting('return_days');
        if ($days <= 0) {
            return null;
        }

        return array_filter([
            '@type' => 'MerchantReturnPolicy',
            'applicableCountry' => 'EG',
            'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
            'merchantReturnDays' => $days,
            'description' => self::plain(setting('return_policy'), 300) ?: null,
        ]);
    }

    public static function product(Product $p, Collection $reviews): array
    {
        $url = route('product', $p);
        $returns = self::returnPolicy();
        $images = $p->images->map(fn ($i) => abs_url($i->url))->filter()->values()->all() ?: [abs_url($p->cover)];

        $priced = $p->activeVariants->filter(fn ($v) => $v->price !== null)->values();
        $offerOf = fn ($v) => array_filter([
            '@type' => 'Offer',
            'name' => $v->name.($v->note ? ' — '.$v->note : ''),
            'sku' => 'sanad-'.$v->id,
            'url' => $url,
            'price' => (string) $v->price,
            'priceCurrency' => currency_code(),
            'availability' => 'https://schema.org/InStock',
            'itemCondition' => 'https://schema.org/NewCondition',
            'priceValidUntil' => $v->is_offer && $v->offer_ends_at ? $v->offer_ends_at->toDateString() : null,
            'acceptedPaymentMethod' => 'http://purl.org/goodrelations/v1#COD',
            'shippingDetails' => self::shippingDetails((bool) $v->free_shipping),
            'hasMerchantReturnPolicy' => $returns,
            'seller' => ['@id' => self::orgId()],
        ]);

        $offers = null;
        if ($priced->count() === 1) {
            $offers = $offerOf($priced->first());
        } elseif ($priced->count() > 1) {
            $offers = [
                '@type' => 'AggregateOffer',
                'priceCurrency' => currency_code(),
                'lowPrice' => (string) $priced->min('price'),
                'highPrice' => (string) $priced->max('price'),
                'offerCount' => $priced->count(),
                'offers' => $priced->map($offerOf)->all(),
            ];
        }

        $data = array_filter([
            '@context' => self::CONTEXT,
            '@type' => 'Product',
            '@id' => $url.'#product',
            'name' => $p->name,
            'alternateName' => $p->subtitle ?: null,
            'url' => $url,
            'description' => self::plain(
                ReethaCopy::isProduct($p)
                    ? ReethaCopy::description()
                    : ($p->description ?: ($p->subtitle ?: $p->name)),
                400
            ),
            'image' => $images,
            'sku' => 'sanad-p'.$p->id,
            'category' => $p->category?->name,
            'brand' => ['@type' => 'Brand', 'name' => setting('store_name')],
            'inLanguage' => 'ar-EG',
            'offers' => $offers,
        ]);

        if ($reviews->isNotEmpty()) {
            $data['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => (string) round($reviews->avg('rating'), 1),
                'reviewCount' => $reviews->count(),
                'bestRating' => '5',
                'worstRating' => '1',
            ];
            $data['review'] = $reviews->take(10)->map(fn ($r) => array_filter([
                '@type' => 'Review',
                'author' => ['@type' => 'Person', 'name' => $r->name],
                'datePublished' => $r->created_at?->toDateString(),
                'reviewBody' => self::plain($r->body, 500) ?: null,
                'reviewRating' => ['@type' => 'Rating', 'ratingValue' => (string) $r->rating, 'bestRating' => '5', 'worstRating' => '1'],
            ]))->values()->all();
        }

        return $data;
    }

    public static function video(Product $p): ?array
    {
        if (! $p->video) {
            return null;
        }

        return [
            '@context' => self::CONTEXT,
            '@type' => 'VideoObject',
            'name' => $p->name.' — فيديو المنتج',
            'description' => self::plain($p->description ?: $p->subtitle ?: $p->name, 200),
            'thumbnailUrl' => [abs_url($p->poster_url)],
            'contentUrl' => abs_url($p->video_url),
            'uploadDate' => ($p->updated_at ?? now())->toIso8601String(),
            'inLanguage' => 'ar',
            'publisher' => ['@id' => self::orgId()],
        ];
    }

    /**
     * Honest, data-driven Q&A for a product page (also feeds FAQPage schema).
     * No medical claims: the answers only restate what the store actually knows.
     *
     * @return Collection<int, array{q: string, a: string}>
     */
    public static function productFaq(Product $p): Collection
    {
        $name = $p->name;
        $variants = $p->activeVariants;
        $priced = $variants->filter(fn ($v) => $v->price !== null);
        $faq = collect();

        if ($priced->isNotEmpty()) {
            $list = $priced->map(fn ($v) => $v->name.': '.egp($v->price))->implode('، ');
            $faq->push(['q' => "سعر {$name} كام؟", 'a' => "{$name} متاح بالأسعار دي: {$list}. السعر النهائي بيظهر قبل تأكيد الطلب، ومصاريف الشحن بتتحسب حسب المحافظة."]);
        } elseif ($variants->isNotEmpty()) {
            $faq->push(['q' => "سعر {$name} كام؟", 'a' => 'اسأل عن السعر الحالي على واتساب '.setting('phone').' وهنرد عليك فورًا.']);
        }

        $faq->push(['q' => "ينفع أدفع عند الاستلام لما أطلب {$name}؟", 'a' => 'أيوه، الدفع عند الاستلام كاش لما الطلب يوصلك، ومفيش أي دفع مقدم.']);
        $days = self::deliveryDays();
        $faq->push(['q' => "بتوصلوا {$name} لحد فين؟", 'a' => 'التوصيل لكل محافظات مصر لحد باب البيت.'
            .($days ? ' الطلب بيوصل عادةً خلال '.($days[0] === $days[1] ? "{$days[0]} يوم" : "{$days[0]} إلى {$days[1]} أيام").'.' : ' مدة التوصيل بتختلف حسب المحافظة.')
            .' ومصاريف الشحن بتظهر لك وانت بتكمل الطلب.']);

        if ($p->how_to_use) {
            $faq->push(['q' => "إزاي أستخدم {$name}؟", 'a' => self::plain($p->how_to_use, 400)]);
        }

        $faq->push(['q' => "إزاي أطلب {$name}؟", 'a' => 'اضغط «اطلب سريع» واكتب اسمك ورقمك وعنوانك، أو أضفه للسلة، أو ابعتلنا على واتساب '.setting('phone').'. وبنكلمك نأكد الطلب قبل ما يطلع.']);

        return $faq;
    }

    /** HowTo schema from product usage steps (GEO + rich results). */
    public static function howTo(Product $p, ?string $intro, array $steps): ?array
    {
        $steps = array_values(array_filter(array_map('trim', $steps)));
        if ($steps === []) {
            return null;
        }

        return [
            '@context' => self::CONTEXT,
            '@type' => 'HowTo',
            'name' => 'طريقة استخدام '.$p->name,
            'description' => self::plain($intro ?: ('خطوات استخدام '.$p->name), 300),
            'inLanguage' => 'ar-EG',
            'totalTime' => 'PT15M',
            'step' => collect($steps)->values()->map(fn ($text, $i) => [
                '@type' => 'HowToStep',
                'position' => $i + 1,
                'name' => 'خطوة '.($i + 1),
                'text' => self::plain($text, 400),
            ])->all(),
        ];
    }

    /** @param list<string> $cssSelectors */
    public static function speakable(array $cssSelectors): array
    {
        return [
            '@type' => 'SpeakableSpecification',
            'cssSelector' => array_values($cssSelectors),
        ];
    }

    /** Direct Q&A block for answer engines. */
    public static function answerBox(string $question, string $answer, string $url): array
    {
        return [
            '@context' => self::CONTEXT,
            '@type' => 'QAPage',
            'mainEntity' => [
                '@type' => 'Question',
                'name' => self::plain($question, 120),
                'text' => self::plain($question, 120),
                'answerCount' => 1,
                'url' => $url,
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => self::plain($answer, 500),
                    'url' => $url,
                    'inLanguage' => 'ar-EG',
                    'author' => ['@id' => self::orgId()],
                ],
            ],
        ];
    }

    /** Short GEO answer for a product page. */
    public static function productGeoAnswer(Product $p): ?string
    {
        if (ReethaCopy::isProduct($p)) {
            return self::plain(ReethaCopy::geoAnswer(), 280);
        }

        $bits = array_filter([
            $p->name,
            $p->subtitle ? '— '.$p->subtitle : null,
            $p->origin_country ? 'المنشأ: '.$p->origin_country.'.' : null,
            $p->form_type ? 'الشكل: '.$p->form_type.'.' : null,
        ]);
        $text = trim(implode(' ', $bits));
        $desc = self::plain($p->description, 140);
        if ($desc) {
            $text = trim($text.'. '.$desc);
        }
        $text = self::plain($text, 280);

        return $text !== '' ? $text : null;
    }
}
