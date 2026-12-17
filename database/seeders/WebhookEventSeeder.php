<?php

namespace Database\Seeders;

use App\Models\Merchant;
use App\Models\WebhookEvent;
use Illuminate\Database\Seeder;

class WebhookEventSeeder extends Seeder
{
    public function run(): void
    {
        $merchants = Merchant::all()->keyBy('slug');
        $events = [
            ['9f8a2c1d', 9, 'dhaka-mart-commerce', 'bkash', 'bkash.payment.execution_timeout', 504, 30000, 2, [
                'paymentID' => 'TR0011A8F6492', 'trxID' => 'DTR8C49G2J', 'merchantInvoiceNumber' => 'DMC-8841',
                'amount' => '1450.00', 'payerReference' => '017****6832', 'intent' => 'sale',
                'transactionStatus' => 'Pending', 'customerDebited' => true,
            ], 'Execute Payment timed out after debit. Query the original payment ID before retrying.'],
            ['32acae60', 13, 'deshi-meds-online', 'nagad', 'nagad.checkout.completed', 200, 289, 1, [
                'orderId' => 'DMO-7194', 'paymentRefId' => 'NGD36JX103', 'amount' => '2360.00', 'status' => 'Success',
            ]],
            ['c5db18a2', 28, 'padma-diagnostics-ltd', 'sslcommerz', 'sslcommerz.ipn.validation_failed', 401, 96, 3, [
                'tran_id' => 'PD-CUM-2048', 'val_id' => '2612171141BD8QX', 'amount' => '28500.00',
                'status' => 'VALID', 'card_type' => 'VISA-City Bank', 'store_id' => 'padmacumilla', 'verify_key' => 'amount,currency,tran_id,val_id',
            ], 'IPN verification hash mismatch for the Cumilla store.'],
            ['74afbe10', 42, 'chattogram-port-logistics', 'npsb', 'npsb.transfer.completed', 200, 639, 1, [
                'rail' => 'NPSB', 'rrn' => '635104714632', 'amount' => '92000.00', 'beneficiaryBank' => 'BRAC Bank', 'status' => 'CREDITED',
            ]],
            ['fb2319c0', 57, 'deshi-meds-online', 'nagad', 'nagad.disbursement.reversed', 422, 1032, 2, [
                'disbursementId' => 'DSB-6912', 'originalTxnId' => 'NG83C0F125', 'receiver' => '018****7190',
                'amount' => '4800.00', 'status' => 'REVERSED', 'reason' => 'WALLET_LIMIT',
            ], 'Disbursement reversed to the merchant wallet after a recipient limit check.'],
            ['a321ecf9', 82, 'bengal-cloud-hosting', 'stripe', 'invoice.payment_failed', 200, 135, 1, [
                'id' => 'in_1TH1z8bCH03', 'object' => 'invoice', 'amount_due' => 12900, 'attempt_count' => 2,
                'subscription' => 'sub_12BDcloud42', 'status' => 'open', 'billing_reason' => 'subscription_cycle',
            ]],
            ['1441bcc7', 95, 'sylhet-tea-direct', 'bkash', 'bkash.payment.completed', 200, 433, 1, [
                'paymentID' => 'TR0017AE22B1', 'merchantInvoiceNumber' => 'STD-1256',
                'amount' => '1870.00', 'transactionStatus' => 'Completed', 'trxID' => 'DTR02KF915',
            ]],
            ['edfc1ab7', 124, 'chattogram-port-logistics', 'npsb', 'npsb.transfer.rejected', 422, 445, 1, [
                'rail' => 'NPSB', 'rrn' => '635103541790', 'batchId' => 'CPL-719', 'beneficiaryBank' => 'Eastern Bank',
                'beneficiaryAccount' => '****4051', 'amount' => '145000.00', 'reasonCode' => 'ROUTING_MISMATCH',
            ], 'Beneficiary branch routing number does not match the selected bank.'],
            ['eabc2331', 155, 'padma-diagnostics-ltd', 'banglaqr', 'banglaqr.settlement.timeout', 504, 15000, 3, [
                'merchantId' => 'PD-CUM-02', 'terminalId' => 'CUM-OPD-02', 'rrn' => '635100217831',
                'amount' => '6750.00', 'acquirer' => 'Dutch-Bangla Bank', 'settlementStatus' => 'PENDING',
            ], 'Settlement acknowledgement missing for the Cumilla outpatient counter.'],
            ['81f629d9', 181, 'deshi-meds-online', 'sslcommerz', 'sslcommerz.ipn.validated', 200, 312, 1, [
                'tran_id' => 'DMO-7188', 'val_id' => '26121707380D6CM', 'amount' => '1360.00', 'card_type' => 'BKASH-BKash', 'status' => 'VALID',
            ]],
            ['be79018d', 239, 'dhaka-mart-commerce', 'sslcommerz', 'sslcommerz.ipn.validation_failed', 400, 164, 2, [
                'tran_id' => 'DMC-8707', 'val_id' => '2612170148D8T92', 'currency_amount' => '1960.00',
                'amount' => '1950.00', 'card_type' => 'Master Card-EBL', 'status' => 'VALID',
            ], 'Received amount differs from the order total by BDT 10.00.'],
            ['9db0f1b2', 316, 'bengal-cloud-hosting', 'stripe', 'charge.dispute.created', 200, 121, 1, [
                'id' => 'dp_1TD1Kq89zL', 'object' => 'dispute', 'charge' => 'ch_3Qcd5V61',
                'amount' => 34900, 'reason' => 'product_not_received', 'status' => 'needs_response',
            ]],
            ['fd60cd04', 420, 'padma-diagnostics-ltd', 'sslcommerz', 'sslcommerz.ipn.validated', 200, 312, 1, [
                'tran_id' => 'PD-CUM-2027', 'amount' => '15200.00', 'card_type' => 'VISA-BRAC Bank', 'status' => 'VALID',
            ]],
            ['032c12e9', 530, 'sylhet-tea-direct', 'bkash', 'bkash.checkout.authorization_failed', 401, 92, 1, [
                'merchantInvoiceNumber' => 'STD-1209', 'amount' => '950.00', 'transactionStatus' => 'Initiated', 'mode' => '0011',
            ], 'Signature does not match the sandbox signing key.'],
            ['b3ac425e', 635, 'dhaka-mart-commerce', 'nagad', 'nagad.checkout.completed', 200, 515, 1, [
                'orderId' => 'DMC-8698', 'paymentRefId' => 'NGV71D503', 'amount' => '4780.00', 'status' => 'Success',
            ]],
            ['4b65d110', 770, 'chattogram-port-logistics', 'npsb', 'beftn.clearing.rejected', 422, 711, 1, [
                'rail' => 'BEFTN', 'batchId' => 'CPL-SAL-418', 'traceNumber' => '115270001117592', 'entries' => 12,
                'amount' => '785000.00', 'returnCode' => 'R03',
            ], 'One account could not be located in the clearing file.'],
            ['c67cc770', 1010, 'bengal-cloud-hosting', 'stripe', 'invoice.paid', 200, 213, 1, [
                'id' => 'in_1TH28CD98', 'object' => 'invoice', 'amount_paid' => 7900, 'status' => 'paid',
            ]],
            ['6fec430b', 1390, 'dhaka-mart-commerce', 'bkash', 'bkash.payment.execution_timeout', 504, 30000, 1, [
                'paymentID' => 'TR0027CW7461', 'trxID' => 'DTS6CG891D', 'merchantInvoiceNumber' => 'DMC-8653',
                'amount' => '6250.00', 'transactionStatus' => 'Pending', 'customerDebited' => true,
            ], 'No response from Execute Payment within 30 seconds.'],
            ['1fab67db', 1600, 'deshi-meds-online', 'banglaqr', 'banglaqr.settlement.completed', 200, 298, 1, [
                'merchantId' => 'DMO-DHK-01', 'rrn' => '635001234581', 'amount' => '8350.00', 'settlementStatus' => 'SETTLED',
            ]],
            ['f44a2da2', 2010, 'sylhet-tea-direct', 'nagad', 'nagad.disbursement.reversed', 500, 1235, 3, [
                'disbursementId' => 'DSB-6831', 'originalTxnId' => 'NG53CD418E', 'amount' => '12700.00',
                'receiver' => '016****1578', 'status' => 'REVERSED',
            ], 'Reversal received twice. Ledger reconciliation failed.'],
            ['baa1bef1', 2500, 'dhaka-mart-commerce', 'bkash', 'bkash.payment.completed', 200, 421, 1, [
                'paymentID' => 'TR0018AF9319', 'merchantInvoiceNumber' => 'DMC-8644', 'amount' => '5200.00',
                'trxID' => 'DTAH7CG402', 'transactionStatus' => 'Completed',
            ]],
            ['c9f10fd0', 2820, 'bengal-cloud-hosting', 'stripe', 'payment_intent.payment_failed', 400, 135, 1, [
                'id' => 'pi_3T8YHj4wB', 'object' => 'payment_intent', 'amount' => 4900, 'status' => 'requires_payment_method',
                'last_payment_error' => ['code' => 'card_declined', 'decline_code' => 'insufficient_funds'],
            ], 'The renewal card was declined.'],
            ['67d20536', 3790, 'chattogram-port-logistics', 'npsb', 'beftn.clearing.completed', 200, 431, 1, [
                'rail' => 'BEFTN', 'batchId' => 'CPL-FRT-289', 'entries' => 7, 'amount' => '394000.00', 'status' => 'SETTLED',
            ]],
            ['2adc4a56', 4200, 'deshi-meds-online', 'sslcommerz', 'sslcommerz.ipn.validation_failed', 500, 4096, 4, [
                'tran_id' => 'DMO-6927', 'val_id' => '26121193241F83', 'amount' => '3120.00', 'card_type' => 'NAGAD-Nagad',
                'status' => 'VALID',
            ], 'Duplicate validation callback attempted a second ledger write.'],
            ['233ac591', 5220, 'padma-diagnostics-ltd', 'banglaqr', 'banglaqr.settlement.completed', 200, 225, 1, [
                'merchantId' => 'PD-CUM-01', 'amount' => '5900.00', 'rrn' => '634902012979', 'settlementStatus' => 'SETTLED',
            ]],
            ['1f2320a1', 6200, 'sylhet-tea-direct', 'banglaqr', 'banglaqr.settlement.timeout', 504, 15000, 2, [
                'merchantId' => 'STD-SYL-01', 'terminalId' => 'SYL-AMB-03', 'amount' => '3700.00',
                'rrn' => '634819115805', 'settlementStatus' => 'PENDING',
            ], 'Settlement callback was not received within the test window.'],
            ['dd83172a', 7480, 'padma-diagnostics-ltd', 'nagad', 'nagad.checkout.completed', 200, 420, 1, [
                'orderId' => 'PD-CUM-1970', 'paymentRefId' => 'NG73DA102R', 'amount' => '3600.00', 'status' => 'Success',
            ]],
            ['7f31b9d8', 9600, 'bengal-cloud-hosting', 'stripe', 'payment_intent.succeeded', 200, 184, 1, [
                'id' => 'pi_3Thf78Cz19', 'object' => 'payment_intent', 'amount' => 19900, 'status' => 'succeeded',
            ]],
        ];

        foreach ($events as $event) {
            [$uid, $minutes, $slug, $rail, $type, $status, $latency, $attempts, $data] = $event;
            $merchant = $merchants[$slug];
            $received = now()->subMinutes($minutes);
            $stripe = $rail === 'stripe';
            $payload = $stripe ? [
                'id' => 'evt_'.$uid, 'type' => $type, 'created' => $received->timestamp,
                'data' => ['object' => $data + ['customer' => $merchant->stripe_customer_id, 'currency' => 'usd']],
            ] : ['event_type' => $type, 'currency' => 'BDT'] + $data;

            WebhookEvent::create([
                'merchant_id' => $merchant->id,
                'event_uid' => 'evt_'.$uid,
                'source' => $rail,
                'event_type' => $type,
                'endpoint_url' => 'https://desk.payops.example/api/webhooks/ingest/'.$rail,
                'http_status' => $status,
                'signature_valid' => $status !== 401,
                'latency_ms' => $latency,
                'attempt_count' => $attempts,
                'request_headers' => [
                    'Content-Type' => 'application/json',
                    'X-Merchant-Slug' => $slug,
                    ($stripe ? 'Stripe-Signature' : 'X-PayOps-Signature') => '[redacted]',
                ],
                'request_payload' => $payload,
                'response_body' => isset($event[9]) ? ['error' => $event[9]] : ['received' => true],
                'received_at' => $received,
                'created_at' => $received,
                'updated_at' => $received->addSeconds(30 * ($attempts - 1)),
            ]);
        }
    }
}
