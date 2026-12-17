<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\TriageRule;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkbenchAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_selects_the_login_or_ticket_queue_and_registration_is_not_public(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
        $this->actingAs(User::factory()->create())->get('/')->assertRedirect('/tickets');
    }

    public function test_guests_cannot_read_or_modify_workbench_data(): void
    {
        $ticket = Ticket::factory()->create();
        $draft = TicketMessage::factory()->draft()->for($ticket)->create();
        $event = WebhookEvent::factory()->failed()->create();
        $rule = TriageRule::factory()->create();

        foreach ([
            ['GET', '/dashboard'],
            ['GET', '/tickets'],
            ['POST', '/tickets'],
            ['GET', "/tickets/{$ticket->id}"],
            ['PATCH', "/tickets/{$ticket->id}"],
            ['POST', "/tickets/{$ticket->id}/escalate"],
            ['POST', "/tickets/{$ticket->id}/messages"],
            ['POST', "/tickets/{$ticket->id}/drafts"],
            ['GET', '/webhooks'],
            ['POST', "/webhooks/{$event->id}/replay"],
            ['POST', "/webhooks/{$event->id}/ticket"],
            ['GET', '/ai-reviews'],
            ['PATCH', "/ai-reviews/{$draft->id}"],
            ['GET', '/rules'],
            ['POST', '/rules'],
            ['PATCH', "/rules/{$rule->id}"],
            ['PATCH', "/rules/{$rule->id}/toggle"],
            ['DELETE', "/rules/{$rule->id}"],
        ] as [$method, $url]) {
            $this->call($method, $url)->assertRedirect('/login');
        }
        $this->assertDatabaseCount('tickets', 1);
        $this->assertDatabaseCount('triage_rules', 1);
        $this->assertDatabaseEmpty('escalation_logs');
        $this->assertSame(1, $event->refresh()->attempt_count);
    }
}
