<?php

namespace Database\Factories;

use App\Enums\WebhookSource;
use App\Models\Merchant;
use App\Models\WebhookEvent;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<WebhookEvent> */
class WebhookEventFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'event_uid' => 'evt_'.Str::lower(Str::random(14)),
            'merchant_id' => Merchant::factory(),
            'source' => WebhookSource::Bkash,
            'event_type' => 'bkash.payment.completed',
            'endpoint_url' => 'https://desk.payops.example/api/webhooks/ingest/bkash',
            'http_status' => 200,
            'signature_valid' => true,
            'latency_ms' => fake()->numberBetween(60, 800),
            'attempt_count' => 1,
            'request_headers' => ['Content-Type' => 'application/json'],
            'request_payload' => [
                'paymentID' => 'P'.fake()->numerify('##########'),
                'amount' => '1450.00',
                'currency' => 'BDT',
                'transactionStatus' => 'Completed',
            ],
            'response_body' => ['accepted' => true],
            'received_at' => now(),
        ];
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'event_type' => 'bkash.payment.execution_timeout',
            'http_status' => 504,
            'latency_ms' => 30000,
            'request_payload' => ['transactionStatus' => 'Pending', 'amount' => '1450.00', 'currency' => 'BDT'],
            'response_body' => ['error' => 'Execute Payment timed out.'],
        ]);
    }
}
