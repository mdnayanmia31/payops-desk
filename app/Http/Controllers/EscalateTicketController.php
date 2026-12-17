<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryStatus;
use App\Enums\EscalationTarget;
use App\Http\Requests\EscalateTicketRequest;
use App\Models\Ticket;
use App\Services\EscalationService;
use Illuminate\Http\RedirectResponse;

class EscalateTicketController extends Controller
{
    public function __invoke(EscalateTicketRequest $request, Ticket $ticket, EscalationService $service): RedirectResponse
    {
        $log = $service->escalate(
            $ticket,
            EscalationTarget::from($request->validated('target')),
            $request->validated('reproduction_steps'),
            $request->user(),
        );

        $outcome = match ($log->delivery_status) {
            DeliveryStatus::LoggedDryRun => 'saved locally. No relay is configured.',
            DeliveryStatus::Sent => 'sent to the engineering relay.',
            DeliveryStatus::Failed => 'saved, but delivery to the relay failed. You can retry from this ticket.',
        };

        return back()->with('notice', [
            'level' => $log->delivery_status === DeliveryStatus::Failed ? 'warning' : 'success',
            'message' => "{$log->external_ref} {$outcome}",
        ]);
    }
}
