import type {
    Category,
    FailureReason,
    Priority,
    ReviewStatus,
    Ticket,
    TicketMessage,
} from './ticket';
import type { Period, Source } from './webhook';

export type Draft = TicketMessage & {
    author_type: 'ai_draft';
    ai_review_status: ReviewStatus;
    ticket: Pick<Ticket, 'id' | 'reference' | 'subject' | 'channel' | 'priority' | 'status'> & {
        merchant: string;
    };
};
export type ReviewFilters = {
    ai_review_status?: ReviewStatus;
    ai_failure_reason?: FailureReason;
    search?: string;
};
export const ruleFields = {
    event_type: 'Event type',
    subject: 'Subject',
    channel: 'Channel',
    source: 'Source',
};
export type TriageRule = {
    id: number;
    name: string;
    match_field: keyof typeof ruleFields;
    match_pattern: string;
    assign_priority: Priority;
    assign_category: Category;
    auto_escalate: boolean;
    is_active: boolean;
};

export type FailureRate = { total: number; failed: number; rate: number | null };
export type WebhookMetrics = FailureRate & { rails: (FailureRate & { source: Source })[] };
export type ReviewMetrics = {
    counts: Record<ReviewStatus, number>;
    reviewed: number;
    approval_rate: number | null;
    reasons: { reason: FailureReason; total: number }[];
};
export type OverviewMetrics = {
    asOf: string;
    openTickets: number;
    overdueTickets: number;
    oldestOverdue: (Pick<Ticket, 'id' | 'reference' | 'subject' | 'priority' | 'created_at'> & {
        merchant_id: number;
        merchant: { id: number; name: string };
    })[];
    webhooks: Record<Period, WebhookMetrics>;
    reviews: ReviewMetrics;
};
