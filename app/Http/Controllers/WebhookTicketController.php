<?php

namespace App\Http\Controllers;

use App\Models\WebhookEvent;
use App\Services\TicketOpeningService;
use Illuminate\Http\RedirectResponse;

class WebhookTicketController extends Controller
{
    public function __invoke(WebhookEvent $webhookEvent, TicketOpeningService $service): RedirectResponse
    {
        $ticket = $service->fromWebhook($webhookEvent);
        if (! $ticket) {
            return back()->with('notice', [
                'level' => 'warning', 'message' => 'Only failed events can open a ticket.',
            ]);
        }

        return to_route('tickets.show', $ticket)->with('notice', [
            'message' => "{$ticket->reference} is linked to {$webhookEvent->event_uid}.",
        ]);
    }
}
