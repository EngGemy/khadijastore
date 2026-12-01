<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];

    public const DEFAULTS = [
        'store_name' => 'سند',
        'tagline' => 'سندك لطاقتك',
        'phone' => '01005504837',
        'whatsapp' => '201005504837',
        'announcements' => "الدفع عند الاستلام\nتوصيل لحد باب بيتك في كل مصر\nاطلب سريع بضغطة",
        'free_shipping_over' => null,
        'delivery_days' => null,
        'return_days' => null,
        'return_policy' => null,
        'hero_title' => 'سندك لطاقتك',
        'hero_highlight' => 'في كل يوم',
        'hero_text' => 'اختار منتجك، شوف الفيديو بتاعه، واطلب في دقيقة. والدفع لما الطلب يوصلك لحد البيت.',
        'hero_video' => 'seed/videos/power.mp4',
        'hero_image' => 'seed/products/hero.jpg',
        'brand_video' => 'seed/videos/dori.mp4',
        'seo_description' => 'سند متجر مصري أونلاين لبيع الجذور والأعشاب والنباتات الطبيعية ومنتجات النحل. شوف فيديو كل منتج واطلب في دقيقة، الدفع عند الاستلام والتوصيل لكل محافظات مصر.',
        'seo_keywords' => 'أعشاب طبيعية, جينسنج, بروبوليس, ماكا, ماتشا, توت الجوجي, منتجات نحل, عطارة أونلاين, الدفع عند الاستلام, مصر',
        'google_site_verification' => null,
        'bing_site_verification' => null,
        'facebook' => null,
        'instagram' => null,
        'tiktok' => null,
        'meta_pixel_id' => null,
        'social_proof_enabled' => '1',
        'social_proof_interval' => '20',
        // ---- site copy ({store} = store name) ----
        'hero_badge' => 'جذور ونباتات ومنتجات نحل طبيعية',
        'trust_badges' => [
            ['icon' => 'cash', 'text' => 'الدفع عند الاستلام'],
            ['icon' => 'truck', 'text' => 'توصيل لكل مصر'],
            ['icon' => 'leaf', 'text' => 'طبيعي 100%'],
            ['icon' => 'box', 'text' => 'نضيف ومتغلف'],
        ],
        'order_steps_title' => 'تطلب في 3 خطوات',
        'order_steps' => [
            ['title' => 'اختار المنتج', 'text' => 'شوف الفيديو والصور والأسعار، واختار الحجم أو العرض المناسب.'],
            ['title' => 'اكتب بياناتك', 'text' => 'اضغط «اطلب سريع» واكتب اسمك ورقمك والمحافظة والعنوان، أو ابعتلنا واتساب.'],
            ['title' => 'استلم وادفع', 'text' => 'بنكلمك نأكد، والطلب يوصلك لحد البيت وتدفع كاش وقت الاستلام.'],
        ],
        'home_about_title' => 'متجر أعشاب وجذور طبيعية في مصر',
        'home_about_text' => '{store} متجر مصري أونلاين بيبيع جذور ونباتات ومنتجات نحل طبيعية زي {products}. بتشوف فيديو كل منتج وتطلب في دقيقة من الموقع أو من واتساب، والدفع عند الاستلام، والتوصيل لكل محافظات مصر.',
        'brand_eyebrow' => 'حكاية سند',
        'brand_title' => 'لكل حد كان سندك',
        'brand_text' => 'إيده كانت سندك وإنت صغير.. النهارده دورك. منتجات طبيعية تهاديها لأهلك وحبايبك.',
        'about_intro' => '{store} متجر مصري أونلاين بيبيع الجذور والأعشاب والنباتات الطبيعية ومنتجات النحل، وبيوصّل لكل محافظات مصر لحد باب البيت والدفع عند الاستلام.',
        'about_text' => 'بنختار المنتجات بعناية ونغلفها نضيف، وكل منتج ليه صفحة فيها فيديو وصور وأسعار واضحة وطريقة الاستخدام. تقدر تطلب في دقيقة من الموقع أو من واتساب، وفريقنا بيكلمك يأكد الطلب قبل ما يطلع.',
        'about_facts' => [
            ['label' => 'الدفع', 'value' => 'عند الاستلام (كاش) بدون أي دفع مقدم، بالجنيه المصري'],
            ['label' => 'التوصيل', 'value' => 'لكل محافظات مصر لحد باب البيت'],
            ['label' => 'التأكيد', 'value' => 'فريق المتجر بيتصل يأكد الطلب قبل الشحن'],
            ['label' => 'النشاط', 'value' => 'متجر مصري أونلاين للجذور والأعشاب والنباتات الطبيعية ومنتجات النحل'],
            ['label' => 'اللغة', 'value' => 'العربية (اللهجة المصرية)'],
        ],
        'footer_text' => 'منتجات طبيعية مختارة بعناية ومتغلفة نضيف. الدفع عند الاستلام والتوصيل لكل مصر.',
        'disclaimer' => 'المعلومات في الموقع للتوعية فقط وليست بديلًا لاستشارة الطبيب أو الصيدلي.',
        // ---- page titles for Google ({store} = store name) ----
        'seo_title_home' => '{store} | أعشاب وجذور طبيعية ومنتجات نحل بالدفع عند الاستلام',
        'seo_title_shop' => 'كل المنتجات — أعشاب وجذور ومنتجات نحل طبيعية | {store}',
        'seo_title_offers' => 'عروض وخصومات على الأعشاب والجذور الطبيعية | {store}',
        'seo_title_about' => 'من نحن — {store} متجر أعشاب وجذور طبيعية في مصر',
        'seo_title_contact' => 'تواصل معانا والأسئلة الشائعة | {store}',
        'seo_product_suffix' => 'اطلب أونلاين بالدفع عند الاستلام',
        'faq' => "الدفع إزاي؟|كاش لما الطلب يوصلك، مفيش أي دفع مقدم.\nبتوصلوا فين؟|لكل محافظات مصر لحد باب البيت.\nينفع أطلب أكتر من منتج؟|أيوه، ضيف كل اللي عايزه في السلة واطلب مرة واحدة.\nالتوصيل بياخد قد إيه؟|حسب المحافظة، وبنكلمك نأكد قبل ما الطلب يطلع.",
    ];

    public static function all_(): array
    {
        // Only DB values are cached; defaults are merged on read so new defaults appear without a cache flush.
        return array_merge(self::DEFAULTS, Cache::rememberForever('settings', fn () => static::query()->pluck('value', 'key')->all()));
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::all_()[$key] ?? $default;
    }

    public static function put(array $values): void
    {
        foreach ($values as $k => $v) {
            static::updateOrCreate(['key' => $k], ['value' => is_array($v) ? json_encode($v) : $v]);
        }
        Cache::forget('settings');
    }
}
