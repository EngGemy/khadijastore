<?php

namespace Tests\Feature;

use App\Filament\Pages\QuoteBuilder;
use App\Filament\Resources\OrderResource\Pages\CreateOrder;
use App\Models\Product;
use App\Models\User;
use App\Models\Variant;
use App\Support\GinsengQuickPicks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GinsengQuickPicksTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function quote_shortcut_adds_fresh_ginseng_with_dose_defaults(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $this->seedFreshGinseng();

        $fresh = collect(GinsengQuickPicks::quoteButtons())->firstWhere('label', 'فريش 100 جم');
        $this->assertNotNull($fresh);

        Livewire::actingAs($user)
            ->test(QuoteBuilder::class)
            ->call('addQuoteQuick', $fresh['key'], $fresh['qty'])
            ->assertSee('جدول الجرعات')
            ->assertSee('جينسنج أحمر كوري فريش')
            ->assertSee('2 جرام يوميًا');
    }

    #[Test]
    public function order_shortcut_fills_the_blank_item(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $this->seedFreshGinseng();

        $fresh = collect(GinsengQuickPicks::orderButtons())->firstWhere('label', 'فريش 100 جم');
        $this->assertNotNull($fresh);

        Livewire::actingAs($user)
            ->test(CreateOrder::class)
            ->assertSee('اختصارات الجينسنج')
            ->call('addGinsengQuick', $fresh['token'])
            ->assertSee('جينسنج أحمر كوري فريش');
    }

    private function seedFreshGinseng(): Product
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

        return $product;
    }
}
