<?php

namespace App\Services;

use App\Enums\WebhookSource;
use App\Models\Merchant;
use App\Models\Ticket;
use App\Models\WebhookEvent;
use Illuminate\Support\Facades\DB;

class WebhookIngestionService
{
    public function __construct(
        private readonly WebhookRedactor $redactor,
        private readonly TicketOpeningService $tickets,
    ) {}

    /**
     * @param  array<string, mixed>  $metadata
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     * @return array{WebhookEvent, Ticket|null}
     */
    public function ingest(Merchant $merchant, WebhookSource $source, bool $verified, array $metadata, array $payload, array $headers): array
    {
        return DB::transaction(function () use ($merchant, $source, $verified, $metadata, $payload, $headers) {
            // An unsigned delivery must never reserve a provider's idempotency key.
            $uid = $verified && isset($metadata['event_uid']) ? $metadata['event_uid'] : 'evt_'.bin2hex(random_bytes(10));
            $status = $verified ? ($metadata['http_status'] ?? 200) : 401;
            $response = $verified
                ? ($metadata['response_body'] ?? ['received' => $status < 400])
                : ['error' => 'Invalid webhook signature.'];
            $payload = $this->redactor->redact($payload);

            $event = WebhookEvent::firstOrCreate(['event_uid' => $uid], [
                'merchant_id' => $merchant->id,
                'source' => $source,
                'event_type' => $metadata['event_type'],
                'endpoint_url' => $metadata['endpoint_url'] ?? route('webhooks.ingest', $source),
                'http_status' => $status,
                'signature_valid' => $verified,
                'latency_ms' => $metadata['latency_ms'] ?? 0,
                'attempt_count' => 1,
                'request_headers' => $headers,
                'request_payload' => $payload,
                'response_body' => $this->redactor->redact($response),
                'received_at' => now(),
            ]);

            if (! $event->wasRecentlyCreated) {
                abort_if(
                    $event->merchant_id !== $merchant->id
                    || $event->source !== $source
                    || ! $event->signature_valid
                    || json_encode($this->ordered($event->request_payload)) !== json_encode($this->ordered($payload)),
                    409, 'Event ID conflict.'
                );

                return [$event, $event->tickets()->oldest('id')->first()];
            }

            $ticket = $verified && $event->isFailure()
                ? $this->tickets->fromWebhook($event, requireRule: true, subject: $metadata['subject'] ?? null)
                : null;

            return [$event, $ticket];
        }, attempts: 3);
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private function ordered(array $data): array
    {
        // Retries may reorder object fields. Preserve the order of list entries and the types of payment identifiers.
        if (! array_is_list($data)) {
            ksort($data, SORT_STRING);
        }

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->ordered($value);
            }
        }

        return $data;
    }
}
