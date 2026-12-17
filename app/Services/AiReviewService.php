<?php

namespace App\Services;

use App\Enums\AiFailureReason;
use App\Enums\AiReviewStatus;
use App\Enums\MessageAuthor;
use App\Enums\MessageVisibility;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AiReviewService
{
    public function __construct(private readonly TicketService $tickets) {}

    public function queue(Ticket $ticket, string $body): void
    {
        DB::transaction(function () use ($ticket, $body) {
            $ticket = Ticket::lockForUpdate()->findOrFail($ticket->id);
            if ($ticket->messages()->where('ai_review_status', AiReviewStatus::Pending)->exists()) {
                throw ValidationException::withMessages(['body' => 'This ticket already has a draft awaiting review.']);
            }

            $ticket->messages()->create([
                'author_type' => MessageAuthor::AiDraft,
                'visibility' => MessageVisibility::Internal,
                'body' => $body,
                'ai_review_status' => AiReviewStatus::Pending,
            ]);
            $ticket->touch();
        });
    }

    /** @param array<string, mixed> $decision */
    public function review(TicketMessage $message, User $reviewer, array $decision): void
    {
        DB::transaction(function () use ($message, $reviewer, $decision) {
            $draft = TicketMessage::drafts()->lockForUpdate()->findOrFail($message->id);
            if ($draft->ai_review_status !== AiReviewStatus::Pending) {
                throw ValidationException::withMessages(['ai_review_status' => 'This draft has already been reviewed. Refresh the queue.']);
            }

            $status = AiReviewStatus::from($decision['ai_review_status']);
            $draft->update([
                'author_id' => $reviewer->id,
                'ai_review_status' => $status,
                'ai_failure_reason' => $decision['ai_failure_reason'] ?? AiFailureReason::None,
                'edited_body' => $decision['edited_body'] ?? null,
            ]);

            if ($status === AiReviewStatus::Rejected) {
                $draft->ticket->touch();

                return;
            }

            // The draft stays internal. A separate public message preserves the exact text and send time.
            $this->tickets->reply($draft->ticket, $reviewer, MessageVisibility::Public, $draft->edited_body ?? $draft->body);
        }, attempts: 3);
    }
}
