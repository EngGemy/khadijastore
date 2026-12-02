<?php

namespace Tests\Unit;

use App\Support\OfferIngredientsParser;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OfferIngredientsParserTest extends TestCase
{
    #[Test]
    public function it_parses_groom_box_ingredients(): void
    {
        $note = '200 جرام جينسنج أحمر كوري ١٢ سنة + 100 جرام ماكا سودا + 50 جرام تونكات + 50 جرام عشبة العنزة + 100 جرام بربارين + هدية: 20 جرام شاي أزرق';

        $parts = OfferIngredientsParser::parse($note);

        $this->assertCount(6, $parts);
        $this->assertSame('جينسنج أحمر كوري 12 سنة', $parts[0]['name']);
        $this->assertSame(200.0, $parts[0]['grams']);
        $this->assertFalse($parts[0]['gift']);
        $this->assertSame('شاي أزرق', $parts[5]['name']);
        $this->assertSame(20.0, $parts[5]['grams']);
        $this->assertTrue($parts[5]['gift']);
        $this->assertTrue(OfferIngredientsParser::looksLikeOfferBundle($note, true));
    }
}
