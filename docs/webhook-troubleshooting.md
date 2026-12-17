# Webhook troubleshooting runbook

[Documentation](../README.md#documentation) · For support engineers and developers integrating a payment rail

**Check two results.** The response to `POST /api/webhooks/ingest/{source}` tells you what PayOps Desk did with the request. The HTTP code in **Webhooks** is the recorded delivery status. The event type and payment details tell you what happened to the transaction. For example, PayOps Desk can return `201` while storing a bKash `504`.

## First checks

L1 can collect the reference and find the existing ticket. L2 can compare the signed request with the provider record. For L3, include the smallest reproducible case and the redacted response.

1. Record the merchant slug, source, event ID, payment reference and time. The UI uses Dhaka time. Keep keys and unmasked payment details out of tickets.
2. In **Webhooks**, search by the returned `event_uid`. Open the row and check **Signature**, **Attempts**, **Request payload** and **Response body**. Save the original result before replaying. A simulation replaces the recorded response, status and latency.
3. Check for a **View PO-…** link before opening a new ticket. An automatic ticket requires a verified failure and an active matching rule. The first active match wins.

| Source | Example in a fresh demo | First thing to check |
| --- | --- | --- |
| `bkash` | `evt_9f8a2c1d` · checkout timeout | Match `paymentID` and `merchantInvoiceNumber` to the original debit. |
| `nagad` | `evt_fb2319c0` · reversed disbursement | Compare `originalTxnId` and `disbursementId` with the wallet return record. |
| `sslcommerz` | `evt_c5db18a2` · IPN validation failure | Check the store and `tran_id`. Verify the gateway's IPN separately from the PayOps signature. |
| `banglaqr` | `evt_eabc2331` · settlement timeout | Trace the receipt reference `rrn` and terminal with the acquiring bank. |
| `npsb` | `evt_edfc1ab7` · routing mismatch | Check the bank and branch mapping. For BEFTN, see `evt_4b65d110` and its `traceNumber`. |
| `stripe` | `evt_a321ecf9` · failed renewal | Inspect `data.object.id`, invoice status and attempt count. |

```mermaid
flowchart TD
    Start["Read the API response"] --> Code{"Ingest code?"}
    Code -->|401| Auth["Check signed bytes, key and timestamp"]
    Code -->|409| Collision["Compare the original ID and payment details"]
    Code -->|200| Retry["Find the existing event"]
    Code -->|201| Stored["Read the recorded HTTP code and event type"]
    Retry --> Stored
    Stored --> Failed{"Delivery or payment failed?"}
    Failed -->|No| Done["Confirm the order outcome"]
    Failed -->|Yes| Ticket["Open Ticket or use the linked ticket"]
    Ticket --> Need{"What needs checking?"}
    Need -->|Delivery| Replay["Save evidence, then simulate replay"]
    Need -->|Payment| Trace["Trace the original transaction"]
    Replay --> Bug{"Reproducible software fault?"}
    Trace --> Bug
    Bug -->|Yes| Escalate["Escalate with redacted evidence"]
    Bug -->|No| Update["Update the merchant and track the outcome"]
```

**Other responses.** Check the source and merchant for `404`. Keep the body within 256 KiB for `413`. Read `errors` for `422`, including an absent slug, a missing event type or malformed JSON. For `429`, pause and respect the retry delay. The route uses `throttle:120,1`.

## Local reproduction setup

Use a [fresh local demo](../README.md#run-locally) with the default rules and an empty escalation URL. Run the following in Bash and keep the same terminal for all cases. These keys belong only to the demo. The local rails use a PayOps JSON envelope. Stripe accepts its timestamped signature format.

```bash
api=http://127.0.0.1:8000/api/webhooks/ingest
payops_hmac() {
  php -r 'echo hash_hmac("sha256", $argv[1], $argv[2]);' "$1" "$2"
}
send_bkash() {
  curl -sS -w '\nHTTP %{http_code}\n' "$api/bkash" \
    -H 'Content-Type: application/json' -H 'X-Merchant-Slug: dhaka-mart-commerce' \
    -H "X-PayOps-Signature: $(payops_hmac "$1" demo-dhakamart-key)" --data-binary "$1"
}
send_stripe() {
  curl -sS -w '\nHTTP %{http_code}\n' "$api/stripe" \
    -H 'Content-Type: application/json' -H 'X-Merchant-Slug: bengal-cloud-hosting' \
    -H "Stripe-Signature: t=$2,v1=$(payops_hmac "$2.$1" demo-bengalcloud-key)" --data-binary "$1"
}
timeout='{"event_uid":"evt_ops_8842","event_type":"bkash.payment.execution_timeout","merchantInvoiceNumber":"DMC-8842","amount":"1450.00","currency":"BDT","http_status":504,"latency_ms":30000}'
invoice='{"id":"evt_ops_renewal","type":"invoice.payment_failed","data":{"object":{"amount_due":12900,"currency":"usd","status":"open"}}}'
```

### 1. Invalid HMAC signature · 401

**Recognize.** The response contains `signature_valid: false`. Search for its generated ID. The inspector shows **Invalid** and `401`. The submitted provider ID remains available for a verified delivery.

**Cause.** The SHA-256 HMAC of the exact body under this merchant's secret differs from `X-PayOps-Signature`. Signing with another key, adding a newline or reformatting JSON after signing changes the digest.

**Reproduce.** Sign a body with a trailing space but send the body without it. Then send the correct version.

```bash
bad=$(payops_hmac "$timeout " demo-dhakamart-key)
curl -sS -w '\nHTTP %{http_code}\n' "$api/bkash" \
  -H 'Content-Type: application/json' -H 'X-Merchant-Slug: dhaka-mart-commerce' \
  -H "X-PayOps-Signature: $bad" --data-binary "$timeout"
send_bkash "$timeout"
```

**Fix and verify.** Match `X-Merchant-Slug` to its secret. Serialize once, sign those bytes, and send those same bytes. The first call returns `401` and opens no ticket. The corrected call returns `201` on first acceptance and includes a ticket reference. Simulating replay of the invalid record still gives `401`.

**Merchant message**

> We could not verify the payment notification. Please ask your integration team to check the signing settings and resend the original notification.

### 2. Stale Stripe timestamp · 401

**Recognize.** The inspector shows a Stripe event with an invalid signature. PayOps masks `Stripe-Signature` and uses the same error for bad digests and timestamps. Compare the sender's timestamp with receipt time using its delivery log.

**Cause.** Stripe signs `timestamp.raw_body`. The verifier needs one numeric `t` and a matching `v1`. A timestamp more than 300 seconds in the past or future fails even with the correct digest.

**Reproduce.** Sign once with a timestamp ten minutes old and once with the current time.

```bash
send_stripe "$invoice" "$(($(date +%s) - 600))"
send_stripe "$invoice" "$(date +%s)"
```

**Fix and verify.** Synchronize the sender clock. Request a fresh signed delivery from Stripe. For an adapter you control, regenerate both `t` and `v1` for the retry. Expect `401` followed by `201` for the first verified event. Multiple `v1` values are accepted during key rotation.

**Merchant message**

> The notification arrived outside the time window we can verify. Please resend the notification from Stripe and keep the original payment reference.

### 3. Same signed event received again · 200

**Recognize.** There is one row for `evt_ops_8842`. The API returns the existing event ID and linked ticket reference. The inspector still shows the original delivery status. Its attempt count stays unchanged.

**Cause.** The verified ID, merchant, source and redacted payload match a saved event. Object keys may arrive in another order. Every request still needs a signature for its own bytes.

**Reproduce.** Send the same signed timeout twice.

```bash
send_bkash "$timeout"
send_bkash "$timeout"
```

**Fix and verify.** Treat `200` as acknowledgment and stop retrying. After case 1 both calls return `200`. If starting here, the first returns `201`. Check that the ticket reference is the same and no second alert appeared.

**Merchant message**

> We received the same notification again and matched it to the existing case. You do not need to submit another payment.

### 4. Event ID reused for different details · 409

**Recognize.** The API returns `{"message":"Event ID conflict."}`. The inspector has only the original event. The rejected request creates no row, so compare it using the sender's records.

**Cause.** Event IDs are unique across merchants and rails. Changing the amount, an order ID's type or the order of array items changes the stored meaning. A different merchant or source also conflicts.

**Reproduce.** Establish the first event, then sign a changed amount with the same ID.

```bash
send_bkash "$timeout"
send_bkash "${timeout/1450.00/28500.00}"
```

**Fix and verify.** For a retry, restore the original details and sign them again. Use a new unique ID only for a genuinely distinct provider event. Investigate unexpected changes before resubmitting. Confirm the second call returns `409` and the original still shows BDT 1,450.00.

**Merchant message**

> This notification reused a reference with different payment details. Please confirm the original order number and amount so we can match the correct record.

### 5. Payment failed despite successful delivery · recorded 200

**Recognize.** Under **Webhooks**, choose **All failures** and **Stripe**. Open `evt_a321ecf9`. Its recorded status is `200`, its type is `invoice.payment_failed`, and the invoice is open.

**Cause.** The notification reached its destination. It reports a failed renewal. PayOps also counts types containing `failed`, `timeout`, `reversed`, `rejected` or `dispute` as failures, regardless of HTTP status.

**Reproduce.** Send the signed invoice fixture and search for `evt_ops_renewal`.

```bash
send_stripe "$invoice" "$(date +%s)"
```

**Fix and verify.** Confirm the inspector shows **Verified**, `200` and USD 129.00. The demo Stripe rule covers disputes, so this new invoice has **Open ticket** until someone links it. Open the ticket, check the provider's invoice and failure reason, and confirm the next step with the merchant. Replaying a notification cannot collect the invoice.

**Merchant message**

> We received the billing update, but the renewal payment failed. Please check the invoice and payment method before attempting the renewal again.

### 6. Gateway timeout · recorded 504

**Recognize.** In the demo, `evt_9f8a2c1d` shows **Verified**, `504`, 30,000 ms and a pending bKash transaction with `customerDebited` set to `true`. It links to `PO-1016`.

**Cause.** The checkout service timed out waiting for Execute Payment after a reported debit. The timeout alone cannot establish the final payment outcome.

**Reproduce.** Open the seeded event. Save the request, response and original attempt count. On the demo only, choose **Simulate replay**. Check that attempts increase from 2 to 3 and the response has `simulated: true`.

**Fix and verify.** Check the original `paymentID` in the provider's transaction history and reconcile it with `DMC-8841`. Keep the case open if the result is uncertain. The simulated delivery now shows `200`, but the timeout event type still appears under **All failures**. [Escalate](ai-review-and-escalation.md#escalate-a-reproducible-bug) a reproducible reconciliation fault.

**Merchant message**

> The checkout timed out after the customer reported a debit. Please hold off on collecting again while we check the original payment.

### 7. Ticket and webhook belong to different merchants

**Recognize.** The ticket shows “Choose a failed event from this merchant.” The original link remains in place. This is a ticket validation error. No new webhook appears.

**Cause.** A link must point to a failed event owned by the ticket's merchant. The same check blocks an unknown ID or a successful event.

**Reproduce.**

1. Open `PO-1016` for Dhaka Mart Commerce. Under **Linked webhook**, choose **Change**.
2. Enter `evt_c5db18a2` from Padma Diagnostics Ltd in **Event ID**. Choose **Link webhook**.
3. Read the validation message and cancel. Confirm the link is still `evt_9f8a2c1d`. An authenticated `PATCH /tickets/16` with `Accept: application/json` and `{"event_uid":"evt_c5db18a2"}` returns `422`. The browser form displays the error inline.

**Fix and verify.** Check the merchant in the inspector, then select the matching failed event from the ticket's list. Open a separate case for a different merchant. Keep the other merchant's details private.

**Merchant message**

> The reference provided does not match a failed payment notification for your account. Please share your order number and payment time so we can locate the correct record.
