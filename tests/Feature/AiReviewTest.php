<?php

namespace Tests\Feature;

use App\Enums\AiFailureReason;
use App\Enums\AiReviewStatus;
use App\Enums\MessageAuthor;
use App\Enums\MessageVisibility;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AiReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $reviewer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->reviewer = User::factory()->create();
        $this->actingAs($this->reviewer);
        $this->freezeSecond();
    }

    public function test_approval_preserves_the_draft_and_sends_exactly_one_public_reply_at_review_time(): void
    {
        $draft = TicketMessage::factory()->draft()->create();
        $this->travel(12)->minutes();
        $url = route('ai-reviews.update', $draft);

        $this->from('/ai-reviews')->patch($url, [
            'ai_review_status' => 'approved', 'edited_body' => 'This change was not approved.',
        ])->assertRedirect('/ai-reviews')->assertSessionHasNoErrors();

        $draft->refresh();
        $this->assertSame(AiReviewStatus::Approved, $draft->ai_review_status);
        $this->assertSame(AiFailureReason::None, $draft->ai_failure_reason);
        $this->assertSame(MessageVisibility::Internal, $draft->visibility);
        $this->assertNull($draft->edited_body);
        $this->assertSame($this->reviewer->id, $draft->author_id);

        $reply = $draft->ticket->messages()->where('visibility', MessageVisibility::Public)->sole();
        $this->assertSame($draft->body, $reply->body);
        $this->assertSame($this->reviewer->id, $reply->author_id);
        $this->assertSame(MessageAuthor::Agent, $reply->author_type);
        $this->assertEquals(now(), $draft->ticket->first_response_at);

        $this->actingAs(User::factory()->create())->patch($url, ['ai_review_status' => 'approved'])
            ->assertSessionHasErrors('ai_review_status');
        $this->assertDatabaseCount('ticket_messages', 2);
        $this->assertSame($this->reviewer->id, $draft->refresh()->author_id);
    }

    public function test_edit_and_send_keeps_both_versions_and_does_not_change_an_earlier_response(): void
    {
        $responded = now()->subHour();
        $ticket = Ticket::factory()->create(['created_at' => now()->subHours(2), 'first_response_at' => $responded]);
        $draft = TicketMessage::factory()->draft()->for($ticket)->create();
        $original = $draft->body;
        $edited = 'Please keep the original receipt while we trace the debit.';

        $this->patch(route('ai-reviews.update', $draft), [
            'ai_review_status' => 'edited',
            'edited_body' => $edited,
            'ai_failure_reason' => 'wrong_tone',
        ])->assertSessionHasNoErrors();

        $draft->refresh();
        $this->assertSame(AiReviewStatus::Edited, $draft->ai_review_status);
        $this->assertSame(AiFailureReason::WrongTone, $draft->ai_failure_reason);
        $this->assertSame($original, $draft->body);
        $this->assertSame($edited, $draft->edited_body);
        $this->assertSame($edited, $ticket->messages()->where('visibility', 'public')->sole()->body);
        $this->assertEquals($responded, $ticket->refresh()->first_response_at);
    }

    #[DataProvider('reasons')]
    public function test_rejection_records_the_exact_reason_without_sending_a_reply(string $reason): void
    {
        $draft = TicketMessage::factory()->draft()->create();
        $this->patch(route('ai-reviews.update', $draft), [
            'ai_review_status' => 'rejected', 'ai_failure_reason' => $reason,
        ])->assertSessionHasNoErrors();

        $draft->refresh();
        $this->assertSame(AiReviewStatus::Rejected, $draft->ai_review_status);
        $this->assertSame($reason, $draft->ai_failure_reason->value);
        $this->assertSame($this->reviewer->id, $draft->author_id);
        $this->assertNull($draft->ticket->first_response_at);
        $this->assertDatabaseCount('ticket_messages', 1);
    }

    public static function reasons(): array
    {
        return [['hallucination'], ['wrong_tone'], ['stale_docs'], ['missed_edge_case']];
    }

    public function test_rejection_needs_a_real_failure_reason_and_editing_requires_text(): void
    {
        $draft = TicketMessage::factory()->draft()->create();
        foreach ([null, 'none', 'late'] as $reason) {
            $this->patch(route('ai-reviews.update', $draft), [
                'ai_review_status' => 'rejected', 'ai_failure_reason' => $reason,
            ])->assertSessionHasErrors('ai_failure_reason');
        }
        $this->patch(route('ai-reviews.update', $draft), ['ai_review_status' => 'edited', 'edited_body' => '  '])
            ->assertSessionHasErrors('edited_body');
        $this->assertSame(AiReviewStatus::Pending, $draft->refresh()->ai_review_status);
        $this->assertDatabaseCount('ticket_messages', 1);
    }

    public function test_queue_accepts_one_pending_draft_and_excludes_customer_messages_from_review(): void
    {
        $message = TicketMessage::factory()->create();
        $url = route('tickets.drafts.store', $message->ticket);

        $this->post($url, ['body' => 'We are checking your bKash receipt.'])->assertSessionHasNoErrors();
        $this->post($url, ['body' => 'A second draft.'])->assertSessionHasErrors('body');
        $this->patch(route('ai-reviews.update', $message), ['ai_review_status' => 'approved'])->assertNotFound();

        $this->get('/ai-reviews')->assertInertia(fn (Assert $page) => $page
            ->component('ai-reviews/index')->has('drafts.data', 1)
            ->where('counts.pending', 1)
            ->where('drafts.data.0.ticket.reference', $message->ticket->reference)
            ->where('drafts.data.0.visibility', 'internal'));
        $this->assertNull($message->ticket->refresh()->first_response_at);
    }

    public function test_queue_filters_by_status_search_and_failure_reason(): void
    {
        $rejected = TicketMessage::factory()->draft()->create([
            'ai_review_status' => 'rejected', 'ai_failure_reason' => 'stale_docs',
        ]);
        TicketMessage::factory()->draft()->create();
        $this->get(route('ai-reviews.index', [
            'ai_review_status' => 'rejected',
            'ai_failure_reason' => 'stale_docs',
            'search' => $rejected->ticket->reference,
        ]))->assertInertia(fn (Assert $page) => $page
            ->where('counts.all', 1)->where('counts.rejected', 1)
            ->where('drafts.data.0.id', $rejected->id)->has('drafts.data', 1));
    }
}
