<?php

namespace Tests\Unit;

use App\Services\AutoPairOffer;
use PHPUnit\Framework\TestCase;

class AutoPairOfferTest extends TestCase
{
    public function test_discounted_price_applies_ten_percent(): void
    {
        $svc = new AutoPairOffer;

        $this->assertSame(900, $svc->discountedPrice(1000, 10));
        $this->assertSame(450, $svc->discountedPrice(500, 10));
        $this->assertSame(1000, $svc->discountedPrice(1000, 0));
    }
}
