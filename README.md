# PayOps Desk

PayOps Desk is an internal workbench for Bangladesh payment support teams. Engineers can inspect webhook failures, connect them to merchant conversations, track first responses and resolutions, review automated drafts, and send reproducible issues to engineering.

## Stack and rails

- Laravel 13, Fortify, Inertia 3, React 19, TypeScript, Tailwind CSS 4 and shadcn/ui.
- SQLite by default. PostgreSQL uses the same migrations.
- bKash Tokenized Checkout, Nagad Merchant Checkout and Disbursement, SSLCommerz IPN, BanglaQR settlement, NPSB and BEFTN transfers, and Stripe USD billing. BEFTN uses the `npsb` source and a `beftn.*` event type.

## Run locally

Use PHP 8.3+ with PDO SQLite, Composer 2, Node 22.13+ and npm. Run the following commands in a fresh clone.

```sh
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
composer run dev
```

Open [PayOps Desk](http://127.0.0.1:8000) and sign in with **nayan@payopsdesk.local** / **password**. The engineer account is `neyamul@payopsdesk.local` with the same password. Demo accounts, merchant keys and payment records are for local testing only. Keep the application key stable after seeding because it encrypts merchant secrets.

To use PostgreSQL, enable PDO PostgreSQL and set `DB_CONNECTION=pgsql` and the connection variables in `.env` before migrating. The demo seeder runs only in local and test environments.

## Send a signed webhook

Run these examples in a second terminal. The ingestion API accepts a JSON object up to 256 KiB. The merchant signs the exact request bytes with HMAC-SHA256. The Bangladesh examples use a PayOps envelope, so a gateway adapter can map provider-specific notifications to `event_type` and the observed delivery status.

### bKash execution timeout

```sh
body='{"event_uid":"evt_demo_bkash_8842","event_type":"bkash.payment.execution_timeout","paymentID":"TR0011A8F6493","merchantInvoiceNumber":"DMC-8842","amount":"1450.00","currency":"BDT","http_status":504,"latency_ms":30000}'
sig=$(php -r 'echo hash_hmac("sha256", $argv[1], "demo-dhakamart-key");' "$body")
curl -sS http://127.0.0.1:8000/api/webhooks/ingest/bkash \
  -H 'Content-Type: application/json' -H 'X-Merchant-Slug: dhaka-mart-commerce' \
  -H "X-PayOps-Signature: $sig" --data-binary "$body"
```

### Stripe dispute

Stripe signs `timestamp.body`. Generate the timestamp when sending. The verifier allows five minutes of clock skew.

```sh
body='{"id":"evt_demo_dispute_7401","type":"charge.dispute.created","data":{"object":{"id":"dp_7401","amount":34900,"currency":"usd","status":"needs_response"}}}'
t=$(date +%s)
sig=$(php -r 'echo hash_hmac("sha256", $argv[1], "demo-bengalcloud-key");' "$t.$body")
curl -sS http://127.0.0.1:8000/api/webhooks/ingest/stripe \
  -H 'Content-Type: application/json' -H 'X-Merchant-Slug: bengal-cloud-hosting' \
  -H "Stripe-Signature: t=$t,v1=$sig" --data-binary "$body"
```

Each response includes `event_uid`, `signature_valid` and, when a rule opens a ticket, `ticket_reference`. Refresh [Webhooks](http://127.0.0.1:8000/webhooks) and open the event to follow its ticket. The bKash rule marks the ticket urgent. The Stripe rule also logs a Linear escalation.

Repeating a signed event with the same ID returns the existing record. Reusing an ID for a different merchant, rail or payment payload returns HTTP 409. An invalid signature returns HTTP 401 and leaves an inspection record without triggering automation.

## Workbench behavior

- A failure is an HTTP status of 400 or higher, or an event type containing `failed`, `timeout`, `reversed`, `rejected` or `dispute`. A payment can fail even if delivery succeeds. Replay simulates delivery locally and never initiates a payment.
- Rules use case-insensitive substring matching. The first active match wins. A verified failure opens a ticket automatically only when a rule matches.
- Public replies are stored in the ticket thread. Channel labels identify intake sources. No email or Telegram account is needed. Unresolved tickets without a public agent reply reach the SLA threshold after one hour. Dates display in Dhaka time.
- Add a draft from a ticket to queue an existing automated reply. Approval and editing create a public message and preserve the original internal draft. The approval rate counts unchanged approvals divided by all completed reviews.
- Escalations default to `logged_dry_run`. Set `PAYOPS_DESK_ESCALATION_WEBHOOK_URL` to a trusted relay to POST JSON after the issue is committed. The relay receives `target`, `title`, Markdown `description`, `text`, reproduction steps and a webhook excerpt. It handles provider credentials and routing to Linear, Slack or Telegram. Delivery failures stay visible in the timeline.

## Data Model & Architecture

The seven application tables are `users`, `merchants`, `webhook_events`, `tickets`, `ticket_messages`, `triage_rules` and `escalation_logs`. A ticket belongs to a merchant and may link to one of its failed events. Messages retain the conversation and draft decisions. Each handoff records the exact outbound payload and delivery result.

Form Requests validate inputs. Services in `app/Services` handle signatures, ingestion, replay, triage, ticket changes, draft decisions, escalation and metrics. Inertia resources shape the data consumed by the React pages.

## Verify

```sh
php artisan test
./vendor/bin/pint --test
./vendor/bin/phpstan analyse
npm run format:check
npx tsc --noEmit
npm run build
```

The tests use in-memory SQLite by default and block unexpected outbound HTTP calls.
