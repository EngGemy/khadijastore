<?php

namespace Tests\Feature;

use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class QuoteBuilderPageTest extends TestCase
{
    #[Test]
    public function guests_cannot_open_the_quote_builder(): void
    {
        $this->get('/admin/quote-builder')->assertRedirect('/admin/login');
    }

    #[Test]
    public function staff_can_open_the_quote_builder_with_dose_and_diabetes_options(): void
    {
        $user = User::query()->where('is_active', true)->first();
        if (! $user) {
            $this->markTestSkipped('No active staff user in the local database.');
        }

        $this->actingAs($user)
            ->get('/admin/quote-builder')
            ->assertOk()
            ->assertSee('عرض السعر')
            ->assertSee('ضم جدول الجرعات داخل عرض السعر')
            ->assertSee('العميل مريض سكر؟');
    }
}
