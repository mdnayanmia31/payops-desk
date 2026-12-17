# PayOps Desk

[![CI|107](https://github.com/mdnayanmia31/payops-desk/actions/workflows/tests.yml/badge.svg)](https://github.com/mdnayanmia31/payops-desk/actions/workflows/tests.yml)

PayOps Desk is a support workbench for teams handling payments in Bangladesh. Engineers can trace a failed webhook to a merchant ticket, track response times, review draft replies and escalate bugs with the payment details attached.

## Walkthrough

<a href="https://raw.githubusercontent.com/mdnayanmia31/payops-desk/main/docs/images/walkthrough.gif"><img src="docs/images/walkthrough.gif" alt="PayOps Desk walkthrough showing overview metrics, webhook replay, ticket escalation, AI draft review, and triage rules" width="100%" /></a>

Ops overview · bKash webhook replay · Ticket reply and escalation · Nagad draft approval · Triage rules

## Stack and rails

- Laravel 13, Fortify, Inertia 3, React 19, TypeScript, Tailwind CSS 4 and shadcn/ui.
- SQLite by default. PostgreSQL uses the same migrations.
- bKash Tokenized Checkout, Nagad Merchant Checkout and Disbursement, SSLCommerz IPN, BanglaQR settlement, NPSB and BEFTN transfers, and Stripe USD billing. BEFTN uses the `npsb` source and a `beftn.*` event type.

## Documentation

| Guide | Who it helps | What to look up |
| --- | --- | --- |
| [Operations guide](docs/operations-guide.md) | Merchant operations and onboarding teams | Follow a bKash debit report from the first reply to resolution. |
| [Webhook troubleshooting](docs/webhook-troubleshooting.md) | Support engineers and integrating developers | Reproduce signature, retry, payment and ticket-link errors. |
| [Architecture and data model](docs/architecture.md) | Backend engineers | Trace an event through the services, transactions and seven tables. |
| [Draft review and escalation](docs/ai-review-and-escalation.md) | Reviewers and support leads | Classify a draft failure or prepare an engineering issue. |
| [Testing and bug log](docs/testing-and-bug-log.md) | QA and engineering teams | Check results for both databases, browser tests and regression fixes. |

## Screenshots

### Ticket workbench

<a href="https://raw.githubusercontent.com/mdnayanmia31/payops-desk/main/docs/images/tickets-workbench.png"><img src="docs/images/tickets-workbench.png" alt="Ticket PO-1016 with a merchant message, internal note, pending draft and linked bKash timeout" width="100%" /></a>

PO-1016 shows the merchant’s debit report, the first-response deadline and the linked bKash event.

### Webhook inspector

<a href="https://raw.githubusercontent.com/mdnayanmia31/payops-desk/main/docs/images/webhook-inspector.png"><img src="docs/images/webhook-inspector.png" alt="Webhook inspector showing the bKash execution timeout, verified signature, JSON payload and replay action" width="100%" /></a>

Check the payment details and HTTP 504 response before simulating another delivery.

<details>
<summary>Operations overview</summary>

<a href="https://raw.githubusercontent.com/mdnayanmia31/payops-desk/main/docs/images/ops-overview.png"><img src="docs/images/ops-overview.png" alt="First-response breaches, webhook failure rates by payment rail and draft review outcomes" width="100%" /></a>

</details>

<details>
<summary>Ticket inbox</summary>

<a href="https://raw.githubusercontent.com/mdnayanmia31/payops-desk/main/docs/images/tickets-inbox.png"><img src="docs/images/tickets-inbox.png" alt="Support tickets with status, priority, channel, assignee and SLA filters" width="100%" /></a>

</details>

<details>
<summary>Engineering escalation</summary>

<a href="https://raw.githubusercontent.com/mdnayanmia31/payops-desk/main/docs/images/ticket-escalation.png"><img src="docs/images/ticket-escalation.png" alt="Linear escalation with reproduction steps and a linked BanglaQR settlement timeout" width="100%" /></a>

</details>

<details>
<summary>AI draft edits</summary>

<a href="https://raw.githubusercontent.com/mdnayanmia31/payops-desk/main/docs/images/ai-review-edits.png"><img src="docs/images/ai-review-edits.png" alt="Original drafts and edited replies for BanglaQR and Nagad tickets" width="100%" /></a>

</details>

<details>
<summary>Mobile review queue</summary>

<p align="center">
  <a href="https://raw.githubusercontent.com/mdnayanmia31/payops-desk/main/docs/images/ai-reviews.png"><img src="docs/images/ai-reviews.png" alt="Pending drafts on a phone with options to reject, edit or approve each reply" width="360" /></a>
</p>

</details>

<details>
<summary>Triage rules</summary>

<a href="https://raw.githubusercontent.com/mdnayanmia31/payops-desk/main/docs/images/triage-rules.png"><img src="docs/images/triage-rules.png" alt="Five active rules in matching order with priorities and automatic escalation for Stripe disputes" width="100%" /></a>

</details>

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

- Replay simulates delivery locally. It never initiates a payment. A failed payment can arrive with HTTP 200.
- The first active matching rule sets the priority and category for a verified failure. The first public team reply records the response time. The deadline is one hour after opening. Times display in Dhaka time.
- Public replies stay in the ticket thread. The team contacts merchants through its usual channels. Reviewed drafts retain the original text.
- Escalations default to `logged_dry_run`. Set `PAYOPS_DESK_ESCALATION_WEBHOOK_URL` to a trusted relay to send JSON after the issue is committed. The relay handles credentials and routing to Linear, Slack or Telegram.

## Data Model & Architecture

```mermaid
flowchart LR
    A["Signed webhook"] --> B["Verify and log"]
    B -->|Failure matches a rule| C["Support ticket"]
    D["Merchant report"] --> C
    C -->|Approve or edit a draft| E["Public reply"]
    C -->|Confirm a bug| F["Engineering issue"]
```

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

Local tests use in-memory SQLite by default and block unexpected outbound HTTP calls. [CI](https://github.com/mdnayanmia31/payops-desk/actions/workflows/tests.yml) runs the suite on SQLite and PostgreSQL 18 for pull requests and pushes to `main`.
