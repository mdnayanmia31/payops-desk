<?php

namespace App\Services;

use App\Models\WebhookEvent;
use Illuminate\Support\Facades\DB;

class WebhookReplayService
{
    public function replay(WebhookEvent $event): WebhookEvent
    {
        return DB::transaction(function () use ($event) {
            $event = WebhookEvent::lockForUpdate()->findOrFail($event->id);
            $attempt = $event->attempt_count + 1;

            $event->update([
                'attempt_count' => $attempt,
                'http_status' => $event->signature_valid ? 200 : 401,
                'latency_ms' => random_int(45, 350),
                'response_body' => [
                    'simulated' => true,
                    'attempt' => $attempt,
                    'received' => $event->signature_valid,
                    'message' => $event->signature_valid
                        ? 'Test delivery acknowledged. No payment was executed.'
                        : 'Invalid original signature. Delivery refused.',
                ],
            ]);

            return $event;
        }, attempts: 3);
    }
}
