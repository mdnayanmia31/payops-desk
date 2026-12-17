<?php

namespace App\Services;

use App\Enums\EscalationTarget;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Support\Str;

class EscalationPayloadBuilder
{
    public function __construct(private readonly WebhookRedactor $redactor) {}

    /** @return array<string, mixed> */
    public function build(Ticket $ticket, EscalationTarget $target, string $steps, ?User $actor): array
    {
        $ticket->loadMissing(['merchant', 'webhookEvent']);
        $title = "[{$ticket->reference}] {$ticket->subject}";
        $url = route('tickets.show', $ticket);
        $reporter = $actor->name ?? 'Triage rule';
        $webhook = $ticket->webhookEvent ? $this->snippet($ticket->webhookEvent) : null;

        $description = implode("\n", [
            "**Merchant** {$ticket->merchant->name} ({$ticket->merchant->environment->value})",
            "**Priority** {$ticket->priority->value}",
            "**Reported by** {$reporter}",
            "[Open {$ticket->reference}]({$url})",
            '',
            '### Reproduction steps',
            $steps,
        ]);

        if ($webhook) {
            $json = json_encode($webhook, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $description .= "\n\n### Webhook\n~~~json\n{$json}\n~~~";
        }

        return [
            'target' => $target->value,
            'external_ref' => $ticket->escalated_issue_ref,
            'ticket_reference' => $ticket->reference,
            'url' => $url,
            'merchant' => $ticket->merchant->name,
            'priority' => $ticket->priority->value,
            'category' => $ticket->category->value,
            'reported_by' => $reporter,
            'reproduction_steps' => $steps,
            'webhook' => $webhook,
            'title' => $title,
            'description' => $description,
            'text' => Str::limit($title."\n".$description, 3800),
        ];
    }

    /** @return array<string, mixed> */
    private function snippet(WebhookEvent $event): array
    {
        $payload = $this->redactor->redact($event->request_payload);
        $encoded = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return [
            'event_uid' => $event->event_uid,
            'event_type' => $event->event_type,
            'source' => $event->source->value,
            'http_status' => $event->http_status,
            'signature_valid' => $event->signature_valid,
            'request_payload' => strlen($encoded) <= 2048 ? $payload : [
                'truncated' => true, 'excerpt' => Str::limit($encoded, 1600),
            ],
        ];
    }
}
