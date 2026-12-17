<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\WebhookSource;
use App\Models\Merchant;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_is_repeatable_and_contains_complete_merchant_specific_histories(): void
    {
        $this->seed();
        $this->seed();

        foreach (['users' => 2, 'merchants' => 6, 'webhook_events' => 28, 'tickets' => 16, 'triage_rules' => 5, 'escalation_logs' => 4] as $table => $count) {
            $this->assertDatabaseCount($table, $count);
        }
        $this->assertEqualsCanonicalizing(array_column(WebhookSource::cases(), 'value'), WebhookEvent::distinct()->toBase()->pluck('source')->all());
        $this->assertEqualsCanonicalizing([200, 400, 401, 422, 500, 504], WebhookEvent::distinct()->pluck('http_status')->all());
        $this->assertSame(4, TicketMessage::drafts()->where('ai_review_status', 'pending')->count());
        $this->assertSame(5, Ticket::distinct()->count('status'));
        $this->assertSame(3, Ticket::distinct()->count('channel'));

        $lead = User::where('email', 'nayan@payopsdesk.local')->sole();
        $engineer = User::where('email', 'neyamul@payopsdesk.local')->sole();
        $this->assertSame(UserRole::Lead, $lead->role);
        $this->assertSame(UserRole::Engineer, $engineer->role);
        $this->assertTrue(Hash::check('password', $lead->password));
        $this->assertTrue(Hash::check('password', $engineer->password));

        $merchant = Merchant::where('slug', 'dhaka-mart-commerce')->sole();
        $this->assertSame('demo-dhakamart-key', $merchant->webhook_secret);
        $this->assertNotSame($merchant->webhook_secret, $merchant->getRawOriginal('webhook_secret'));
        $this->assertArrayNotHasKey('webhook_secret', $merchant->toArray());

        foreach (Ticket::with(['messages', 'webhookEvent'])->get() as $ticket) {
            if ($ticket->webhookEvent) {
                $this->assertSame($ticket->merchant_id, $ticket->webhookEvent->merchant_id);
                $this->assertTrue($ticket->webhookEvent->received_at->lte($ticket->created_at));
            }
            $firstReply = $ticket->messages->first(fn ($message) => $message->author_type->value === 'agent' && $message->visibility->value === 'public');
            $this->assertEquals($firstReply?->created_at, $ticket->first_response_at, $ticket->reference);
            $this->assertSame($ticket->status->value === 'resolved', $ticket->resolved_at !== null);
        }
    }
}
