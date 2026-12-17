<?php

namespace Tests\Feature;

use App\Enums\TicketChannel;
use App\Enums\TicketPriority;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WebhookWorkbenchTest extends TestCase
{
    use RefreshDatabase;

    public function test_replay_increments_attempts_and_updates_delivery_without_moving_money(): void
    {
        Http::fake();
        $event = WebhookEvent::factory()->failed()->create(['attempt_count' => 2]);
        $url = '/webhooks?event='.$event->event_uid;
        $this->actingAs(User::factory()->create())->from($url)
            ->post(route('webhooks.replay', $event))
            ->assertRedirect($url)->assertSessionHas('notice.level', 'success');

        $replayed = $event->fresh();
        $this->assertSame(3, $replayed->attempt_count);
        $this->assertSame(200, $replayed->http_status);
        $this->assertTrue($replayed->response_body['simulated']);
        $this->assertSame(3, $replayed->response_body['attempt']);
        $this->assertNotSame($event->latency_ms, $replayed->latency_ms);
        $this->assertEquals($event->received_at, $replayed->received_at);
        $this->assertSame($event->request_payload, $replayed->request_payload);
        $this->assertTrue($replayed->isFailure());
        Http::assertNothingSent();
    }

    public function test_replay_preserves_failed_signature_verification(): void
    {
        $event = WebhookEvent::factory()->create(['signature_valid' => false, 'http_status' => 401]);
        $this->actingAs(User::factory()->create())->from('/webhooks')
            ->post(route('webhooks.replay', $event))->assertSessionHas('notice.level', 'warning');

        $event->refresh();
        $this->assertSame(2, $event->attempt_count);
        $this->assertSame(401, $event->http_status);
        $this->assertFalse($event->signature_valid);
        $this->assertFalse($event->response_body['received']);
    }

    public function test_failed_event_opens_one_linked_alert_and_repeated_clicks_return_the_same_ticket(): void
    {
        $event = WebhookEvent::factory()->failed()->create();
        $this->actingAs(User::factory()->create());
        $response = $this->post(route('webhooks.ticket', $event));
        $ticket = Ticket::sole();
        $response->assertRedirect(route('tickets.show', $ticket));
        $this->post(route('webhooks.ticket', $event))->assertRedirect(route('tickets.show', $ticket));

        $this->assertDatabaseCount('tickets', 1);
        $this->assertSame(TicketChannel::ApiAlert, $ticket->channel);
        $this->assertSame(TicketPriority::High, $ticket->priority);
        $this->assertSame($event->merchant_id, $ticket->merchant_id);
        $this->assertSame($event->id, $ticket->webhook_event_id);
        $this->assertStringContainsString('bKash', $ticket->subject);
        $this->assertStringContainsString('504', $ticket->messages()->sole()->body);
    }

    public function test_a_successful_payment_cannot_open_an_alert(): void
    {
        $event = WebhookEvent::factory()->create();
        $this->actingAs(User::factory()->create())->from('/webhooks')->post(route('webhooks.ticket', $event))
            ->assertRedirect('/webhooks')->assertSessionHas('notice.level', 'warning');
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_inspector_only_includes_the_requested_payload_and_never_exposes_the_merchant_secret(): void
    {
        $event = WebhookEvent::factory()->failed()->create();
        WebhookEvent::factory()->create();
        WebhookEvent::factory()->failed()->create(['source' => 'nagad', 'received_at' => now()->subDays(3)]);
        $filters = ['source' => 'bkash', 'status' => '5xx', 'period' => '24h', 'event' => $event->event_uid];

        $this->actingAs(User::factory()->create())
            ->get(route('webhooks.index', $filters))
            ->assertOk()
            ->assertDontSee($event->merchant->webhook_secret)
            ->assertInertia(fn (Assert $page) => $page
                ->component('webhooks/index')
                ->has('events.data', 1)
                ->missing('events.data.0.request_payload')
                ->missing('selected.merchant.webhook_secret')
                ->where('selected.event_uid', $event->event_uid)
                ->where('selected.amount', 'BDT 1,450.00')
                ->where('selected.request_payload.amount', '1450.00')
                ->where('selected.http_status', 504));
    }
}
