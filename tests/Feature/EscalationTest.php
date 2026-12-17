<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Enums\EscalationTarget;
use App\Enums\TicketStatus;
use App\Models\EscalationLog;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EscalationTest extends TestCase
{
    use RefreshDatabase;

    private const RELAY = 'https://engineering.payops.example/issues';

    private const STEPS = 'Delay Execute Payment by 30 seconds and inspect the reconciliation queue.';

    public function test_no_relay_records_the_issue_and_redacted_event_locally(): void
    {
        Http::fake();
        $event = WebhookEvent::factory()->failed()->create([
            'request_payload' => ['amount' => '28500.00', 'paymentID' => 'TR142', 'token' => 'do-not-forward'],
            'request_headers' => ['Authorization' => 'never-forward-headers'],
        ]);
        $ticket = Ticket::factory()->for($event->merchant)->for($event)->create([
            'status' => 'resolved', 'resolved_at' => now(),
        ]);
        $author = User::factory()->create();
        $this->actingAs($author)->from(route('tickets.show', $ticket))
            ->post(route('tickets.escalate', $ticket), ['target' => 'linear', 'reproduction_steps' => self::STEPS])
            ->assertRedirect(route('tickets.show', $ticket))->assertSessionHas('notice.level', 'success');

        $ticket->refresh();
        $log = EscalationLog::sole();
        $this->assertSame(TicketStatus::Escalated, $ticket->status);
        $this->assertNull($ticket->resolved_at);
        $this->assertMatchesRegularExpression('/^ENG-\d+$/', $ticket->escalated_issue_ref);
        $this->assertSame($ticket->escalated_issue_ref, $log->external_ref);
        $this->assertSame(DeliveryStatus::LoggedDryRun, $log->delivery_status);
        $this->assertSame(EscalationTarget::Linear, $log->target);
        $this->assertSame($author->name, $log->payload_sent['reported_by']);
        $this->assertSame($ticket->reference, $log->payload_sent['ticket_reference']);
        $this->assertSame($event->event_uid, $log->payload_sent['webhook']['event_uid']);
        $this->assertSame('28500.00', $log->payload_sent['webhook']['request_payload']['amount']);
        $this->assertStringContainsString(self::STEPS, $log->payload_sent['description']);
        $this->assertStringNotContainsString('do-not-forward', $log->toJson());
        $this->assertStringNotContainsString('never-forward-headers', $log->toJson());
        Http::assertNothingSent();
    }

    public function test_relay_receives_the_exact_payload_held_in_the_audit_record(): void
    {
        config(['services.payops_desk.escalation_webhook_url' => self::RELAY]);
        Http::fake([self::RELAY => Http::response(['accepted' => true], 202)]);
        $ticket = Ticket::factory()->create();

        $this->actingAs(User::factory()->create())->post(route('tickets.escalate', $ticket), [
            'target' => 'slack', 'reproduction_steps' => self::STEPS,
        ])->assertSessionHas('notice.level', 'success');

        $log = EscalationLog::sole();
        $this->assertSame(DeliveryStatus::Sent, $log->delivery_status);
        $this->assertNull($log->payload_sent['webhook']);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->url() === self::RELAY
            && $request->method() === 'POST'
            && $request['target'] === 'slack'
            && $request->data() === $log->payload_sent
            && str_contains($request['text'], $ticket->reference));
    }

    public function test_delivery_errors_preserve_the_audit_log_and_reuse_the_issue_on_retry(): void
    {
        config(['services.payops_desk.escalation_webhook_url' => self::RELAY]);
        Http::fakeSequence()->pushStatus(503)->pushStatus(200);
        $ticket = Ticket::factory()->create();
        $data = ['target' => 'telegram', 'reproduction_steps' => self::STEPS];

        $this->actingAs(User::factory()->create())->post(route('tickets.escalate', $ticket), $data)
            ->assertSessionHas('notice.level', 'warning');
        $this->assertSame(TicketStatus::Escalated, $ticket->refresh()->status);
        $first = EscalationLog::sole();
        $this->assertSame(DeliveryStatus::Failed, $first->delivery_status);

        $this->post(route('tickets.escalate', $ticket), $data)->assertSessionHas('notice.level', 'success');
        $retry = EscalationLog::latest('id')->first();
        $this->assertSame($first->external_ref, $retry->external_ref);
        $this->assertSame(DeliveryStatus::Sent, $retry->delivery_status);
        $this->assertDatabaseCount('escalation_logs', 2);
        Http::assertSentCount(2);
    }

    public function test_relay_connection_failure_does_not_lose_the_ticket(): void
    {
        config(['services.payops_desk.escalation_webhook_url' => self::RELAY]);
        Http::fake([self::RELAY => Http::failedConnection()]);
        $ticket = Ticket::factory()->create();

        $this->actingAs(User::factory()->create())->post(route('tickets.escalate', $ticket), [
            'target' => 'linear', 'reproduction_steps' => self::STEPS,
        ])->assertSessionHas('notice.level', 'warning');
        $this->assertSame(DeliveryStatus::Failed, EscalationLog::sole()->delivery_status);
        $this->assertSame(TicketStatus::Escalated, $ticket->refresh()->status);
    }

    public function test_incomplete_escalations_cannot_bypass_the_issue_workflow(): void
    {
        $ticket = Ticket::factory()->create();
        $this->actingAs(User::factory()->create())->post(route('tickets.escalate', $ticket), [
            'target' => 'email', 'reproduction_steps' => '',
        ])->assertSessionHasErrors(['target', 'reproduction_steps']);
        $this->patch(route('tickets.update', $ticket), ['status' => 'escalated'])->assertSessionHasErrors('status');
        $this->assertSame(TicketStatus::Open, $ticket->refresh()->status);
        $this->assertDatabaseCount('escalation_logs', 0);
    }
}
