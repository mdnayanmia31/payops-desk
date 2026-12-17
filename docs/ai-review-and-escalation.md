# AI draft review and engineering escalation

[Documentation](../README.md#documentation) · For reviewers, support leads and engineers on call

## Review the queue

1. Open **AI Reviews** (`/ai-reviews`) and select **Pending**. Use the ticket reference to read the original report, internal notes and latest public reply. Check for changes since the draft was written.
2. Match the merchant, payment ID, amount and currency to the linked event. Check the current provider record before claiming a debit, reversal, refund or settlement. A successful webhook delivery alone proves none of these.
3. Pick a decision below. If the ticket still needs a reply after rejection, write it in **Public Reply**. Confirm the resulting thread before contacting the merchant through the team's usual channel.

| Action | When to use it | What PayOps records |
| --- | --- | --- |
| **Approve** | The draft is accurate and ready to share. | `approved` and a public copy of the original text. |
| **Edit & Send** | A specific change makes the reply safe and useful. | `edited`, the revised `edited_body` and a public copy of that revision. A failure reason is optional. |
| **Reject** | The draft could mislead the merchant or needs a rewrite. | `rejected` and a required failure reason. No public message is created. |

**Add draft** on a ticket accepts an existing automated reply. PayOps stores the original privately. It does not call a model or send an email. Only one pending draft is allowed on a ticket at a time. **Review draft** opens that ticket's pending queue.

[ReviewDraftRequest](../app/Http/Requests/ReviewDraftRequest.php) validates `PATCH /ai-reviews/{message}`. [AiReviewService](../app/Services/AiReviewService.php) locks the draft in a transaction, checks that it is still pending and saves the reviewer and decision. A second reviewer gets a validation error and should refresh. Approval and editing call [TicketService](../app/Services/TicketService.php), which locks the ticket and stamps `first_response_at` only if it is empty.

## Turn a review into a correction

These examples come from the [demo tickets](../database/seeders/TicketSeeder.php). Send the follow-up to the prompt or knowledge-base owner. Recording a reason does not change the drafting system automatically.

| Reason | What went wrong | Follow-up and regression check |
| --- | --- | --- |
| `hallucination` | `PO-1004`, Stripe. The draft claimed the bank had already approved the next attempt after a card payment failed. | Require provider evidence for approval claims. Test a declined payment with no later approval and check that the reply makes no promise. |
| `wrong_tone` | `PO-1010`, SSLCommerz. The draft blamed the merchant for an amount mismatch. | Add a neutral comparison to the prompt. Ask the merchant to confirm the order total without assigning blame. |
| `stale_docs` | `PO-1007`, BEFTN. The draft directed the merchant to a retired bulk upload form. | Retire the outdated article from retrieval. Confirm the approved correction process with operations before publishing its replacement. |
| `missed_edge_case` | `PO-1005`, Nagad. Two callbacks for one reversal led the draft to suggest reconciling twice. | Require a check against the original transaction ID. Replay the example and verify the reply recommends reconciling once while retaining both records. |

The same last category applies to `PO-1011`. A BanglaQR timeout led the draft to promise a replacement settlement. The reviewer changed it to trace the original settlement and avoid a second collection.

### Read the approval rate

[OperationsOverview](../app/Services/OperationsOverview.php) divides unchanged approvals by all completed reviews. A pending draft has no verdict yet. Including it would make a growing backlog look like a drop in quality.

A fresh seed has **3 approved, 2 edited, 3 rejected and 4 pending**. The rate is `3 / (3 + 2 + 3) = 37.5%`. With no completed reviews the UI shows a dash. **Top failure reasons** groups recorded reasons on edited and rejected drafts. Click a reason to inspect the replies behind the count.

## Escalate a reproducible bug

A decline or a reversal can be the correct provider response. Escalate when you can show where the application behaved differently from the expected result. Keep an unresolved payment under investigation while engineering reviews it.

1. Open the ticket. Confirm the linked event belongs to this merchant. Record the original response before any simulated replay.
2. Choose **Escalate** or **Escalate again**. Select Linear, Slack or Telegram. Put the steps, expected outcome and actual outcome together in **Reproduction steps**.
3. Choose **Escalate ticket**. This sends `target` and `reproduction_steps` to `POST /tickets/{ticket}/escalate`. The steps are required and limited to 4,000 characters.
4. In the timeline, expand **Issue payload**. Check the target, issue reference, redacted evidence and delivery result. The ticket moves to `escalated` even when the relay fails.

### Bug triage and engineering escalation template

Copy the following into your handoff notes. Paste only the reproduction section into the form. The workbench supplies the metadata and linked webhook. Complete the delivery section after submission.

```text
[<ticket_reference>] <ticket subject>
Merchant    <merchant and environment>
Rail        <webhook.source>
Priority    <priority>
Category    <category>
Reporter    <reported_by>
Ticket      <url>
Target      <linear | slack | telegram>

Reproduction steps
1. <starting state and masked transaction reference>
2. <action or callback that reproduces the problem>
3. <where to inspect the result>
Expected    <specific state or response>
Actual      <observed state, HTTP code and error>
Impact      <affected orders and any risk of a repeat debit>

Evidence
<redacted webhook JSON from Issue payload>

Delivery log
Issue       <external_ref>
Status      <logged_dry_run | sent | failed>
```

For a branch-routing investigation, start with `PO-1012` for Chattogram Port Logistics. Check the branch mapping for `CPL-719` against the NPSB routing directory. Record what the mapping should return and compare it with the observed rejection. Verify the mapping before claiming it is a software defect.

This is the `webhook` object generated for that ticket in a local escalation.

```json
{
  "event_uid": "evt_edfc1ab7",
  "event_type": "npsb.transfer.rejected",
  "source": "npsb",
  "http_status": 422,
  "signature_valid": true,
  "request_payload": {
    "event_type": "npsb.transfer.rejected",
    "currency": "BDT",
    "rail": "NPSB",
    "rrn": "635103541790",
    "batchId": "CPL-719",
    "beneficiaryBank": "Eastern Bank",
    "beneficiaryAccount": "****4051",
    "amount": "145000.00",
    "reasonCode": "ROUTING_MISMATCH"
  }
}
```

### What reaches the relay

[EscalationPayloadBuilder](../app/Services/EscalationPayloadBuilder.php) builds `title`, Markdown `description` and a compact `text` alongside `ticket_reference`, `external_ref`, `merchant`, `priority`, `category`, `reported_by`, `url`, `target`, `reproduction_steps` and `webhook`. The webhook is `null` for an unlinked ticket. Request payloads over 2,048 encoded bytes become an excerpt marked `truncated`. Do not paste keys or account details into free text.

[EscalationService](../app/Services/EscalationService.php) stores the payload in `escalation_logs.payload_sent`. The separate `delivery_status` field records the result. A configured `PAYOPS_DESK_ESCALATION_WEBHOOK_URL` receives one JSON POST after commit. The relay handles credentials and routing to the selected service.

| Log value | Meaning | Follow-up |
| --- | --- | --- |
| `logged_dry_run` | No relay URL was configured. The issue exists locally. | Share the handoff through the agreed channel if needed. |
| `sent` | The relay returned an HTTP 2xx response. | Confirm downstream delivery in the target system. |
| `failed` | The URL was invalid, the connection failed or the relay returned a non-2xx response. | Check the relay and confirm whether it received the issue before retrying. |

**Escalate again** creates another log entry and reuses the issue reference. A local `ENG-` reference alone does not prove that a remote issue exists.
