import { EmptyState } from '@/components/empty-state';
import { FilterBar } from '@/components/filter-bar';
import { FilterTabs } from '@/components/filter-tabs';
import { PageHeading } from '@/components/page-heading';
import { Pagination } from '@/components/pagination';
import { PaymentText } from '@/components/payment-text';
import { RefreshButton } from '@/components/refresh-button';
import { Options, SelectField } from '@/components/select-field';
import { ReviewPill, TicketChannel } from '@/components/ticket-labels';
import { Timestamp } from '@/components/timestamp';
import type { Paginated } from '@/types';
import type { Draft, ReviewFilters } from '@/types/operations';
import { failureReasons, reviewStatuses, type ReviewStatus } from '@/types/ticket';
import { Link } from '@inertiajs/react';
import { ArrowUpRight, ListFilter } from 'lucide-react';
import { ReviewActions } from './review-actions';

type Props = {
    drafts: Paginated<Draft>;
    filters: ReviewFilters;
    counts: Record<ReviewStatus | 'all', number>;
};

function ReviewCard({ draft }: { draft: Draft }) {
    const { ticket, ai_failure_reason: reason } = draft;
    return (
        <article className="panel">
            <div className="space-y-3 p-4 sm:p-5">
                <header className="flex flex-wrap items-center gap-x-3 gap-y-2 text-xs text-zinc-500">
                    <Link
                        href={'/tickets/' + ticket.id}
                        className="inline-flex items-center gap-1 font-mono text-[13px] font-medium text-zinc-800 hover:underline"
                    >
                        {ticket.reference}
                        <ArrowUpRight className="size-3.5" />
                    </Link>
                    <span>{ticket.merchant}</span>
                    <TicketChannel channel={ticket.channel} />
                    <div className="ml-auto flex flex-wrap items-center gap-3">
                        <Timestamp value={draft.created_at} />
                        <ReviewPill status={draft.ai_review_status} />
                    </div>
                </header>
                <h2 className="font-semibold wrap-anywhere">
                    <Link href={'/tickets/' + ticket.id} className="hover:underline">
                        <PaymentText>{ticket.subject}</PaymentText>
                    </Link>
                </h2>
                <div className="space-y-3 rounded-md border bg-zinc-50 p-3 sm:px-4">
                    {draft.edited_body && (
                        <span className="block text-xs font-medium text-zinc-500">
                            Original draft
                        </span>
                    )}
                    <p className="leading-6 wrap-anywhere whitespace-pre-wrap text-zinc-700">
                        <PaymentText>{draft.body}</PaymentText>
                    </p>
                    {draft.edited_body && (
                        <div className="space-y-1 border-t pt-3">
                            <p className="text-xs font-medium text-zinc-500">Sent reply</p>
                            <p className="leading-6 wrap-anywhere whitespace-pre-wrap text-zinc-700">
                                <PaymentText>{draft.edited_body}</PaymentText>
                            </p>
                        </div>
                    )}
                </div>
                {draft.ai_review_status === 'pending' ? (
                    <ReviewActions draft={draft} />
                ) : (
                    <footer className="flex flex-wrap items-center justify-between gap-2 text-xs text-zinc-500">
                        <span>
                            Reviewed {draft.author && 'by ' + draft.author.name} ·{' '}
                            <Timestamp value={draft.updated_at} />
                        </span>
                        {reason && reason !== 'none' && (
                            <span className="font-medium text-zinc-700">
                                {failureReasons[reason]}
                            </span>
                        )}
                    </footer>
                )}
            </div>
        </article>
    );
}

export default function AiReviews({ drafts, filters, counts }: Props) {
    return (
        <>
            <PageHeading
                title="AI Reviews"
                description="Approving a draft publishes it as a public reply."
                action={<RefreshButton />}
            />
            <FilterTabs
                path="/ai-reviews"
                field="ai_review_status"
                filters={filters}
                labels={{ all: 'All drafts', ...reviewStatuses }}
                counts={counts}
                ariaLabel="Review status"
            />
            <FilterBar
                path="/ai-reviews"
                filters={filters}
                placeholder="Search reference, subject or merchant"
            >
                {(apply) => (
                    <SelectField
                        aria-label="Filter by failure reason"
                        value={filters.ai_failure_reason ?? ''}
                        onChange={(event) => apply('ai_failure_reason', event.target.value)}
                        icon={ListFilter}
                    >
                        <option value="">All failure reasons</option>
                        <Options values={failureReasons} />
                    </SelectField>
                )}
            </FilterBar>
            <div className="mt-4 space-y-4">
                {drafts.data.map((draft) => (
                    <ReviewCard key={draft.id} draft={draft} />
                ))}
                {!drafts.data.length && (
                    <div className="panel">
                        <EmptyState title="No drafts in this view" clear="/ai-reviews" />
                    </div>
                )}
                {!!drafts.meta.total && (
                    <div className="panel border-t-0">
                        <Pagination page={drafts} />
                    </div>
                )}
            </div>
        </>
    );
}
