<?php

namespace Tests\Feature;

use App\Enums\MessageAuthor;
use App\Enums\MessageVisibility;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Merchant;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\TriageRule;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TicketWorkbenchTest extends TestCase
{
    use RefreshDatabase;

    private User $engineer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engineer = User::factory()->create();
        $this->actingAs($this->engineer);
        $this->freezeSecond();
    }

    public function test_only_the_first_public_agent_reply_starts_the_response_record(): void
    {
        $ticket = Ticket::factory()->create(['created_at' => now()->subMinutes(80)]);
        $url = route('tickets.messages.store', $ticket);
        $this->from(route('tickets.show', $ticket))->post($url, [
            'visibility' => 'internal', 'body' => 'Check the original debit before retrying.',
        ])->assertSessionHasNoErrors();
        $this->assertNull($ticket->refresh()->first_response_at);
        $this->assertTrue($ticket->isOverdue());
        $this->assertSame(MessageVisibility::Internal, $ticket->messages()->sole()->visibility);

        $this->travel(4)->minutes();
        $sent = now();
        $this->post($url, ['visibility' => 'public', 'body' => 'We are tracing your original payment.'])
            ->assertSessionHasNoErrors();
        $this->assertEquals($sent, $ticket->refresh()->first_response_at);
        $this->assertFalse($ticket->isOverdue());

        $this->travel(20)->minutes();
        $this->post($url, ['visibility' => 'public', 'body' => 'The original transaction completed.']);
        $this->assertEquals($sent, $ticket->refresh()->first_response_at);
        $this->assertSame(3, $ticket->messages()->count());
        $last = $ticket->messages()->latest('id')->first();
        $this->assertSame($this->engineer->id, $last->author_id);
        $this->assertSame(MessageAuthor::Agent, $last->author_type);
        $this->assertSame(MessageVisibility::Public, $last->visibility);
    }

    public function test_merchant_message_intake_uses_literal_case_insensitive_triage_and_manual_overrides(): void
    {
        TriageRule::factory()->create([
            'match_field' => 'subject', 'match_pattern' => 'duplicate debit',
            'assign_priority' => 'urgent', 'assign_category' => 'mfs_checkout',
        ]);
        $attributes = [
            'merchant_id' => Merchant::factory()->create()->id,
            'channel' => 'email',
            'subject' => 'Possible DUPLICATE DEBIT on DMC-8841',
            'body' => 'Two debit notifications arrived for one order.',
        ];
        $response = $this->post('/tickets', $attributes);
        $ticket = Ticket::sole();
        $response->assertRedirect(route('tickets.show', $ticket));
        $this->assertSame(TicketPriority::Urgent, $ticket->priority);
        $this->assertSame(TicketCategory::MfsCheckout, $ticket->category);
        $this->assertSame(MessageAuthor::Customer, $ticket->messages()->sole()->author_type);
        $this->assertNull($ticket->first_response_at);

        $this->post('/tickets', $attributes + ['priority' => 'normal']);
        $second = Ticket::latest('id')->first();
        $this->assertSame(TicketPriority::Normal, $second->priority);
        $this->assertNotSame($ticket->reference, $second->reference);
    }

    public function test_assignment_priority_category_resolution_and_reopening_are_consistent(): void
    {
        $ticket = Ticket::factory()->create();
        $url = route('tickets.update', $ticket);
        $this->travel(45)->minutes();
        $closed = now();

        $this->patch($url, [
            'assignee_id' => $this->engineer->id,
            'priority' => 'high',
            'status' => 'resolved',
            'category' => 'gateway_ipn',
            'reference' => 'PO-10',
        ])->assertSessionHasNoErrors();

        $ticket->refresh();
        $this->assertSame($this->engineer->id, $ticket->assignee_id);
        $this->assertSame(TicketStatus::Resolved, $ticket->status);
        $this->assertSame(TicketPriority::High, $ticket->priority);
        $this->assertSame(TicketCategory::GatewayIpn, $ticket->category);
        $this->assertNotSame('PO-10', $ticket->reference);
        $this->assertEquals($closed, $ticket->resolved_at);
        $this->travel(30)->minutes();
        $this->patch($url, ['status' => 'resolved']);
        $this->assertEquals($closed, $ticket->refresh()->resolved_at);
        $this->assertFalse($ticket->isOverdue());

        $this->patch($url, ['status' => 'investigating', 'assignee_id' => null]);
        $this->assertNull($ticket->refresh()->resolved_at);
        $this->assertNull($ticket->assignee_id);
        $this->assertTrue($ticket->isOverdue());
    }

    public function test_event_links_must_be_failed_and_belong_to_the_ticket_merchant(): void
    {
        $ticket = Ticket::factory()->create();
        $valid = WebhookEvent::factory()->failed()->for($ticket->merchant)->create();
        $other = WebhookEvent::factory()->failed()->create();
        $success = WebhookEvent::factory()->for($ticket->merchant)->create();
        $url = route('tickets.show', $ticket);

        foreach ([$other, $success] as $invalid) {
            $this->from($url)->patch($url, ['event_uid' => $invalid->event_uid, 'priority' => 'low'])
                ->assertSessionHasErrors('event_uid');
            $this->assertNull($ticket->refresh()->webhook_event_id);
            $this->assertSame(TicketPriority::Normal, $ticket->priority);
        }

        $this->patch($url, ['event_uid' => $valid->event_uid])->assertSessionHasNoErrors();
        $this->assertSame($valid->id, $ticket->refresh()->webhook_event_id);
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->component('tickets/show')
            ->where('webhook.event_uid', $valid->event_uid)
            ->has('webhook.request_payload')
            ->has('linkableEvents', 1)
            ->missing('ticket.merchant.webhook_secret'));
        $this->patch($url, ['event_uid' => null]);
        $this->assertNull($ticket->refresh()->webhook_event_id);
    }

    public function test_queue_filters_include_reference_subject_and_merchant_and_survive_pagination(): void
    {
        $merchant = Merchant::factory()->create(['name' => 'Padma Diagnostics Ltd']);
        Ticket::factory()->count(11)->for($merchant)->create([
            'assignee_id' => $this->engineer->id, 'subject' => 'Validation receipt pending',
            'priority' => 'high', 'channel' => 'email', 'status' => 'investigating',
        ]);
        $other = Ticket::factory()->create(['subject' => 'BEFTN salary file returned']);
        $params = ['status' => 'investigating', 'priority' => 'high', 'channel' => 'email', 'search' => 'padma', 'view' => 'mine'];

        $response = $this->get(route('tickets.index', $params))
            ->assertInertia(fn (Assert $page) => $page
                ->component('tickets/index')
                ->has('tickets.data', 10)
                ->where('tickets.meta.total', 11)
                ->where('counts.mine', 11)
                ->where('filters.channel', 'email'));
        $this->get($response->inertiaProps('tickets.links.next'))->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 1)->where('filters.search', 'padma')->where('tickets.meta.current_page', 2));

        foreach ([$other->reference, 'salary file'] as $search) {
            $this->get(route('tickets.index', compact('search')))->assertInertia(fn (Assert $page) => $page
                ->has('tickets.data', 1)->where('tickets.data.0.id', $other->id));
        }
    }

    public function test_thread_is_chronological_and_rejects_empty_or_invalid_replies(): void
    {
        $ticket = Ticket::factory()->create();
        $later = TicketMessage::factory()->draft()->for($ticket)->create();
        $first = TicketMessage::factory()->for($ticket)->create(['created_at' => now()->subMinutes(8)]);

        $this->get(route('tickets.show', $ticket))->assertInertia(fn (Assert $page) => $page
            ->where('messages.0.id', $first->id)
            ->where('messages.1.id', $later->id)
            ->where('messages.1.ai_review_status', 'pending'));
        $this->post(route('tickets.messages.store', $ticket), ['body' => ' ', 'visibility' => 'customer'])
            ->assertSessionHasErrors(['body', 'visibility']);
        $this->patch(route('tickets.update', $ticket), ['assignee_id' => -1, 'status' => 'closed', 'priority' => 'critical'])
            ->assertSessionHasErrors(['assignee_id', 'status', 'priority']);
        $this->assertDatabaseCount('ticket_messages', 2);
    }
}
