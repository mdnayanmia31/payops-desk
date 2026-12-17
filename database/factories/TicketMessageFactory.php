<?php

namespace Database\Factories;

use App\Enums\AiReviewStatus;
use App\Enums\MessageAuthor;
use App\Enums\MessageVisibility;
use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TicketMessage> */
class TicketMessageFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'author_type' => MessageAuthor::Customer,
            'visibility' => MessageVisibility::Public,
            'body' => 'The bKash receipt shows BDT 1,450.00 but order STD-412 is still unpaid.',
        ];
    }

    public function draft(): static
    {
        return $this->state([
            'author_type' => MessageAuthor::AiDraft,
            'visibility' => MessageVisibility::Internal,
            'ai_review_status' => AiReviewStatus::Pending,
            'body' => 'We are checking the debit against order STD-412. Please hold off on a second payment.',
        ]);
    }
}
