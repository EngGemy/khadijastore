<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Services\GeminiProductDoseWriter;
use App\Support\GeminiClient;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GeminiProductDoseWriterTest extends TestCase
{
    #[Test]
    public function fallback_covers_ginseng_and_skips_external_or_piece_products(): void
    {
        $writer = new GeminiProductDoseWriter(new GeminiClient);

        $ginseng = $writer->fallback(new Product(['slug' => 'ginseng-fresh', 'name' => 'جينسنج أحمر كوري فريش']));
        $this->assertSame(2.5, $ginseng['dose_grams']);
        $this->assertSame(5, $ginseng['take_days']);
        $this->assertSame('صباحًا', $ginseng['dose_timing']);

        $reetha = $writer->fallback(new Product(['slug' => 'alryta-alhndyh', 'name' => 'الريتا الهنديه']));
        $this->assertNull($reetha['dose_grams']);

        $stone = $writer->fallback(new Product(['slug' => 'hell-stone-red', 'name' => 'حجر جهنم أحمر']));
        $this->assertNull($stone['dose_grams']);
    }

    #[Test]
    public function normalize_clamps_out_of_range_gemini_values(): void
    {
        $writer = new GeminiProductDoseWriter(new GeminiClient);
        $product = new Product(['slug' => 'maca', 'name' => 'ماكا']);

        $row = $writer->normalize($product, [
            'dose_grams' => 90,
            'take_days' => 80,
            'rest_days' => 40,
            'dose_timing' => 'بعد الجيم',
        ]);

        $this->assertSame(3.0, $row['dose_grams']);
        $this->assertSame(14, $row['take_days']);
        $this->assertSame(14, $row['rest_days']);
        $this->assertSame('صباحًا', $row['dose_timing']);
    }
}
