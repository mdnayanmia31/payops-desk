<?php

namespace App\Services;

use App\Enums\EscalationTarget;
use App\Enums\MessageAuthor;
use App\Enums\MessageVisibility;
use App\Enums\TicketCategory;
use App\Enums\TicketChannel;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TriageRule;
use App\Models\WebhookEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketOpeningService
{
    public function __construct(
        private readonly TriageService $triage,
        private readonly EscalationService $escalations,
    ) {}

    /** @param array<string, mixed> $data */
    public function fromMessage(array $data): Ticket
    {
        return DB::transaction(function () use ($data) {
            $channel = TicketChannel::from($data['channel']);
            $rule = $this->triage->match($data['subject'], $channel, null);

            return $this->open([
                'merchant_id' => $data['merchant_id'],
                'subject' => $data['subject'],
                'channel' => $channel,
                'priority' => $data['priority'] ?? $rule->assign_priority ?? TicketPriority::Normal,
                'category' => $data['category'] ?? $rule->assign_category ?? TicketCategory::General,
            ], $data['body'], $rule);
        });
    }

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

            $rule = $event->signature_valid ? $this->triage->match($subject, TicketChannel::ApiAlert, $event) : null;
            if ($requireRule && ! $rule) {
                return null;
            }

            $note = "{$event->event_type} returned HTTP {$event->http_status} on attempt {$event->attempt_count}."
                .($rule ? " Matched rule “{$rule->name}”." : '');

            return $this->open([
                'merchant_id' => $event->merchant_id,
                'webhook_event_id' => $event->id,
                'subject' => $subject,
                'channel' => TicketChannel::ApiAlert,
                'priority' => $rule->assign_priority ?? TicketPriority::High,
                'category' => $rule->assign_category ?? $event->source->category(),
            ], $note, $rule);
        }, attempts: 3);
    }

    /** @param array<string, mixed> $attributes */
    private function open(array $attributes, string $body, ?TriageRule $rule): Ticket
    {
        // Allocate the human reference from the database sequence, even under concurrent intake.
        $ticket = Ticket::create([
            'reference' => (string) Str::ulid(),
            'status' => TicketStatus::Open,
        ] + $attributes);
        $ticket->update(['reference' => 'PO-'.(1000 + $ticket->id)]);

        $alert = $ticket->channel === TicketChannel::ApiAlert;
        $ticket->messages()->create([
            'author_type' => $alert ? MessageAuthor::Agent : MessageAuthor::Customer,
            'visibility' => $alert ? MessageVisibility::Internal : MessageVisibility::Public,
            'body' => $body,
        ]);

        if ($rule?->auto_escalate) {
            $this->escalations->escalate($ticket, EscalationTarget::Linear, "Matched “{$rule->name}”.\n{$body}", null);
            $ticket->refresh();
        }

        return $ticket;
    }
}
