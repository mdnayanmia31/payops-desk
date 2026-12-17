<?php

namespace App\Services;

use App\Enums\DeliveryStatus;
use App\Enums\EscalationTarget;
use App\Enums\TicketStatus;
use App\Models\EscalationLog;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EscalationService
{
    public function __construct(private readonly EscalationPayloadBuilder $payloads) {}

    public function escalate(Ticket $ticket, EscalationTarget $target, string $steps, ?User $actor): EscalationLog
    {
        $url = trim((string) config('services.payops_desk.escalation_webhook_url'));

        return DB::transaction(function () use ($ticket, $target, $steps, $actor, $url) {
            $ticket = Ticket::lockForUpdate()->findOrFail($ticket->id);
            $ticket->updated_at = now();
            $ticket->update([
                'status' => TicketStatus::Escalated,
                'resolved_at' => null,
                'escalated_issue_ref' => $ticket->escalated_issue_ref ?? 'ENG-'.(1000 + $ticket->id),
            ]);

            $log = $ticket->escalationLogs()->create([
                'target' => $target,
                'external_ref' => $ticket->escalated_issue_ref,
                'payload_sent' => $this->payloads->build($ticket, $target, $steps, $actor),
                'delivery_status' => $url === '' ? DeliveryStatus::LoggedDryRun : DeliveryStatus::Failed,
            ]);

            // Commit the audit record before contacting a relay, including during automatic triage.
            if ($url !== '') {
                DB::afterCommit(fn () => $this->deliver($url, $log));
            }

            return $log;
        });
    }

    private function deliver(string $url, EscalationLog $log): void
    {
        if (! in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true) || ! parse_url($url, PHP_URL_HOST)) {
            Log::warning('Invalid escalation relay URL.', ['log_id' => $log->id]);

            return;
        }

        try {
            $response = Http::asJson()->connectTimeout(2)->timeout(6)->withoutRedirecting()
                ->post($url, $log->payload_sent);
        } catch (ConnectionException) {
            Log::warning('Could not reach escalation relay.', ['log_id' => $log->id]);

            return;
        }

        if ($response->successful()) {
            $log->update(['delivery_status' => DeliveryStatus::Sent]);
        } else {
            Log::warning('Escalation relay refused delivery.', ['log_id' => $log->id, 'status' => $response->status()]);
        }
    }
}
