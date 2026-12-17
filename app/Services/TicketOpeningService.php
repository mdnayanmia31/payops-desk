<?php

namespace App\Services;

use App\Enums\MessageAuthor;
use App\Enums\MessageVisibility;
use App\Enums\TicketChannel;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\WebhookEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketOpeningService
{
    public function __construct(private readonly TriageService $triage) {}

    public function fromWebhook(WebhookEvent $event, bool $requireRule = false, ?string $subject = null): ?Ticket
    {
        return DB::transaction(function () use ($event, $requireRule, $subject) {
            $event = WebhookEvent::lockForUpdate()->findOrFail($event->id);

            if (! $event->isFailure()) {
                return null;
            }
            if ($existing = $event->tickets()->oldest('id')->first()) {
                return $existing;
            }

            $subject ??= $event->source->label().' · '.str($event->event_type)
                ->after($event->source->value.'.')->replace(['.', '_'], ' ')->ucfirst();

            $rule = $this->triage->match($subject, TicketChannel::ApiAlert, $event);
            if ($requireRule && ! $rule) {
                return null;
            }

            $ticket = $this->create([
                'merchant_id' => $event->merchant_id,
                'webhook_event_id' => $event->id,
                'subject' => $subject,
                'channel' => TicketChannel::ApiAlert,
                'status' => $rule?->auto_escalate ? TicketStatus::Escalated : TicketStatus::Open,
                'priority' => $rule->assign_priority ?? TicketPriority::High,
                'category' => $rule->assign_category ?? $event->source->category(),
            ]);

            $ticket->messages()->create([
                'author_type' => MessageAuthor::Agent,
                'visibility' => MessageVisibility::Internal,
                'body' => "{$event->event_type} returned HTTP {$event->http_status} on attempt {$event->attempt_count}."
                    .($rule ? " Matched rule “{$rule->name}”." : ''),
            ]);

            return $ticket;
        });
    }

    /** @param array<string, mixed> $attributes */
    private function create(array $attributes): Ticket
    {
        // Allocate the human reference from the database sequence, even under concurrent intake.
        $ticket = Ticket::create(['reference' => (string) Str::ulid()] + $attributes);
        $ticket->update(['reference' => 'PO-'.(1000 + $ticket->id)]);

        return $ticket;
    }
}
