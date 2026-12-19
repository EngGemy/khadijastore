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
        'tagline' => 'خبرة ٥٠ عامًا في الأعشاب',
        'phone' => '01005504837',
        'whatsapp' => '201005504837',
        'announcements' => "خبرة ٥٠ عامًا في الأعشاب والطب البديل\nمن أفضل مستوردي الأعشاب في مصر والعالم العربي\nالدفع عند الاستلام · توصيل لكل مصر",
        'free_shipping_over' => null,
        'store_currency' => 'LYD',
        'fx_auto' => '1',
        'fx_lyd_per_egp' => '0.120684',
        'fx_usd_egp' => '54.145128',
        'fx_usd_lyd' => '6.534457',
        'fx_updated_at' => null,
        'auto_pair_offer_enabled' => '1',
        'auto_pair_offer_discount' => '10',
        'auto_pair_offer_limit' => '2',
        'delivery_days' => null,
        'return_days' => null,
        'return_policy' => null,
        'hero_title' => 'من أفضل مستوردي الأعشاب',
        'hero_highlight' => 'في مصر والعالم العربي',
        'hero_text' => 'خبرة نصف قرن في الأعشاب والطب البديل. اختار منتجك، شوف الفيديو، واطلب في دقيقة — والدفع لما الطلب يوصلك.',
        'hero_video' => 'seed/videos/power.mp4',
        'hero_image' => 'seed/products/hero.jpg',
        'brand_video' => 'seed/videos/dori.mp4',
        'seo_description' => 'سند متجر مصري للأعشاب والجذور الطبيعية بخبرة ٥٠ عامًا، ومن أفضل المستوردين في مصر والعالم العربي. شوف فيديو كل منتج واطلب في دقيقة، الدفع عند الاستلام والتوصيل لكل مصر.',
        'seo_keywords' => 'أعشاب طبيعية, جينسنج, ماكا, ماتشا, توت الجوجي, تونكات, عطارة أونلاين, مستورد أعشاب, طب بديل, الدفع عند الاستلام, مصر',
        'google_site_verification' => null,
        'bing_site_verification' => null,
        'facebook' => null,
        'instagram' => null,
        'tiktok' => null,
        'meta_pixel_id' => null,
        'social_proof_enabled' => '1',
        'social_proof_interval' => '20',
        'visit_counter_enabled' => '1',
        'visit_counter_base' => '87500',
        'visit_counter_real' => '0',

        // ---- site copy ({store} = store name) ----
        'hero_badge' => 'خبرة ٥٠ عامًا في الأعشاب والطب البديل',
        'trust_badges' => [
            ['icon' => 'leaf', 'text' => 'خبرة ٥٠ عامًا'],
            ['icon' => 'cash', 'text' => 'الدفع عند الاستلام'],
            ['icon' => 'truck', 'text' => 'توصيل لكل مصر'],
            ['icon' => 'box', 'text' => 'من أفضل المستوردين'],
        ],
        'order_steps_title' => 'تطلب في 3 خطوات',
        'order_steps' => [
            ['title' => 'اختار المنتج', 'text' => 'شوف الفيديو والصور والأسعار، واختار الحجم أو العرض المناسب.'],
            ['title' => 'اكتب بياناتك', 'text' => 'اضغط «اطلب سريع» واكتب اسمك ورقمك والمحافظة والعنوان، أو ابعتلنا واتساب.'],
            ['title' => 'استلم وادفع', 'text' => 'بنكلمك نأكد، والطلب يوصلك لحد البيت وتدفع كاش وقت الاستلام.'],
        ],
        'home_about_title' => 'خبرة ٥٠ عامًا في الأعشاب والطب البديل',
        'home_about_text' => '{store} من أفضل مستوردي الأعشاب والجذور الطبيعية في مصر والعالم العربي. خبرة امتدت نصف قرن في اختيار الخامات الأصيلة زي {products}. بتشوف فيديو كل منتج وتطلب في دقيقة، والدفع عند الاستلام والتوصيل لكل مصر.',
        'brand_eyebrow' => 'حكاية سند',
        'brand_title' => 'لكل حد كان سندك',
        'brand_text' => 'إيده كانت سندك وإنت صغير.. النهارده دورك. منتجات طبيعية تهاديها لأهلك وحبايبك.',
        'about_intro' => '{store} بيت إرث في الأعشاب والطب البديل بخبرة ٥٠ عامًا، ومن أفضل مستوردي الجذور والنباتات الطبيعية في مصر والعالم العربي. بنوصّل لكل محافظات مصر لحد باب البيت والدفع عند الاستلام.',
        'about_text' => 'بنختار كل شحنة بعين خبير عطّار، ونغلفها نضيف، وكل منتج ليه صفحة فيها فيديو وصور وأسعار واضحة وطريقة الاستخدام. تقدر تطلب في دقيقة من الموقع أو من واتساب، وفريقنا بيكلمك يأكد الطلب قبل ما يطلع.',
        'about_facts' => [
            ['label' => 'الخبرة', 'value' => '٥٠ عامًا في الأعشاب والطب البديل'],
            ['label' => 'الاستيراد', 'value' => 'من أفضل مستوردي الأعشاب في مصر والعالم العربي'],
            ['label' => 'الدفع', 'value' => 'عند الاستلام (كاش) بدون أي دفع مقدم، بالجنيه المصري'],
            ['label' => 'التوصيل', 'value' => 'لكل محافظات مصر لحد باب البيت'],
            ['label' => 'التأكيد', 'value' => 'فريق المتجر بيتصل يأكد الطلب قبل الشحن'],
            ['label' => 'النشاط', 'value' => 'متجر مصري أونلاين للجذور والأعشاب والنباتات الطبيعية'],
            ['label' => 'اللغة', 'value' => 'العربية (اللهجة المصرية)'],
        ],
        'footer_text' => 'خبرة ٥٠ عامًا في الأعشاب والطب البديل — من أفضل المستوردين في مصر والعالم العربي. الدفع عند الاستلام والتوصيل لكل مصر.',
        'disclaimer' => 'المعلومات في الموقع للتوعية فقط وليست بديلًا لاستشارة الطبيب أو الصيدلي.',
        // ---- page titles for Google ({store} = store name) ----
        'seo_title_home' => '{store} | خبرة ٥٠ عامًا · أعشاب وجذور طبيعية',
        'seo_title_shop' => 'كل المنتجات — أعشاب وجذور طبيعية | {store}',
        'seo_title_offers' => 'عروض وخصومات على الأعشاب والجذور الطبيعية | {store}',
        'seo_title_about' => 'من نحن — {store} خبرة ٥٠ عامًا في الأعشاب والطب البديل',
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
