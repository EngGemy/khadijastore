<?php

namespace Tests\Unit;

use App\Services\UsageScheduleBuilder;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UsageScheduleBuilderTest extends TestCase
{
    #[Test]
    public function it_splits_grams_across_take_and_rest_days(): void
    {
        $schedule = (new UsageScheduleBuilder)->build(
            totalGrams: 10,
            doseGrams: 2,
            takeDays: 3,
            restDays: 2,
            startDate: Carbon::parse('2026-12-02'),
            timing: 'مساءً',
        );

        $this->assertSame(5, $schedule['total_take_days']);
        $this->assertSame(2, $schedule['total_rest_days']);
        $this->assertSame('2026-12-02', $schedule['start_date']);
        $this->assertSame('take', $schedule['days'][0]['type']);
        $this->assertSame(2.0, $schedule['days'][0]['dose']);
        $this->assertSame('rest', $schedule['days'][3]['type']);
        $this->assertSame('rest', $schedule['days'][4]['type']);
        $this->assertSame('take', $schedule['days'][5]['type']);
        $this->assertEqualsWithDelta(10.0, collect($schedule['days'])->sum(fn ($d) => $d['dose'] ?? 0), 0.01);
    }

    #[Test]
    public function it_parses_grams_from_variant_labels(): void
    {
        $this->assertSame(50.0, UsageScheduleBuilder::parseGrams('50 جرام'));
        $this->assertSame(100.0, UsageScheduleBuilder::parseGrams('50 جرام', 2));
        $this->assertSame(1000.0, UsageScheduleBuilder::parseGrams('1 كيلو'));
        $this->assertNull(UsageScheduleBuilder::parseGrams('عرض القوة'));
    }
}
