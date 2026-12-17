<?php

namespace Database\Seeders;

use App\Enums\TicketStatus;
use App\Models\Merchant;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Database\Seeder;

class TicketSeeder extends Seeder
{
    public function run(): void
    {
        $nayan = User::where('email', 'nayan@payopsdesk.local')->firstOrFail();
        $neyamul = User::where('email', 'neyamul@payopsdesk.local')->firstOrFail();

        $ticket = $this->ticket(1001, 8050, 'chattogram-port-logistics', 'email', 'general', 'low', 'resolved', $neyamul,
            'Daily clearing report for Chattogram operations');
        $this->customer($ticket, 'Can we include the BEFTN trace number in the CSV we use to balance freight payments? — Abdulah Al Noman');
        $this->reply($ticket, 24, 'Select the detailed clearing export. The trace number is the column after the beneficiary bank.');
        $this->customer($ticket, 'Found it. We matched the entire batch, thanks.', 62);

        $ticket = $this->ticket(1002, 6194, '1f2320a1', 'telegram', 'qr_settlement', 'normal', 'resolved', $nayan,
            'BanglaQR callback missing at Amberkhana outlet');
        $this->customer($ticket, 'The Sylhet test terminal still shows BDT 3,700.00 as pending. Can you check RRN 634819115805?');
        $this->draft($ticket, 5, 'We are checking the test settlement against the original RRN. Please keep the receipt.', 'approved');
        $this->reply($ticket, 79, 'The second acknowledgement arrived. We matched it to the same sale at terminal SYL-AMB-03.');

        $ticket = $this->ticket(1003, 4198, '2adc4a56', 'api_alert', 'gateway_ipn', 'high', 'escalated', $nayan,
            'Duplicate IPN attempts a second ledger entry');
        $this->note($ticket, 0, 'Four delivery attempts for DMO-6927. The duplicate validation callback returned HTTP 500.');
        $this->reply($ticket, 16, 'The ledger rejected a duplicate entry. We are checking the callback handler before retrying.');
        $this->escalate($ticket, 82, 'ENG-409', 'linear', 'Replay the same valid IPN twice for DMO-6927. Check that the second write returns the existing receipt.');
        $this->note($ticket, 2990, 'Reproduced with the same val_id on two workers. Keep the uniqueness check in place.');

        $ticket = $this->ticket(1004, 2815, 'c9f10fd0', 'email', 'billing_stripe', 'normal', 'resolved', $neyamul,
            'USD 49 renewal declined on the backup plan');
        $this->customer($ticket, 'The backup plan still shows unpaid. Can we retry with a different card? — Farzana Islam');
        $this->draft($ticket, 9, 'Your bank has already approved the next attempt.', 'rejected', 'hallucination');
        $this->reply($ticket, 15, 'The last card was declined. Add your new card in billing, then pay the open invoice once.');
        $this->customer($ticket, 'The new card worked. We have the receipt now.', 123);

        $ticket = $this->ticket(1005, 2007, 'f44a2da2', 'telegram', 'mfs_checkout', 'high', 'investigating', $neyamul,
            'Second Nagad reversal on supplier payout');
        $this->customer($ticket, 'We received two reversal callbacks for DSB-6831 in sandbox. Which one should we reconcile? — Habibur Rahman Mishba');
        $this->draft($ticket, 7, 'Please reconcile both reversals.', 'edited', 'missed_edge_case',
            'Keep both callbacks for the audit trail. Reconcile once against NG53CD418E while we check the duplicate.');
        $this->note($ticket, 1910, 'Both callbacks carry the same original transaction ID. Compare the two settlement files.');

        $ticket = $this->ticket(1006, 1382, '6fec430b', 'api_alert', 'mfs_checkout', 'urgent', 'resolved', $nayan,
            'Delayed bKash confirmation for order DMC-8653');
        $this->note($ticket, 0, 'Execute Payment exceeded 30 seconds after the customer confirmed the debit.');
        $this->reply($ticket, 8, 'We have paused the retry for DMC-8653 while we query the original payment.');
        $this->escalate($ticket, 12, 'ENG-410', 'slack', 'Delay the execute response by 30 seconds. Confirm the reconciliation worker queries TR0027CW7461 only once.');
        $this->reply($ticket, 65, 'The original transaction completed for BDT 6,250.00. We updated the order without another debit.');

        $ticket = $this->ticket(1007, 748, '4b65d110', 'email', 'webhook_failure', 'normal', 'waiting_customer', $neyamul,
            'BEFTN return in the port payroll batch');
        $this->customer($ticket, 'One item in CPL-SAL-418 came back as R03. The other eleven salaries are credited.');
        $this->draft($ticket, 4, 'Send the corrected details through the retired bulk upload form.', 'rejected', 'stale_docs');
        $this->reply($ticket, 35, 'Please confirm the beneficiary branch and the last four digits through your secure portal. We only need the returned item.');

        $ticket = $this->ticket(1008, 513, 'sylhet-tea-direct', 'email', 'api_auth', 'low', 'open', null,
            'Signing key after sandbox credential rotation');
        $this->customer($ticket, 'I rotated our bKash sandbox credentials and the callback now returns 401. Does signing use the new key?');
        $this->draft($ticket, 4, 'Please confirm the sandbox merchant slug and key rotation time. Keep the signing key private.', 'pending');

        $ticket = $this->ticket(1009, 314, '9db0f1b2', 'api_alert', 'billing_stripe', 'urgent', 'escalated', $nayan,
            'Stripe dispute on annual hosting subscription');
        $this->note($ticket, 0, 'USD 349.00 disputed for service not received. Provisioning records show a retry.');
        $this->escalate($ticket, 3, 'ENG-411', 'linear', 'Compare provisioning logs for ch_3Qcd5V61 with the subscription activation email and the disputed period.');
        $this->draft($ticket, 7, 'We are assembling the activation history for the dispute. Please share the service delivery record through the support portal.', 'approved');

        $ticket = $this->ticket(1010, 232, 'be79018d', 'telegram', 'gateway_ipn', 'normal', 'waiting_customer', $neyamul,
            'Order total differs from the SSLCommerz callback');
        $this->customer($ticket, 'Our receipt says BDT 1,960.00. We expected BDT 1,950.00 for DMC-8707 after a voucher.');
        $this->draft($ticket, 9, 'Your team sent the wrong amount again.', 'rejected', 'wrong_tone');
        $this->reply($ticket, 17, 'Could you send the voucher breakdown for DMC-8707? The payment and the order differ by BDT 10.00.');

        $ticket = $this->ticket(1011, 148, 'eabc2331', 'api_alert', 'qr_settlement', 'high', 'investigating', $nayan,
            'BanglaQR settlement pending at Cumilla counter');
        $this->note($ticket, 0, 'Three settlement attempts for CUM-OPD-02. No acknowledgement from the acquirer.');
        $this->draft($ticket, 10, 'We will send a replacement settlement.', 'edited', 'missed_edge_case',
            'We are tracing the existing settlement for BDT 6,750.00 with the acquirer. Please do not collect a second payment.');
        $this->note($ticket, 77, 'RRN 635100217831 is present in the acquiring bank file. Waiting for the credit entry.');

        $ticket = $this->ticket(1012, 120, 'edfc1ab7', 'email', 'webhook_failure', 'high', 'escalated', $neyamul,
            'NPSB transfer rejected for a mapped branch');
        $this->customer($ticket, 'A BDT 145,000.00 transfer for CPL-719 failed the routing check. We used the same Eastern Bank branch as last week.');
        $this->reply($ticket, 12, 'We found a mismatch in the branch mapping. Please keep the transfer on hold until we confirm the route.');
        $this->escalate($ticket, 68, 'ENG-412', 'telegram', 'Load the Chattogram branch mapping for CPL-719 and compare the bank code with the NPSB routing directory.');

        $ticket = $this->ticket(1013, 79, 'a321ecf9', 'email', 'billing_stripe', 'normal', 'open', null,
            'Failed renewal for the USD 129 cloud plan');
        $this->customer($ticket, 'Our dashboard still shows an unpaid invoice after two attempts. Will it retry while we update billing?');
        $this->draft($ticket, 3, 'The invoice remains open after two attempts. Please update the payment method before retrying the invoice.', 'pending');

        $ticket = $this->ticket(1014, 49, 'fb2319c0', 'telegram', 'mfs_checkout', 'high', 'open', $neyamul,
            'Nagad reversed a rider disbursement');
        $this->customer($ticket, 'The rider did not receive BDT 4,800.00. We see REVERSED against DSB-6912. Should we pay again? — Mahmudul Hasan');
        $this->draft($ticket, 3, 'The reversal indicates a wallet limit. Please wait until we match the returned funds before sending another payout.', 'pending');

        $ticket = $this->ticket(1015, 25, 'c5db18a2', 'api_alert', 'gateway_ipn', 'high', 'investigating', $nayan,
            'SSLCommerz IPN hash mismatch on lab invoices');
        $this->note($ticket, 0, 'Signature check failed on all three callbacks for PD-CUM-2048. Hold fulfilment until the transaction is validated.');
        $this->draft($ticket, 2, 'We are checking the store configuration for PD-CUM-2048. Please keep the invoice pending until we verify the payment.', 'approved');
        $this->note($ticket, 9, 'Naimur Hasan confirmed this came from the Cumilla counter. Compare the signed fields before checking the store key.');

        $ticket = $this->ticket(1016, 7, '9f8a2c1d', 'telegram', 'mfs_checkout', 'urgent', 'open', $nayan,
            'bKash debited customer but order is still pending');
        $this->customer($ticket, 'The customer paid BDT 1,450.00 for DMC-8841 and received a debit SMS. Our checkout timed out and the order is still unpaid. Can you check before we ask them to retry? — Rakibul Hasan');
        $this->note($ticket, 2, 'Two attempts recorded for TR0011A8F6492. Check Query Payment Status against the original payment ID before allowing a retry.');
        $this->draft($ticket, 3, 'We are checking the original bKash transaction for DMC-8841. Please hold off on another payment while we confirm the debit.', 'pending');
    }

