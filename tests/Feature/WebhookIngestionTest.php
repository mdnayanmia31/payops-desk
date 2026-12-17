<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Enums\TicketCategory;
use App\Enums\TicketChannel;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\WebhookSource;
use App\Models\EscalationLog;
use App\Models\Merchant;
use App\Models\Ticket;
use App\Models\TriageRule;
use App\Models\WebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WebhookIngestionTest extends TestCase
{
    use RefreshDatabase;

    private Merchant $merchant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->merchant = Merchant::factory()->create();
    }

    public function test_payops_verifies_the_exact_body_and_only_persists_safe_headers_and_fields(): void
    {
        $body = '{ "event_type": "bkash.payment.completed", "amount": "1450.00", "data": {"card_number":"sensitive","client_secret":"redact-me"} }';
        $this->deliver('bkash', $body, [
            'HTTP_X_PAYOPS_SIGNATURE' => 'sha256='.$this->sign($body),
            'HTTP_AUTHORIZATION' => 'Bearer private',
            'HTTP_COOKIE' => 'secret_session',
            'HTTP_X_REQUEST_ID' => 'req_817541',
        ])->assertCreated()->assertJsonPath('signature_valid', true)
            ->assertJsonMissingPath('ticket_reference')->assertHeaderMissing('Set-Cookie');

        $event = WebhookEvent::sole();
        $this->assertSame(WebhookSource::Bkash, $event->source);
        $this->assertSame('1450.00', $event->request_payload['amount']);
        $this->assertSame('[redacted]', $event->request_payload['data']['client_secret']);
        $this->assertSame('[redacted]', $event->request_payload['data']['card_number']);
        $this->assertSame('[redacted]', $event->request_headers['X-PayOps-Signature']);
        $this->assertSame('req_817541', $event->request_headers['X-Request-Id']);
        $this->assertArrayNotHasKey('Authorization', $event->request_headers);
        $this->assertArrayNotHasKey('Cookie', $event->request_headers);
        $this->assertStringStartsWith('evt_', $event->event_uid);
        $this->assertSame(200, $event->http_status);
        $this->assertTrue($event->signature_valid);
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_invalid_payops_signature_is_audited_without_automation_or_claiming_the_event_id(): void
    {
        TriageRule::factory()->create(['auto_escalate' => true]);
        $body = '{"event_uid":"evt_debit_102","event_type":"bkash.payment.execution_timeout","http_status":504}';
        $this->deliver('bkash', $body, ['HTTP_X_PAYOPS_SIGNATURE' => $this->sign($body.' ')])
            ->assertUnauthorized()->assertJsonPath('signature_valid', false)->assertJsonMissingPath('ticket_reference');

        $event = WebhookEvent::sole();
        $this->assertNotSame('evt_debit_102', $event->event_uid);
        $this->assertFalse($event->signature_valid);
        $this->assertSame(401, $event->http_status);
        $this->assertDatabaseCount('tickets', 0);
        $this->assertDatabaseCount('escalation_logs', 0);

        $this->payops('bkash', $body)->assertCreated()->assertJsonPath('event_uid', 'evt_debit_102');
        $this->assertDatabaseCount('webhook_events', 2);
        $this->assertDatabaseCount('tickets', 1);
    }

    public function test_valid_stripe_dispute_accepts_rotating_signatures_and_auto_escalates_once(): void
    {
        TriageRule::factory()->create([
            'match_pattern' => 'charge.dispute.created',
            'assign_category' => 'billing_stripe',
            'auto_escalate' => true,
        ]);
        $body = '{"id":"evt_stripe_dispute_71","type":"charge.dispute.created","data":{"object":{"amount":34900,"currency":"usd"}}}';
        $timestamp = now()->getTimestamp();
        $headers = ['HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1=old, v1=".$this->sign($timestamp.'.'.$body)];

        $response = $this->deliver('stripe', $body, $headers)->assertCreated()
            ->assertJsonPath('event_uid', 'evt_stripe_dispute_71')
            ->assertJsonPath('signature_valid', true);
        $this->deliver('stripe', $body, $headers)->assertOk()->assertExactJson($response->json());

        $event = WebhookEvent::sole();
        $this->assertSame(200, $event->http_status);
        $this->assertTrue($event->isFailure());
        $this->assertSame('[redacted]', $event->request_headers['Stripe-Signature']);
        $ticket = Ticket::sole();
        $this->assertSame(TicketStatus::Escalated, $ticket->status);
        $this->assertSame(TicketCategory::BillingStripe, $ticket->category);
        $this->assertSame($ticket->reference, $response->json('ticket_reference'));
        $this->assertSame(DeliveryStatus::LoggedDryRun, EscalationLog::sole()->delivery_status);
        $this->assertSame($ticket->escalated_issue_ref, EscalationLog::sole()->external_ref);
    }

    #[DataProvider('badStripeSignatures')]
    public function test_stripe_rejects_invalid_signatures_and_timestamps(string $format, int $offset): void
    {
        $this->freezeTime();
        $body = '{"type":"invoice.payment_failed"}';
        $timestamp = now()->getTimestamp() + $offset;
        $header = strtr($format, ['TIME' => (string) $timestamp, 'HASH' => $this->sign($timestamp.'.'.$body)]);

        $this->deliver('stripe', $body, ['HTTP_STRIPE_SIGNATURE' => $header])
            ->assertUnauthorized()->assertJsonPath('signature_valid', false);

        $this->assertFalse(WebhookEvent::sole()->signature_valid);
        $this->assertDatabaseCount('tickets', 0);
    }

    public static function badStripeSignatures(): array
    {
        return [
            'wrong digest' => ['t=TIME,v1=incorrect', 0],
            'stale' => ['t=TIME,v1=HASH', -301],
            'future' => ['t=TIME,v1=HASH', 301],
            'two timestamps' => ['t=TIME,v1=HASH,t=TIME', 0],
            'unknown signature version' => ['t=TIME,v0=HASH', 0],
            'missing timestamp' => ['v1=HASH', 0],
        ];
    }

    public function test_failed_payment_matches_the_first_active_rule_even_with_a_successful_http_receipt(): void
    {
        TriageRule::factory()->create(['is_active' => false, 'assign_priority' => 'low']);
        TriageRule::factory()->create();
        TriageRule::factory()->create(['match_pattern' => 'execution_timeout', 'assign_category' => 'api_auth']);
        $body = '{"event_type":"bkash.payment.execution_timeout","subject":"Debit on DMC-8841","latency_ms":30000}';

        $this->payops('bkash', $body)->assertCreated()->assertJsonStructure(['ticket_reference']);
        $ticket = Ticket::sole();
        $this->assertSame($this->merchant->id, $ticket->merchant_id);
        $this->assertSame(WebhookEvent::sole()->id, $ticket->webhook_event_id);
        $this->assertSame(TicketChannel::ApiAlert, $ticket->channel);
        $this->assertSame(TicketStatus::Open, $ticket->status);
        $this->assertSame(TicketPriority::Urgent, $ticket->priority);
        $this->assertSame(TicketCategory::MfsCheckout, $ticket->category);
        $this->assertSame('Debit on DMC-8841', $ticket->subject);
        $this->assertNull($ticket->first_response_at);
        $this->assertSame(30000, $ticket->webhookEvent->latency_ms);
        $this->assertMatchesRegularExpression('/^PO-\d+$/', $ticket->reference);
    }

    public function test_inactive_rules_successes_and_unmatched_rails_do_not_create_tickets(): void
    {
        TriageRule::factory()->create(['is_active' => false]);
        TriageRule::factory()->create(['match_field' => 'source', 'match_pattern' => 'nagad']);

        $this->payops('bkash', '{"event_type":"bkash.payment.execution_timeout"}')->assertJsonMissingPath('ticket_reference');
        $this->payops('nagad', '{"event_type":"nagad.checkout.completed"}')->assertJsonMissingPath('ticket_reference');
        $this->payops('banglaqr', '{"event_type":"banglaqr.settlement.timeout"}')->assertJsonMissingPath('ticket_reference');
        $this->assertDatabaseCount('tickets', 0);

        $this->payops('nagad', '{"event_type":"nagad.checkout.notification","http_status":500,"response_body":{"code":"DB_UNAVAILABLE"}}')
            ->assertCreated()->assertJsonPath('signature_valid', true);
        $this->assertSame('DB_UNAVAILABLE', Ticket::sole()->webhookEvent->response_body['code']);
    }

    public function test_unsigned_fields_cannot_be_injected_via_the_query_string(): void
    {
        TriageRule::factory()->create(['match_field' => 'source', 'match_pattern' => 'bkash']);
        $body = '{"event_type":"bkash.payment.completed"}';
        $this->payops('bkash?http_status=504&event_uid=evt_untrusted', $body)->assertCreated();
        $this->assertSame(200, WebhookEvent::sole()->http_status);
        $this->assertNotSame('evt_untrusted', WebhookEvent::sole()->event_uid);
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_idempotency_key_cannot_be_reused_by_another_merchant(): void
    {
        $body = '{"event_uid":"evt_shared","event_type":"npsb.transfer.rejected"}';
        $this->payops('npsb', $body)->assertCreated();
        $this->merchant = Merchant::factory()->create();
        $this->payops('npsb', $body)->assertConflict()->assertExactJson(['message' => 'Event ID conflict.']);
        $this->assertDatabaseCount('webhook_events', 1);
    }

    public function test_retries_allow_reordered_fields_but_reject_changed_amounts_and_identifiers(): void
    {
        TriageRule::factory()->create();
        $body = '{"event_uid":"evt_854","event_type":"bkash.payment.execution_timeout","amount":1450.00,"order":{"id":"0042","items":[1,2]}}';
        $result = $this->payops('bkash', $body)->assertCreated();
        $retry = '{"order":{"items":[1,2],"id":"0042"},"event_uid":"evt_854","event_type":"bkash.payment.execution_timeout","amount":1450}';
        $this->payops('bkash', $retry)->assertOk()->assertExactJson($result->json());

        foreach (['1450' => '1500', '"0042"' => '42', '[1,2]' => '[2,1]'] as $original => $changed) {
            $this->payops('bkash', str_replace((string) $original, $changed, $body))
                ->assertConflict()->assertJsonMissingPath('ticket_reference');
        }
        $this->assertSame(1450, WebhookEvent::sole()->request_payload['amount']);
        $this->assertDatabaseCount('tickets', 1);
    }

    public function test_gateway_payment_credentials_are_removed_from_requests_and_responses(): void
    {
        $body = '{"event_type":"sslcommerz.ipn.validation_failed","store_passwd":"private","card_no":"private","response_body":{"card":{"number":"private","brand":"VISA"},"accountNo":"private"}}';
        $this->payops('sslcommerz', $body)->assertCreated();
        $event = WebhookEvent::sole();
        $this->assertStringNotContainsString('private', $event->toJson());
        $this->assertSame('VISA', $event->response_body['card']['brand']);
    }

    public function test_invalid_payloads_unknown_merchants_and_unsupported_sources_are_rejected(): void
    {
        $this->payops('cash', '{}')->assertNotFound()->assertExactJson(['message' => 'Unknown webhook source.']);
        $this->payops('bkash', 'invalid')->assertUnprocessable()->assertJsonValidationErrors('payload');
        $this->payops('bkash', '{"amount":1450}')->assertJsonValidationErrors('event_type');
        $this->payops('bkash', '{"event_type":"bkash.payment.completed","amount":1e1000}')->assertJsonValidationErrors('payload');
        $this->payops('stripe', '{"type":"invoice.paid","http_status":601}')->assertJsonValidationErrors('http_status');
        $this->payops('bkash', str_repeat('a', 262145))->assertStatus(413);
        $this->postJson('/api/webhooks/ingest/bkash', ['event_type' => 'bkash.payment.completed'])
            ->assertJsonValidationErrors('merchant_slug');
        $this->merchant->slug = 'missing-store';
        $this->payops('npsb', '{"event_type":"npsb.transfer.rejected"}')->assertNotFound();
        $this->assertDatabaseCount('webhook_events', 0);
    }

    private function payops(string $source, string $body): TestResponse
    {
        return $this->deliver($source, $body, ['HTTP_X_PAYOPS_SIGNATURE' => $this->sign($body)]);
    }

    private function sign(string $data): string
    {
        return hash_hmac('sha256', $data, $this->merchant->webhook_secret);
    }

    private function deliver(string $source, string $body, array $headers): TestResponse
    {
        return $this->call('POST', '/api/webhooks/ingest/'.$source, server: $headers + [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_MERCHANT_SLUG' => $this->merchant->slug,
        ], content: $body);
    }
}
