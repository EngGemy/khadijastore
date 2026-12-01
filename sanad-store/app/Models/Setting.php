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
        'hero_title' => 'سندك لطاقتك',
        'hero_highlight' => 'في كل يوم',
        'hero_text' => 'اختار منتجك، شوف الفيديو بتاعه، واطلب في دقيقة. والدفع لما الطلب يوصلك لحد البيت.',
        'hero_video' => 'seed/videos/power.mp4',
        'hero_image' => 'seed/products/hero.jpg',
        'brand_video' => 'seed/videos/dori.mp4',
        'facebook' => null,
        'instagram' => null,
        'tiktok' => null,
        'meta_pixel_id' => null,
        'faq' => "الدفع إزاي؟|كاش لما الطلب يوصلك، مفيش أي دفع مقدم.\nبتوصلوا فين؟|لكل محافظات مصر لحد باب البيت.\nينفع أطلب أكتر من منتج؟|أيوه، ضيف كل اللي عايزه في السلة واطلب مرة واحدة.\nالتوصيل بياخد قد إيه؟|حسب المحافظة، وبنكلمك نأكد قبل ما الطلب يطلع.",
    ];

    public static function all_(): array
    {
        return Cache::rememberForever('settings', function () {
            return array_merge(self::DEFAULTS, static::query()->pluck('value', 'key')->all());
        });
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
