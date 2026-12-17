<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OverviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        $this->freezeSecond();
    }

    public function test_zero_volume_has_undefined_rates_and_empty_queues(): void
    {
        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('openTickets', 0)
            ->where('overdueTickets', 0)
            ->has('webhooks.24h.rails', 6)
            ->where('webhooks.24h.total', 0)
            ->where('webhooks.24h.rate', null)
            ->where('webhooks.7d.rate', null)
            ->where('reviews.approval_rate', null)
            ->has('reviews.reasons', 0));
    }

    public function test_first_response_deadline_and_open_count_match_the_ticket_views(): void
    {
        $boundary = Ticket::factory()->create(['created_at' => now()->subHour()]);
        Ticket::factory()->create(['created_at' => now()->subMinutes(59)]);
        Ticket::factory()->create(['status' => 'resolved', 'created_at' => now()->subHours(4)]);
        Ticket::factory()->create(['status' => 'investigating', 'created_at' => now()->subHours(2)]);
        Ticket::factory()->create(['first_response_at' => now()->subMinute(), 'created_at' => now()->subHours(2)]);

        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('openTickets', 3)->where('overdueTickets', 2)
            ->has('oldestOverdue', 2)->where('oldestOverdue.1.id', $boundary->id));
        $this->get('/tickets?view=breached')->assertInertia(fn (Assert $page) => $page
            ->where('tickets.meta.total', 2)
            ->where('tickets.data.0.sla_breached', true));
        $this->get('/tickets?status=open')->assertInertia(fn (Assert $page) => $page->where('tickets.meta.total', 3));
    }

    public function test_webhook_windows_include_http_and_business_failures_once_and_match_the_inspector(): void
    {
        WebhookEvent::factory()->create(['source' => 'stripe', 'event_type' => 'invoice.payment_failed', 'received_at' => now()->subDay()]);
        WebhookEvent::factory()->create(['source' => 'stripe', 'event_type' => 'invoice.paid']);
        WebhookEvent::factory()->failed()->create(['received_at' => now()->subDay()->subSecond()]);
        WebhookEvent::factory()->create(['source' => 'npsb', 'event_type' => 'beftn.clearing.completed', 'http_status' => 500, 'received_at' => now()->subDays(7)]);
        WebhookEvent::factory()->failed()->create(['received_at' => now()->subDays(7)->subSecond()]);

        $response = $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('webhooks.24h.total', 2)
            ->where('webhooks.24h.failed', 1)
            ->where('webhooks.24h.rate', 50)
            ->where('webhooks.7d.total', 4)
            ->where('webhooks.7d.failed', 3)
            ->where('webhooks.7d.rate', 75));

        foreach (['24h', '7d'] as $period) {
            foreach ($response->inertiaProps('webhooks.'.$period.'.rails') as $rail) {
                $this->get(route('webhooks.index', ['period' => $period, 'source' => $rail['source'], 'status' => 'failed']))
                    ->assertInertia(fn (Assert $page) => $page->where('events.meta.total', $rail['failed']));
            }
        }
    }

    public function test_review_rates_exclude_pending_drafts_and_group_only_actual_failure_reasons(): void
    {
        TicketMessage::factory()->draft()->create();
        TicketMessage::factory()->draft()->count(2)->create(['ai_review_status' => 'approved', 'ai_failure_reason' => 'none']);
        TicketMessage::factory()->draft()->create(['ai_review_status' => 'edited', 'ai_failure_reason' => 'wrong_tone']);
        TicketMessage::factory()->draft()->create(['ai_review_status' => 'rejected', 'ai_failure_reason' => 'wrong_tone']);
        TicketMessage::factory()->draft()->create(['ai_review_status' => 'rejected', 'ai_failure_reason' => 'stale_docs']);
        TicketMessage::factory()->create();

        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('reviews.counts.pending', 1)
            ->where('reviews.reviewed', 5)
            ->where('reviews.approval_rate', 40)
            ->has('reviews.reasons', 2)
            ->where('reviews.reasons.0.reason', 'wrong_tone')
            ->where('reviews.reasons.0.total', 2));
    }
}
