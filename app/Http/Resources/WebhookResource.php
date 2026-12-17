<?php

namespace App\Http\Resources;

use App\Enums\WebhookSource;
use App\Models\WebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin WebhookEvent */
class WebhookResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event_uid' => $this->event_uid,
            'merchant' => $this->merchant->only('id', 'name', 'environment'),
            'source' => $this->source,
            'event_type' => $this->event_type,
            'http_status' => $this->http_status,
            'signature_valid' => $this->signature_valid,
            'latency_ms' => $this->latency_ms,
            'attempt_count' => $this->attempt_count,
            'amount' => $this->amount(),
            'failed' => $this->isFailure(),
            'received_at' => $this->received_at->toISOString(),
        ];
    }

    private function amount(): ?string
    {
        $stripe = $this->source === WebhookSource::Stripe;
        $data = data_get($this->request_payload, 'data.object', $this->request_payload);
        $amount = $data['amount'] ?? $data['amount_due'] ?? $data['amount_paid'] ?? null;
        $currency = $data['currency'] ?? ($stripe ? 'USD' : 'BDT');

        if (! is_numeric($amount) || ! is_string($currency) || ! preg_match('/^[a-z]{3}$/iD', $currency)) {
            return null;
        }

        return strtoupper($currency).' '.number_format((float) $amount / ($stripe ? 100 : 1), 2);
    }
}
