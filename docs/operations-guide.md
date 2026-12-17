# A payment issue from first report to resolution

[Documentation](../README.md#documentation) · For merchant operations, business owners and onboarding teams

A Dhaka Mart customer pays **BDT 1,450.00** through bKash. The customer receives a debit message, but order `DMC-8841` still says unpaid. Open **Tickets** and search for `PO-1016` to follow this example in the demo.

## What happened to the payment?

A **webhook** is a message one system sends another when something changes. For example, a checkout service can tell a shop that a payment is complete so the shop can release the order.

Two things can go wrong independently.

| What happened | What to do |
| --- | --- |
| **The message failed to arrive in time.** The shop may still be waiting even though money left the customer's account. | Check the original payment reference with the provider. Ask the customer to hold off on another payment while you check. |
| **The payment failed.** The shop may have received a message confirming that a card was declined. | Read the reason in the message. Help the merchant address that reason before trying again. |

In `PO-1016` the checkout timed out after a reported debit. **Simulate replay** tests how PayOps Desk handles the message. It cannot charge, refund or confirm a payment.

## Work the ticket

1. **Find the conversation.** A ticket brings the merchant's report, team notes and payment message together. Check the merchant, amount and order number. Assign an owner and choose **Investigating**.
2. **Acknowledge the report.** Use **Public Reply** for customer-facing text. PayOps Desk saves it to the ticket. Use your team's usual channel to reach the merchant. The app does not send customer email or Telegram messages.
3. **Keep investigation details private.** Use **Internal Note** for checks, handoffs and questions for colleagues. Leave out passwords, card numbers and one-time codes.
4. **Review any automated reply.** A pending AI draft stays private. An engineer checks it against the payment record, then approves it, edits and sends it, or rejects it with a reason. Only approval or editing creates a public reply.
5. **Finish the case.** If you can reproduce a software fault, choose **Escalate** and record the steps. Once you have confirmed the outcome, update the merchant and choose **Resolved**. The ticket records the resolution time.

**The first response is due within one hour of opening.** This is the team's service level agreement (SLA). For example, a ticket opened at 15:11 is due at 16:11 Dhaka time. An unresolved ticket with no public team reply at that point appears under **SLA breached**. A private note, assignment or escalation leaves the clock running. The first public team reply records the response time.

```mermaid
flowchart TD
    A["Payment issue reported"] --> B["Find the ticket or open one"]
    B --> C["Match the payment and contact the merchant"]
    C --> D["Check the original payment"]
    D --> E{"What did you find?"}
    E -->|Missing details| F["Ask for the reference"]
    E -->|Software fault| G["Escalate to engineering"]
    E -->|Known outcome| H["Confirm the result"]
    F --> H
    G --> H
    H --> I["Update the merchant and resolve the ticket"]
```

## Terms you may hear

| Term | Everyday meaning |
| --- | --- |
| HMAC signature | A check made with a shared secret that helps confirm who sent the message and whether it changed in transit. |
| HTTP 401 | For an incoming webhook, PayOps Desk could not verify the sender's signature. |
| HTTP 409 | The sender reused a message ID for details that conflict with the saved record. |
| Idempotency | Sending the same signed message again with the same ID reuses the original record. |
| Dry-run escalation | The issue is saved locally and no message leaves PayOps Desk. |
| SLA breach | An unresolved ticket reached the one-hour deadline without a public team reply. |

[Diagnose a webhook](webhook-troubleshooting.md) · [Review a draft or escalate a bug](ai-review-and-escalation.md)

## What the team sees

The inspector shows the original bKash timeout and the ticket linked to it.

![Webhook inspector showing the bKash timeout, verified signature, BDT amount and link to PO-1016](images/webhook-inspector.png)

The mobile review queue keeps the draft private while the reviewer decides what to send.

![Pending bKash and Nagad drafts with Reject, Edit and Send, and Approve actions on a phone](images/ai-reviews.png)
