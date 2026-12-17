<?php

namespace App\Http\Controllers;

use App\Enums\WebhookSource;
use App\Http\Requests\IngestWebhookRequest;
use App\Models\Merchant;
use App\Services\WebhookIngestionService;
use App\Services\WebhookSignatureVerifier;
use Illuminate\Http\JsonResponse;

class IngestWebhookController extends Controller
{
    public function __invoke(
        IngestWebhookRequest $request,
        WebhookSource $source,
        WebhookSignatureVerifier $verifier,
        WebhookIngestionService $ingestion,
    ): JsonResponse {
        $merchant = Merchant::where('slug', $request->validated('merchant_slug'))->first();

        if (! $merchant) {
            return response()->json(['message' => 'Unknown merchant.'], 404);
        }

        $valid = $verifier->verify(
            $source, $request->getContent(), $merchant->webhook_secret,
            $request->header('X-PayOps-Signature'), $request->header('Stripe-Signature'),
        );

        [$event, $ticket] = $ingestion->ingest(
            $merchant, $source, $valid, $request->validated(), $request->payload(), $request->auditHeaders(),
        );

        return response()->json(array_filter([
            'event_uid' => $event->event_uid,
            'signature_valid' => $event->signature_valid,
            'ticket_reference' => $ticket?->reference,
        ], fn ($value) => $value !== null), $valid ? ($event->wasRecentlyCreated ? 201 : 200) : 401);
    }
}
