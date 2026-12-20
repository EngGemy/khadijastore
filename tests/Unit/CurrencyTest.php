<?php

namespace Tests\Unit;

use App\Models\Setting;
use App\Support\Currency;
use Tests\TestCase;

class CurrencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Currency::useSourcePrices(false);
        Currency::forceCountry(null);
        Currency::forceCurrency(null);
        Setting::put([
            'store_currency' => 'LYD',
            'fx_auto' => '0',
            'fx_lyd_per_egp' => '0.12',
            'fx_usd_egp' => '50',
            'fx_usd_lyd' => '6',
        ]);
    }

    public function test_egypt_keeps_pounds_even_when_libya_pricing_is_on(): void
    {
        Currency::forceCountry('EG');

        $this->assertFalse(Currency::converting());
        $this->assertSame('EGP', Currency::displayCode());
        $this->assertSame(1000, Currency::convert(1000));
        $this->assertSame('1,000 ج', money(1000));
    }

    public function test_libya_converts_source_pounds_to_dinars(): void
    {
        Currency::forceCountry('LY');

        $this->assertTrue(Currency::converting());
        $this->assertSame(120, Currency::convert(1000));
        $this->assertSame('120 د.ل', Currency::format(120, 'LYD'));
        $this->assertSame('120 د.ل', money(120));
    }

    public function test_admin_source_mode_keeps_catalog_pounds(): void
    {
        Currency::forceCountry('LY');
        Currency::useSourcePrices(true);

        $this->assertFalse(Currency::converting());
        $this->assertSame(1000, Currency::convert(1000));
        $this->assertSame('1,000 ج', money(1000));
    }

    public function test_manual_rate_is_used_when_auto_is_off(): void
    {
        Currency::forceCountry('LY');
        Setting::put(['fx_lyd_per_egp' => '0.2']);

        $this->assertEqualsWithDelta(0.2, Currency::rate(), 0.0001);
        $this->assertSame(200, Currency::convert(1000));
    }

    public function test_explicit_pound_choice_overrides_libya(): void
    {
        Currency::forceCountry('LY');
        Currency::forceCurrency('EGP');

        $this->assertFalse(Currency::converting());
        $this->assertSame(1000, Currency::convert(1000));
    }

    public function test_egypt_ignores_a_libyan_dinar_choice(): void
    {
        Currency::forceCountry('EG');
        Currency::forceCurrency('LYD');

        $this->assertFalse(Currency::converting());
        $this->assertSame('EGP', Currency::displayCode());
        $this->assertSame('1,000 ج', money(1000));
    }
}
