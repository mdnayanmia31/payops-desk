<?php

namespace App\Http\Requests;

use App\Enums\WebhookSource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use JsonException;

class IngestWebhookRequest extends FormRequest
{
    /** @var array<string, mixed> */
    private array $payload;

    protected function prepareForValidation(): void
    {
        $body = $this->getContent();
        abort_if(strlen($body) > 262144, 413, 'Webhook body exceeds 256 KiB.');

        try {
            $decoded = json_decode($body, true, 48, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
            // Exponents outside PHP's finite range decode to INF and cannot be stored as JSON.
            json_encode($decoded, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages(['payload' => 'Expected a valid JSON object.']);
        }

        if (! is_array($decoded) || array_is_list($decoded)) {
            throw ValidationException::withMessages(['payload' => 'Expected a JSON object with an event type.']);
        }

        $this->payload = $decoded;
    }

    /** @return array<string, mixed> */
    public function validationData(): array
    {
        $stripe = $this->route('source') === WebhookSource::Stripe;

        return [
            'merchant_slug' => $this->header('X-Merchant-Slug'),
            'event_type' => $this->payload['event_type'] ?? $this->payload['type'] ?? null,
            'event_uid' => $this->payload['event_uid'] ?? ($stripe ? $this->payload['id'] ?? null : null),
            ...array_intersect_key($this->payload, array_flip(['http_status', 'latency_ms', 'endpoint_url', 'response_body', 'subject'])),
        ];
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'merchant_slug' => ['required', 'string', 'max:120', 'alpha_dash:ascii'],
            'event_type' => ['required', 'string', 'max:150', 'regex:/^[a-zA-Z0-9_.:-]+$/D'],
            'event_uid' => ['nullable', 'string', 'max:128', 'regex:/^[a-zA-Z0-9_-]+$/D'],
            'http_status' => ['sometimes', 'integer', 'between:100,599'],
            'latency_ms' => ['sometimes', 'integer', 'between:0,2147483647'],
            'endpoint_url' => ['sometimes', 'url:http,https', 'max:2048', 'not_regex:/[?#@]/'],
            'response_body' => ['sometimes', 'array'],
            'subject' => ['sometimes', 'string', 'max:200', 'not_regex:/\x00/'],
        ];
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return $this->payload;
    }

    /** @return array<string, string> */
    public function auditHeaders(): array
    {
        $headers = [];
        foreach (['Content-Type', 'X-Merchant-Slug', 'X-Request-Id'] as $name) {
            if ($value = $this->header($name)) {
                $headers[$name] = mb_substr($value, 0, 255);
            }
        }
        foreach (['X-PayOps-Signature', 'Stripe-Signature'] as $name) {
            if ($this->hasHeader($name)) {
                $headers[$name] = '[redacted]';
            }
        }

        return $headers;
    }
}
