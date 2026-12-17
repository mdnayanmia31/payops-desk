# System architecture and data model

[Documentation](../README.md#documentation) · For engineers changing the application or integrating a sender

## Request boundaries

PayOps Desk is a Laravel 13 application with two entry points. The [stateless API](../routes/api.php) accepts signed events. The [web routes](../routes/web.php) use Fortify sessions and CSRF protection. Both engineers and leads can use the workbench. The role label does not grant a separate set of permissions.

Inertia 3 sends page data to React 19. [Resources](../app/Http/Resources) select the fields consumed by the [TypeScript types](../resources/js/types). Tailwind CSS 4 and shadcn/ui primitives supply the views. The webhook list sends details only for the selected event.

| Boundary | Responsibility |
| --- | --- |
| [Form Requests](../app/Http/Requests) | Check headers, JSON, enum values, filter inputs and required fields before a workflow starts. |
| [Controllers](../app/Http/Controllers) | Resolve route models, pass validated data to services and return JSON, an Inertia page or a redirect. |
| [Services](../app/Services) | Own the rules shared by manual and automatic actions. For example, both an approved draft and a typed reply use `TicketService::reply` for the first-response timestamp. |
| [Models](../app/Models) and [queries](../app/Queries) | Cast backed enums, define relationships and reuse filters. The overview and queues share the failure, overdue and review-count logic. |

## Seven application tables

The diagram shows key fields. The [migrations](../database/migrations) define all columns, indexes and deletion rules. A circle on a relationship means that end is optional.

```mermaid
erDiagram
    merchants ||--o{ webhook_events : receives
    merchants ||--o{ tickets : owns
    webhook_events |o--o{ tickets : links
    users |o--o{ tickets : handles
    users |o--o{ ticket_messages : "writes or reviews"
    tickets ||--o{ ticket_messages : contains
    tickets ||--o{ escalation_logs : records

    users {
        bigint id PK
        string email UK
        string role
    }
    merchants {
        bigint id PK
        string slug UK
        string environment
        text webhook_secret
    }
    webhook_events {
        bigint id PK
        string event_uid UK
        bigint merchant_id FK
        string source
        string event_type
        int http_status
        boolean signature_valid
        json request_payload
        timestamp received_at
    }
    tickets {
        bigint id PK
        string reference UK
        bigint merchant_id FK
        bigint webhook_event_id FK
        bigint assignee_id FK
        string status
        timestamp first_response_at
        timestamp resolved_at
        string escalated_issue_ref
    }
    ticket_messages {
        bigint id PK
        bigint ticket_id FK
        bigint author_id FK
        string author_type
        string visibility
        text body
        string ai_review_status
        string ai_failure_reason
        text edited_body
    }
    triage_rules {
        bigint id PK
        string match_field
        string match_pattern
        string assign_priority
        string assign_category
        boolean auto_escalate
        boolean is_active
    }
    escalation_logs {
        bigint id PK
        bigint ticket_id FK
        string target
        string external_ref
        json payload_sent
        string delivery_status
    }
```

- Each event and ticket belongs to one merchant. A ticket can reference one failed event from that merchant. A support engineer can link existing tickets to the same event. Opening a ticket from an event reuses the oldest linked ticket.
- `assignee_id` and `author_id` are optional. For a reviewed draft, `author_id` identifies the reviewer. A published reply gets a separate message row.
- `triage_rules` stands alone. The first active match in ascending ID order assigns values when a ticket opens. There is no rule foreign key. Editing a rule leaves existing classifications unchanged.

## Signed event lifecycle

`POST /api/webhooks/ingest/{source}` binds the source to [WebhookSource](../app/Enums/WebhookSource.php). The following trace starts after routing. Malformed JSON and missing merchant slugs fail validation before storage.

```mermaid
sequenceDiagram
    participant S as Sender
    participant A as Ingest API
    participant W as Ingestion service
    participant D as Database
    participant T as Triage and tickets
    S->>A: POST signed JSON
    A->>D: Load merchant by slug
    D-->>A: Merchant and secret
    A->>A: Check raw-body HMAC
    A->>W: Data and signature result
    W->>W: Redact request and response
    alt Signature invalid
        W->>D: Save 401 with new ID
        W-->>A: No automatic ticket
        A-->>S: 401 with audit ID
    else Signature valid
        W->>D: Find or create by event ID
        alt Existing ID
            W->>W: Compare stored details
            W-->>A: Existing result or conflict
            A-->>S: 200 retry or 409 conflict
        else New event
            opt Delivery or payment failure
                W->>T: Lock event and match rules
                opt First match found
                    T->>D: Open ticket and log alert
                    opt Automatic escalation enabled
                        T->>D: Log Linear escalation
                    end
                end
            end
            W->>D: Commit records
            opt Escalation with configured URL
                T->>T: POST to relay
                T->>D: Record delivery result
            end
            W-->>A: Event and optional ticket
            A-->>S: 201 with event ID
        end
    end
```

### Trust and storage

- [IngestWebhookRequest](../app/Http/Requests/IngestWebhookRequest.php) reads metadata from the body. Query parameters cannot change the signed status or ID. The body must be a JSON object of at most 262,144 bytes. Re-encoding after parsing catches numbers such as `1e1000` that PHP turns into infinity. Invalid JSON returns `422`.
- [Merchant](../app/Models/Merchant.php) encrypts `webhook_secret` at rest and hides it from serialization. Preserve `APP_KEY` across installs. Changing the key without retaining a decryption path can make existing secrets unreadable.
- [WebhookSignatureVerifier](../app/Services/WebhookSignatureVerifier.php) compares HMAC-SHA256 digests using `hash_equals`. A PayOps digest covers the raw body. For Stripe, a supplied `Stripe-Signature` takes precedence and signs `t.body` with a five-minute tolerance.
- Only `Content-Type`, `X-Merchant-Slug` and `X-Request-Id` are retained as header values. Signature values are masked. [WebhookRedactor](../app/Services/WebhookRedactor.php) masks known sensitive keys recursively before storage and again for the escalation excerpt. It cannot identify every secret in free text.
- [Inertia history encryption](../config/inertia.php) protects cached page data. Rendering the [login view](../app/Providers/FortifyServiceProvider.php) clears the history key, so Back after logout requires a fresh authenticated request to see a ticket.

### Integrity and concurrency

[WebhookIngestionService](../app/Services/WebhookIngestionService.php) uses `event_uid` or Stripe's `id`. A verified event without either gets a new ID on each delivery. Invalid signatures always get a fresh ID so an unverified request cannot claim the provider's ID. The unique index is global. Comparisons use redacted data, recursively sorted object keys and preserved list order. The [runbook](webhook-troubleshooting.md) covers retry and conflict responses.

[WebhookEvent](../app/Models/WebhookEvent.php) checks the HTTP status and event type. [TriageService](../app/Services/TriageService.php) uses case-insensitive substring matching on event type, subject, channel or source. [TicketOpeningService](../app/Services/TicketOpeningService.php) assigns a reference from the ticket ID. [EscalationService](../app/Services/EscalationService.php) commits the audit row before calling an optional relay. A failed delivery leaves the issue and its payload available to the team.

SQLite uses foreign keys, a 5,000 ms busy timeout and `IMMEDIATE` transactions in the [database configuration](../config/database.php). PostgreSQL uses row locks for `lockForUpdate()` inside transactions. SQLite serializes writers at the database level. Both use the same migrations and Eloquent casts. See the [test report](testing-and-bug-log.md) for concurrent delivery, review and replay checks.
