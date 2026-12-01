<?php

namespace Tests\Feature;

use App\Enums\SalesRequestStatus;
use App\Enums\SalesRequestType;
use App\Filament\Resources\SalesRequestResource\Pages\CreateSalesRequest;
use App\Filament\Resources\SalesRequestResource\Pages\EditSalesRequest;
use App\Filament\Resources\SalesRequestResource\Pages\ListSalesRequests;
use App\Models\Order;
use App\Models\SalesRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SalesRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_page_renders_the_callback_form(): void
    {
        $this->get('/contact')->assertOk()->assertSee('خلّينا نكلمك')->assertSee('id="callback"', false);
    }

    public function test_website_request_is_saved_and_scheduled_for_tomorrow_morning(): void
    {
        $this->postJson('/sales-requests', [
            'type' => 'call',
            'name' => 'أحمد',
            'phone' => '01012345678',
            'when' => 'tomorrow',
            'message' => 'عايز أعرف',
        ])->assertOk();

        $r = SalesRequest::sole();
        $this->assertSame(SalesRequestType::Call, $r->type);
        $this->assertSame('site', $r->source);
        $this->assertSame(SalesRequestStatus::Open, $r->status);
        $this->assertTrue($r->scheduled_at->isTomorrow());
        $this->assertSame(10, $r->scheduled_at->hour);
    }

    public function test_follow_up_requires_a_real_order_code(): void
    {
        $base = ['type' => 'follow_up', 'name' => 'منى', 'phone' => '01112345678', 'when' => 'now'];

        $this->postJson('/sales-requests', $base)->assertUnprocessable()->assertJsonValidationErrors('order_code');
        $this->postJson('/sales-requests', [...$base, 'order_code' => 'SND-NOPE00'])->assertUnprocessable()->assertJsonValidationErrors('order_code');

        $order = Order::create(['customer_name' => 'منى', 'phone' => '01112345678', 'source' => 'checkout']);

        $this->postJson('/sales-requests', [...$base, 'order_code' => strtolower($order->code)])->assertOk();
        $this->assertSame($order->id, SalesRequest::sole()->order_id);
    }

    public function test_bad_phone_and_honeypot_are_rejected(): void
    {
        $this->postJson('/sales-requests', ['type' => 'call', 'name' => 'ali', 'phone' => '12345', 'when' => 'now'])
            ->assertUnprocessable()->assertJsonValidationErrors('phone');

        $this->postJson('/sales-requests', ['type' => 'call', 'name' => 'ali', 'phone' => '01012345678', 'when' => 'now', 'website' => 'spam'])
            ->assertUnprocessable()->assertJsonValidationErrors('website');

        $this->assertSame(0, SalesRequest::count());
    }

    public function test_marking_done_sets_completed_at_and_clears_overdue(): void
    {
        $r = SalesRequest::create([
            'type' => 'call', 'status' => 'open', 'source' => 'manual',
            'customer_name' => 'ali', 'phone' => '01000000000', 'scheduled_at' => now()->subHour(),
        ]);
        $this->assertTrue($r->isOverdue());

        $r->update(['status' => SalesRequestStatus::Done]);

        $this->assertNotNull($r->fresh()->completed_at);
        $this->assertFalse($r->fresh()->isOverdue());
    }

    public function test_staff_can_add_a_consultation_from_the_admin(): void
    {
        $user = User::factory()->create();
        $order = Order::create(['customer_name' => 'سارة', 'phone' => '01223456789', 'source' => 'checkout']);

        Livewire::actingAs($user)->test(CreateSalesRequest::class)
            ->fillForm([
                'type' => 'consultation',
                'order_id' => $order->id,
                'customer_name' => 'سارة',
                'phone' => '01223456789',
                'scheduled_at' => now()->addDay()->setTime(16, 0)->format('Y-m-d H:i:s'),
                'notes' => 'اتفقنا نكلمها بعد الضهر',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $r = SalesRequest::sole();
        $this->assertSame('manual', $r->source);
        $this->assertSame($order->id, $r->order_id);
        $this->assertSame($user->id, $r->assigned_to);
    }

    public function test_edit_page_renders_and_reschedule_moves_the_follow_up(): void
    {
        $user = User::factory()->create();
        $r = SalesRequest::create([
            'type' => 'call', 'status' => 'open', 'source' => 'site',
            'customer_name' => 'هدى', 'phone' => '01000000002', 'scheduled_at' => now()->subHour(),
        ]);

        Livewire::actingAs($user)->test(EditSalesRequest::class, ['record' => $r->getRouteKey()])->assertOk();

        Livewire::actingAs($user)->test(ListSalesRequests::class)
            ->callTableAction('reschedule', $r, data: ['when' => 'tomorrow'])
            ->assertHasNoTableActionErrors();

        $this->assertTrue($r->fresh()->scheduled_at->isTomorrow());
        $this->assertFalse($r->fresh()->isOverdue());
    }

    public function test_list_defaults_to_overdue_and_done_action_works(): void
    {
        $user = User::factory()->create();
        $late = SalesRequest::create([
            'type' => 'follow_up', 'status' => 'open', 'source' => 'site',
            'customer_name' => 'نور', 'phone' => '01000000001', 'scheduled_at' => now()->subHours(2),
        ]);

        Livewire::actingAs($user)->test(ListSalesRequests::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$late])
            ->callTableAction('done', $late);

        $this->assertSame(SalesRequestStatus::Done, $late->fresh()->status);
    }
}
