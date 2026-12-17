<?php

namespace App\Services;

use App\Enums\MessageAuthor;
use App\Enums\MessageVisibility;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TicketService
{
    /** @param array<string, mixed> $changes */
    public function update(Ticket $ticket, array $changes): void
    {
        DB::transaction(function () use ($ticket, $changes) {
            $ticket = Ticket::lockForUpdate()->findOrFail($ticket->id);
            $ticket->fill(Arr::only($changes, ['status', 'priority', 'category', 'assignee_id']));

            if ($ticket->isDirty('status')) {
                if ($ticket->status === TicketStatus::Escalated && ! $ticket->escalated_issue_ref) {
                    throw ValidationException::withMessages(['status' => 'Choose Escalate to create an engineering issue.']);
                }

                $ticket->resolved_at = $ticket->status === TicketStatus::Resolved ? now() : null;
            }

            if (array_key_exists('event_uid', $changes)) {
                $ticket->webhook_event_id = $changes['event_uid'] === null
                    ? null : $this->failedEvent($ticket, $changes['event_uid'])->id;
            }

            $ticket->save();
        }, attempts: 3);
    }

    public function reply(Ticket $ticket, User $author, MessageVisibility $visibility, string $body): TicketMessage
    {
        return DB::transaction(function () use ($ticket, $author, $visibility, $body) {
            $ticket = Ticket::lockForUpdate()->findOrFail($ticket->id);
            $message = $ticket->messages()->create([
                'author_type' => MessageAuthor::Agent,
                'author_id' => $author->id,
                'visibility' => $visibility,
                'body' => $body,
            ]);

            if ($visibility === MessageVisibility::Public) {
                $ticket->first_response_at ??= $message->created_at;
            }
            $ticket->touch();

            return $message;
        }, attempts: 3);
    }

    private function failedEvent(Ticket $ticket, string $uid): WebhookEvent
    {
        $event = WebhookEvent::failures()->where('merchant_id', $ticket->merchant_id)
            ->where('event_uid', $uid)->lockForUpdate()->first();

        if (! $event) {
            throw ValidationException::withMessages(['event_uid' => 'Choose a failed event from this merchant.']);
        }

        return $event;
    }
}
