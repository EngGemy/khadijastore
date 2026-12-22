<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\Variant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class QuoteBuilderPageTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guests_cannot_open_the_quote_builder(): void
    {
        $this->get('/admin/quote-builder')->assertRedirect('/admin/login');
    }

    #[Test]
    public function staff_can_open_the_quote_builder_with_dose_and_diabetes_options(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $this->seedFreshGinseng();

        $this->actingAs($user)
            ->get('/admin/quote-builder')
            ->assertOk()
            ->assertSee('عرض السعر')
            ->assertSee('ضم جدول الجرعات داخل عرض السعر')
            ->assertSee('العميل مريض سكر؟')
            ->assertSee('اختصارات الجينسنج')
            ->assertSee('فريش 100 جم');
    }

    private function seedFreshGinseng(): void
    {
        $product = Product::query()->create([
            'name' => 'جينسنج أحمر كوري فريش',
            'slug' => 'ginseng-fresh',
            'price_per_gram' => 7.5,
            'dose_grams' => 2,
            'take_days' => 5,
            'rest_days' => 2,
            'dose_timing' => 'صباحًا',
            'is_active' => true,
        ]);

        Variant::query()->create([
            'product_id' => $product->id,
            'name' => '100 جرام',
            'price' => 750,
            'is_offer' => false,
            'is_active' => true,
        ]);
    }
}
