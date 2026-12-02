<?php

namespace Tests\Unit;

use App\Services\GeminiUsageCoach;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GeminiUsageCoachTest extends TestCase
{
    #[Test]
    public function it_builds_doses_and_blends_without_api_key(): void
    {
        config(['services.gemini.api_key' => null]);

        $plan = (new GeminiUsageCoach)->compose([
            'customer_name' => 'أحمد',
            'goals' => ['hardness', 'immunity'],
            'erection' => 'sometimes',
            'activity' => 'weekly',
            'age_range' => '35_45',
            'medications' => ['none'],
            'taste' => 'honey',
            'competitor' => 'tried_bad',
            'start' => '2026-12-02',
            'items' => [
                ['name' => 'جينسنج بودر بيور', 'variant' => '50 جرام', 'grams' => 50],
                ['name' => 'تونكات علي', 'variant' => '50 جرام', 'grams' => 50],
            ],
        ]);

        $this->assertSame('fallback', $plan['source']);
        $this->assertCount(2, $plan['product_doses']);
        $this->assertNotEmpty($plan['blends']);
        $this->assertNotEmpty($plan['competitor_reply']);
        $this->assertGreaterThan(0, $plan['dose_grams']);
        $this->assertGreaterThanOrEqual(5, count($plan['sexual_benefits']));
        $this->assertNotEmpty($plan['expected_effects']);
        $this->assertNotEmpty($plan['preparation_by_product']);
        $this->assertGreaterThanOrEqual(6, count($plan['preparation_by_product'][0]['methods']));
    }
}
