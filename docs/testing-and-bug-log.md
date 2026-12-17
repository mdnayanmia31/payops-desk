# Verification report and engineering bug log

[Documentation](../README.md#documentation) · For engineers and QA reviewers reproducing the checks

Verified against commit `98f28b2` on 17 December 2026. The application ran on PHP 8.5.4, Laravel 13.48.0 and Node.js 22.19.0. PHPUnit 12.5.50 ran the same feature suite against SQLite 3.46.1 and PostgreSQL 18.7.

## Automated feature tests

Each engine passed **57 tests with 825 assertions**, with zero skips, errors or failures. Counts come from the `testcase` elements in each JUnit XML report, grouped by source file. Each data-provider case counts once. Adding parent suite totals would double-count those cases.

| Test file | SQLite tests | SQLite assertions | PostgreSQL tests | PostgreSQL assertions |
| --- | ---: | ---: | ---: | ---: |
| [AiReviewTest.php](../tests/Feature/AiReviewTest.php) | 9 | 91 | 9 | 91 |
| [Auth/AuthenticationTest.php](../tests/Feature/Auth/AuthenticationTest.php) | 6 | 28 | 6 | 28 |
| [DemoSeederTest.php](../tests/Feature/DemoSeederTest.php) | 1 | 78 | 1 | 78 |
| [EscalationTest.php](../tests/Feature/EscalationTest.php) | 5 | 40 | 5 | 40 |
| [OverviewTest.php](../tests/Feature/OverviewTest.php) | 4 | 199 | 4 | 199 |
| [TicketWorkbenchTest.php](../tests/Feature/TicketWorkbenchTest.php) | 6 | 129 | 6 | 129 |
| [TriageRuleTest.php](../tests/Feature/TriageRuleTest.php) | 3 | 39 | 3 | 39 |
| [WebhookIngestionTest.php](../tests/Feature/WebhookIngestionTest.php) | 16 | 122 | 16 | 122 |
| [WebhookWorkbenchTest.php](../tests/Feature/WebhookWorkbenchTest.php) | 5 | 53 | 5 | 53 |
| [WorkbenchAccessTest.php](../tests/Feature/WorkbenchAccessTest.php) | 2 | 46 | 2 | 46 |
| **Total** | **57** | **825** | **57** | **825** |

```mermaid
xychart-beta
    title "Passing test cases per file on each database"
    x-axis ["Drafts", "Auth", "Seed", "Issues", "Overview", "Tickets", "Rules", "Ingest", "Inspect", "Access"]
    y-axis "Tests" 0 --> 16
    bar [9, 6, 1, 5, 4, 6, 3, 16, 5, 2]
```

To reproduce, follow [local setup](../README.md#run-locally). Use only a **disposable test database**. The suite uses `RefreshDatabase` and can rebuild tables. Leave database environment overrides unset for the default SQLite run. For PostgreSQL, set connection variables for a dedicated test instance and enable PDO PostgreSQL.

```sh
php artisan test --log-junit /tmp/payops-sqlite.xml

DB_CONNECTION=pgsql DB_DATABASE=payops_test DB_URL='' \
  php artisan test --log-junit /tmp/payops-postgres.xml
```

### Checks outside PHPUnit

| Command | Result |
| --- | --- |
| `./vendor/bin/pint --test` | Passed |
| `./vendor/bin/phpstan analyse` | Passed at [level 7](../phpstan.neon) with Larastan |
| `npm run format:check` | Prettier passed |
| `npx tsc --noEmit` | TypeScript 5.9.3 passed |
| `npm run build` | Vite 8.4.4 built the production assets |
| `composer run ci:check` | The combined frontend and PHP checks passed |

### Seeded review outcomes

A fresh [ticket seed](../database/seeders/TicketSeeder.php) produced 12 draft rows. The dashboard showed **37.5%** approval, based on 3 unchanged approvals out of 8 completed reviews. The 4 pending drafts remain in the queue.

```mermaid
pie showData
    title Drafts in a fresh demo
    "Pending" : 4
    "Approved" : 3
    "Edited" : 2
    "Rejected" : 3
```

## Integration checks

These were separate local runs against isolated data. The browser, relay and concurrency checks are outside the committed PHPUnit suite.

### Concurrent requests

An eight-worker PHP server received batches of 12 simultaneous requests. A client used the same signed bKash timeout for each delivery and alternated the two demo users for the authenticated actions. Database reads after each batch verified the effects.

| Scenario | SQLite | PostgreSQL |
| --- | --- | --- |
| 12 deliveries of `evt_parallel` | One `201`, eleven `200`. One event and one linked ticket. | One `201`, eleven `200`. One event and one linked ticket. |
| 12 approvals of the same pending draft | One public reply on `PO-1016`. Eleven `422` responses. | One public reply on `PO-1016`. Eleven `422` responses. |
| 12 replay requests for `evt_9f8a2c1d` | Twelve redirects. Attempts increased from 2 to 14. | Twelve redirects. Attempts increased from 2 to 14. |

A separate local HTTP receiver returned `200` and `503` in two runs of a signed Stripe dispute. The saved payload matched the received JSON in both runs. The corresponding delivery states were `sent` and `failed`. No production relay or payment provider was contacted.

### Chromium and accessibility

- **Browser.** Playwright 1.66.0 drove Chromium 160.0.8195.19. Checks covered login, filters, pagination, JSON copying, simulated replay, ticket linking, internal notes, public replies, status changes, escalation, draft decisions and rule changes.
- **Layout.** Checked widths of 320, 360, 390, 768, 820, 1,024, 1,100, 1,280, 1,440 and 1,600 pixels at an 844-pixel viewport height. No horizontal overflow was detected in the page, main panels, tables or dialogs across Overview, Tickets, one ticket, AI Reviews, Webhooks, the open inspector and Triage Rules.
- **Overview.** On a fresh seed, 34 links in the main content led to 32 distinct URLs. All destinations returned `200`. Metric links matched their filtered queue totals. The approval and breach filters each appear twice. Overdue tickets add links. Separate runs with three and four overdue tickets found 35 and 36 links respectively.
- **Accessibility.** axe-core 4.14.1 reported zero violations for the WCAG 2.0 and 2.1 A and AA tags on eight desktop states. These were `/dashboard`, `/tickets`, `/tickets/16`, `/tickets/15`, `/webhooks`, `/webhooks?event=evt_9f8a2c1d`, `/ai-reviews` and `/rules`. Automated scans cannot certify accessibility or replace a screen-reader review.

## Engineering Bug & Edge-Case Log

The first three corrections were made while building the UI. Their committed files already contain the fixes. The remaining cases were checked against isolated copies of `ab75f77` and `98f28b2`. Only the checks named as PHPUnit tests run under `php artisan test`.

### 1. Rail names broke across lines on phones

1. **What failed.** A phone-width review of Overview showed rail names breaking inside a word.
2. **Root cause.** The rail column left too little room for long names after cell padding.
3. **Change.** [dashboard.tsx](../resources/js/pages/dashboard.tsx) uses a 102 px rail column on small screens. [app.css](../resources/css/app.css) reduces horizontal cell padding below 40 rem.
4. **Why it works.** The name keeps its own space while rate values can wrap within the other columns.
5. **Proof.** Chromium measured the text rectangles for all six rail labels at widths of 320, 360, 390 and 414 px. Each label occupied one line at every width.

### 2. Rule numbers had low contrast

1. **What failed.** The accessibility check flagged the faint order numbers on Triage Rules.
2. **Root cause.** The small numbers were too light against white rows.
3. **Change.** [rules/index.tsx](../resources/js/pages/rules/index.tsx) uses `text-zinc-500` for the order number.
4. **Why it works.** The darker text increases contrast without changing rule order or size.
5. **Proof.** The Chromium check located the first `01` marker and verified its computed color. The axe scan on `/rules` reported no contrast violations.

### 3. Ambiguous links and invalid inspector markup

1. **What failed.** Accessibility review found that numeric rate links lacked context and inspector labels and values were not paired correctly.
2. **Root cause.** The visible table supplied context outside each link. The inspector's description list did not consistently group terms with their definitions.
3. **Change.** [dashboard.tsx](../resources/js/pages/dashboard.tsx) includes the rail and period in each link's accessible text. [webhooks/index.tsx](../resources/js/pages/webhooks/index.tsx) labels the Inspect column. [inspector.tsx](../resources/js/pages/webhooks/inspector.tsx) groups each `dt` and `dd` under one `div` inside `dl`.
4. **Why it works.** Links have distinct names and each inspector term has a corresponding value.
5. **Proof.** Chromium located “bKash failures in 24h” by link role and “Inspect” by column-header role. The dialog contained six term and definition pairs. The dashboard and inspector axe scans passed.

### 4. Back exposed a ticket after logout

1. **What failed.** Sign in, open `PO-1016`, sign out and press Back. Chromium showed the cached ticket and the previous user's name.
2. **Root cause.** Logout invalidated the server session while the browser retained the key for encrypted Inertia history.
3. **Change.** [config/inertia.php](../config/inertia.php) already enabled history encryption. [FortifyServiceProvider.php](../app/Providers/FortifyServiceProvider.php) now calls `Inertia::clearHistory()` when rendering login.
4. **Why it works.** Back cannot decrypt the old page. A new request must pass the session check.
5. **Proof.** `test_the_login_screen_clears_encrypted_ticket_history_after_sign_out` passed. Chromium showed the login form without ticket content, then accepted the second engineer's login.

### 5. A slow search replaced newer input

1. **What failed.** Chromium delayed the request for `bKa` by 180 ms. Typing `bKash` while it was in flight left the input and URL at `bKa`.
2. **Root cause.** Debouncing delayed the next request but left the previous request active. Its returned filters reset the input.
3. **Change.** [filter-bar.tsx](../resources/js/components/filter-bar.tsx) stores Inertia's cancellation callback in a React ref, cancels the active search when the field changes and clears the ref on completion.
4. **Why it works.** An obsolete response cannot replace the newer search text.
5. **Proof.** The repeated delayed request left `bKash` in the field and `/tickets?search=bKash` in the browser.

### 6. A reused event ID hid changed payment details

1. **What failed.** A signed retry with a changed amount or order ID returned `200` and the original ticket reference.
2. **Root cause.** Deduplication checked the merchant, source, event type and signature state but skipped other payment fields.
3. **Change.** [WebhookIngestionService.php](../app/Services/WebhookIngestionService.php) compares the redacted payloads after recursively sorting object keys. It preserves array order and distinguishes a string ID such as `"0042"` from the number `42`.
4. **Why it works.** Reordered fields still identify the original event. Changes to retained values or list order return `409` without overwriting the record.
5. **Proof.** `test_retries_allow_reordered_fields_but_reject_changed_amounts_and_identifiers` passed on both engines. The signed HTTP check returned `200` for reordered keys and `409` for both changed inputs.

### 7. A numeric exponent caused a server error

1. **What failed.** An otherwise valid webhook containing `"amount":1e1000` returned `500`.
2. **Root cause.** PHP decoded the number to `INF`. JSON storage could not represent that value.
3. **Change.** [IngestWebhookRequest.php](../app/Http/Requests/IngestWebhookRequest.php) checks that the decoded body can be encoded with `JSON_THROW_ON_ERROR`.
4. **Why it works.** The request fails validation before Eloquent attempts to store the event.
5. **Proof.** `test_invalid_payloads_unknown_merchants_and_unsupported_sources_are_rejected` passed. A direct POST returned `422` with an error under `payload`.

### 8. Gateway credentials could survive redaction

1. **What failed.** A local fixture with dummy gateway credentials retained those values in both request and response JSON.
2. **Root cause.** The key list missed common gateway abbreviations and a nested `card.number` field.
3. **Change.** [WebhookRedactor.php](../app/Services/WebhookRedactor.php) now covers normalized suffixes `storepasswd`, `cardno`, `accountnumber`, `accountno`, `otp` and `privatekey`, plus `card.number`.
4. **Why it works.** The recursive filter removes the matched value while preserving useful fields such as the card brand.
5. **Proof.** `test_gateway_payment_credentials_are_removed_from_requests_and_responses` passed. A separate signed fixture with `store_passwd`, `card_no`, `accountNumber`, `otp`, `private_key` and `card.number` retained the brand and none of the dummy secret values.

### 9. Repeating setup invalidated encrypted secrets

1. **What failed.** Running `composer run setup` twice in an isolated checkout caused `DecryptException` with “The MAC is invalid.” when reading the seeded merchant secret.
2. **Root cause.** The setup script regenerated `APP_KEY` on every run. The existing demo rows remained encrypted under the previous key.
3. **Change.** [composer.json](../composer.json) runs `key:generate` only when the copied environment file has an empty `APP_KEY=` line.
4. **Why it works.** Repeating setup preserves the key that encrypted the existing rows.
5. **Proof.** A repeat installation left `.env` byte-for-byte unchanged. After `php artisan optimize`, the demo secret decrypted and the database still had 16 tickets.

### 10. Replay displayed two notices

1. **What failed.** Clicking **Simulate replay** showed a banner inside the inspector and another behind it.
2. **Root cause.** The page heading and inspector both rendered the same flash message.
3. **Change.** [page-heading.tsx](../resources/js/components/page-heading.tsx) accepts `showNotice`. [webhooks/index.tsx](../resources/js/pages/webhooks/index.tsx) passes `!selected` so only the inspector renders the notice while open.
4. **Why it works.** The page and the dialog no longer announce the same result together.
5. **Proof.** Chromium counted two `role="status"` elements before the change and one after replay on the fixed build.

### 11. Reply wording implied external delivery

1. **What failed.** The composer said “Visible to the merchant” even though the application only saved a public thread message.
2. **Root cause.** The hint confused the visibility of a saved message with sending through a merchant channel.
3. **Change.** [reply-composer.tsx](../resources/js/pages/tickets/reply-composer.tsx) now says “Posts to the public thread”.
4. **Why it works.** The hint describes the action the engineer is taking. Merchant contact remains a separate step.
5. **Proof.** Chromium verified the new text on `/tickets/16` and exercised both composer modes. `test_only_the_first_public_agent_reply_starts_the_response_record` passed on both databases.
