<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Support\ArabicMoney;
use App\Support\QuoteDosePlanner;
use App\Support\QuoteStudy;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class QuoteDosePlannerTest extends TestCase
{
    #[Test]
    public function it_covers_take_and_rest_days_from_quantity(): void
    {
        $this->assertSame(12, QuoteDosePlanner::calendarDays(10, 5, 2));
        $this->assertSame(10, QuoteDosePlanner::calendarDays(10, 5, 0));
        $this->assertSame(100.0, QuoteDosePlanner::gramsFromVariant('50 جرام', 2));
    }

    #[Test]
    public function it_keeps_the_default_dose_and_adds_a_diabetes_note(): void
    {
        $product = new Product([
            'name' => 'جينسنج',
            'slug' => 'ginseng-test',
            'dose_grams' => 2,
            'take_days' => 5,
            'rest_days' => 2,
            'dose_timing' => 'مساءً',
        ]);
        $product->id = 9;

        $row = QuoteDosePlanner::row($product, 20, true);

        $fallback = QuoteDosePlanner::row(new Product([
            'name' => 'ماكا',
            'slug' => 'maca',
        ]), 30, false);
        $this->assertSame(3.0, $fallback['dose_grams']);
        $this->assertSame(10, $fallback['take_days_covered']);

        $this->assertSame(2.0, $row['dose_grams']);
        $this->assertSame(10, $row['take_days_covered']);
        $this->assertSame(12, $row['calendar_days']);
        $this->assertStringContainsString('مريض سكر', $row['note']);
        $this->assertFalse($row['missing_dose']);
    }

    #[Test]
    public function arabic_money_writes_pounds(): void
    {
        $this->assertSame('صفر جنيه', ArabicMoney::pounds(0));
        $this->assertSame('خمسة وعشرون جنيه مصري', ArabicMoney::pounds(25));
        $this->assertStringContainsString('جنيه', ArabicMoney::pounds(1499));
    }

    #[Test]
    public function study_flags_missing_price_and_diabetes(): void
    {
        $study = QuoteStudy::analyze([
            'rows' => [['name' => 'زنجبيل']],
            'doses' => [['name' => 'زنجبيل', 'missing_dose' => false, 'take_days_covered' => 20, 'external' => false]],
            'total' => 100,
            'subtotal' => 100,
            'discount' => 0,
            'margin' => 30,
            'missing_cost' => 0,
            'missing_price' => 1,
            'is_diabetic' => true,
            'include_doses' => true,
            'customer' => 'أحمد',
            'customer_phone' => '0100',
        ]);

        $this->assertFalse($study['ready']);
        $this->assertTrue(collect($study['findings'])->contains(fn ($f) => $f['title'] === 'سعر ناقص'));
        $this->assertTrue(collect($study['findings'])->contains(fn ($f) => $f['title'] === 'العميل مسجّل مريض سكر'));
    }
}
