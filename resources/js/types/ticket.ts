import type { WebhookEvent } from './webhook';

export const ticketStatuses = {
    open: 'Open',
    investigating: 'Investigating',
    waiting_customer: 'Waiting on customer',
    escalated: 'Escalated',
    resolved: 'Resolved',
};
export const channels = { telegram: 'Telegram', email: 'Email', api_alert: 'API alert' };
export const priorities = { low: 'Low', normal: 'Normal', high: 'High', urgent: 'Urgent' };
export const categories = {
    webhook_failure: 'Webhook failure',
    mfs_checkout: 'MFS checkout',
    gateway_ipn: 'Gateway IPN',
    qr_settlement: 'QR settlement',
    billing_stripe: 'Stripe billing',
    api_auth: 'API authentication',
    general: 'General',
};

export type Status = keyof typeof ticketStatuses;
export type Priority = keyof typeof priorities;
export type Channel = keyof typeof channels;
export type Category = keyof typeof categories;
export type Engineer = { id: number; name: string };
export type Merchant = WebhookEvent['merchant'];
export type Ticket = {
    id: number;
    reference: string;
    merchant: Merchant;
    assignee: Engineer | null;
    channel: Channel;
    subject: string;
    status: Status;
    priority: Priority;
    category: Category;
    created_at: string;
    updated_at: string;
    escalated_issue_ref: string | null;
    first_response_at: string | null;
    first_response_due_at: string;
    sla_breached: boolean;
    resolved_at: string | null;
};
export type TicketViews = 'all' | 'mine' | 'unassigned' | 'breached';
export type TicketFilters = {
    view?: Exclude<TicketViews, 'all'>;
    search?: string;
    status?: Status;
    priority?: Priority;
    channel?: Channel;
};

export const reviewStatuses = {
    pending: 'Pending',
    approved: 'Approved',
    edited: 'Edited',
    rejected: 'Rejected',
};
export const failureReasons = {
    hallucination: 'Hallucination',
    wrong_tone: 'Wrong tone',
    stale_docs: 'Stale docs',
    missed_edge_case: 'Missed edge case',
};
export type ReviewStatus = keyof typeof reviewStatuses;
export type FailureReason = keyof typeof failureReasons;

export type TicketMessage = {
    id: number;
    author: Engineer | null;
    author_type: 'agent' | 'customer' | 'ai_draft';
    visibility: 'public' | 'internal';
    body: string;
    ai_review_status: ReviewStatus | null;
    ai_failure_reason: FailureReason | 'none' | null;
    edited_body: string | null;
    created_at: string;
    updated_at: string;
};

export const targets = { linear: 'Linear', slack: 'Slack', telegram: 'Telegram' };
export type Target = keyof typeof targets;
export type Escalation = {
    id: number;
    target: Target;
    external_ref: string | null;
    delivery_status: 'sent' | 'failed' | 'logged_dry_run';
    payload_sent: Record<string, unknown>;
    created_at: string;
};
export type MerchantContact = {
    contact_email: string;
    telegram_handle: string;
    plan_tier: 'starter' | 'growth' | 'enterprise';
};
export type EventChoice = Pick<
    WebhookEvent,
    'event_uid' | 'event_type' | 'received_at' | 'http_status'
>;