    private function ticket(int $number, int $age, string $source, string $channel, string $category,
        string $priority, string $status, ?User $assignee, string $subject): Ticket
    {
        $event = str_contains($source, '-') ? null : WebhookEvent::where('event_uid', 'evt_'.$source)->firstOrFail();
        $merchantId = $event->merchant_id ?? Merchant::where('slug', $source)->firstOrFail()->id;

        return Ticket::create([
            'reference' => 'PO-'.$number,
            'merchant_id' => $merchantId,
            'webhook_event_id' => $event?->id,
            'assignee_id' => $assignee?->id,
            'channel' => $channel,
            'category' => $category,
            'priority' => $priority,
            'status' => $status,
            'subject' => $subject,
            'created_at' => now()->subMinutes($age),
            'updated_at' => now()->subMinutes($age),
        ]);
    }

    private function customer(Ticket $ticket, string $body, int $minute = 0): void
    {
        $this->message($ticket, $minute, 'customer', 'public', $body);
    }

    private function note(Ticket $ticket, int $minute, string $body): void
    {
        $this->message($ticket, $minute, 'agent', 'internal', $body);
    }

    private function reply(Ticket $ticket, int $minute, string $body): void
    {
        $this->message($ticket, $minute, 'agent', 'public', $body);
    }

    private function draft(Ticket $ticket, int $minute, string $body, string $status,
        ?string $reason = null, ?string $edited = null): void
    {
        $this->message($ticket, $minute, 'ai_draft', 'internal', $body, [
            'ai_review_status' => $status,
            'ai_failure_reason' => $status === 'pending' ? null : ($reason ?? 'none'),
            'edited_body' => $edited,
            'updated_at' => $ticket->created_at->addMinutes($minute + ($status === 'pending' ? 0 : 3)),
        ]);

        if (in_array($status, ['approved', 'edited'], true)) {
            $this->reply($ticket, $minute + 3, $edited ?? $body);
        }
    }

    /** @param array<string, mixed> $review */
    private function message(Ticket $ticket, int $minute, string $author, string $visibility, string $body, array $review = []): void
    {
        $time = $ticket->created_at->addMinutes($minute);
        $ticket->messages()->create($review + [
            'author_type' => $author,
            'author_id' => $author === 'customer' || ($review['ai_review_status'] ?? '') === 'pending' ? null : $ticket->assignee_id,
            'visibility' => $visibility,
            'body' => $body,
            'created_at' => $time,
            'updated_at' => $time,
        ]);

        if ($author === 'agent' && $visibility === 'public') {
            $ticket->first_response_at ??= $time;
        }
        if ($ticket->status === TicketStatus::Resolved) {
            $ticket->resolved_at = $time;
        }
        $ticket->updated_at = $time;
        $ticket->save();
    }

    private function escalate(Ticket $ticket, int $minute, string $ref, string $target, string $steps): void
    {
        $time = $ticket->created_at->addMinutes($minute);
        $ticket->escalationLogs()->create([
            'target' => $target,
            'external_ref' => $ref,
            'delivery_status' => 'logged_dry_run',
            'payload_sent' => [
                'title' => $ticket->subject,
                'ticket_reference' => $ticket->reference,
                'merchant' => $ticket->merchant->name,
                'reproduction_steps' => $steps,
                'webhook' => $ticket->webhookEvent?->only(['event_uid', 'event_type', 'http_status', 'request_payload']),
            ],
            'created_at' => $time,
            'updated_at' => $time,
        ]);
        $ticket->update(['escalated_issue_ref' => $ref, 'updated_at' => $time]);
    }
}
