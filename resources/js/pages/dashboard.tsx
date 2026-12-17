import { withQuery } from '@/components/filter-bar';
import { PageHeading } from '@/components/page-heading';
import { PaymentText } from '@/components/payment-text';
import { RefreshButton } from '@/components/refresh-button';
import { ReviewPill, TicketPriority } from '@/components/ticket-labels';
import { Timestamp } from '@/components/timestamp';
import { fullTime } from '@/lib/dates';
import { cn } from '@/lib/utils';
import type { FailureRate, OverviewMetrics, ReviewMetrics } from '@/types/operations';
import { failureReasons, reviewStatuses, type ReviewStatus } from '@/types/ticket';
import { rails, type Period, type Source } from '@/types/webhook';
import { Link } from '@inertiajs/react';
import { ArrowRight, ArrowUpRight, ChevronRight } from 'lucide-react';

const percent = (rate: number | null) => (rate === null ? '—' : rate + '%');
const failuresUrl = (period: Period, source?: Source) =>
    withQuery('/webhooks', { status: 'failed', period, source });

type MetricProps = {
    href: string;
    title: string;
    value: string | number;
    detail: string;
    warning?: boolean;
};

function Metric({ href, title, value, detail, warning }: MetricProps) {
    return (
        <Link
            href={href}
            className="group flex flex-col gap-1.5 bg-white p-4 transition-colors hover:bg-zinc-50 focus-visible:-outline-offset-2 sm:p-5"
        >
            <div className="flex items-center justify-between gap-1 text-xs font-medium text-zinc-600">
                {title}
                <ArrowUpRight className="size-3.5 text-zinc-400 group-hover:text-zinc-900" />
            </div>
            <span
                className={cn(
                    'text-2xl font-semibold tracking-tight tabular-nums',
                    warning && 'text-rose-700',
                )}
            >
                {value}
            </span>
            <span className="text-xs text-zinc-500">{detail}</span>
        </Link>
    );
}

function RailRate({
    value,
    source,
    period,
}: {
    value: FailureRate;
    source: Source;
    period: Period;
}) {
    return (
        <td>
            <Link className="group block space-y-2" href={failuresUrl(period, source)}>
                <span className="sr-only">
                    {rails[source]} failures in {period}
                </span>
                <div className="flex flex-wrap items-center justify-between gap-1 font-mono text-xs text-zinc-500">
                    <span>
                        {value.failed} / {value.total}
                    </span>
                    <span className="font-semibold text-zinc-800 group-hover:underline">
                        {percent(value.rate)}
                    </span>
                </div>
                <div className="h-1 overflow-hidden rounded-full bg-zinc-100">
                    <div
                        className="h-full rounded-full bg-zinc-500 transition-colors group-hover:bg-zinc-900"
                        style={{ width: percent(value.rate ?? 0) }}
                    />
                </div>
            </Link>
        </td>
    );
}

function RailTable({ webhooks }: { webhooks: OverviewMetrics['webhooks'] }) {
    return (
        <section className="panel">
            <header className="space-y-1 border-b p-5">
                <h2 className="font-semibold">Webhook failures by rail</h2>
                <p className="text-xs leading-5 text-zinc-500">
                    Failed events / total received. Includes HTTP errors and payment failures.
                </p>
            </header>
            <table className="data-table table-fixed">
                <thead>
                    <tr>
                        <th className="w-[102px] sm:w-[30%]">Rail</th>
                        <th>Last 24h</th>
                        <th>Last 7d</th>
                    </tr>
                </thead>
                <tbody>
                    {webhooks['24h'].rails.map((row, index) => (
                        <tr key={row.source}>
                            <td className="text-xs font-medium wrap-anywhere sm:text-[13px]">
                                <Link
                                    href={withQuery('/webhooks', { source: row.source })}
                                    className="hover:underline"
                                >
                                    {rails[row.source]}
                                </Link>
                            </td>
                            <RailRate value={row} source={row.source} period="24h" />
                            <RailRate
                                value={webhooks['7d'].rails[index]}
                                source={row.source}
                                period="7d"
                            />
                        </tr>
                    ))}
                </tbody>
            </table>
        </section>
    );
}

function DraftStats({ reviews }: { reviews: ReviewMetrics }) {
    return (
        <section className="panel">
            <div className="border-b p-5">
                <h2 className="mb-4 font-semibold">Draft reviews</h2>
                <div className="grid grid-cols-2 gap-2">
                    {(Object.keys(reviewStatuses) as ReviewStatus[]).map((status) => (
                        <Link
                            key={status}
                            href={withQuery('/ai-reviews', { ai_review_status: status })}
                            className="flex flex-wrap items-center justify-between gap-1 rounded-md border p-2.5 hover:bg-zinc-50"
                        >
                            <ReviewPill status={status} />
                            <span className="text-sm font-medium tabular-nums">
                                {reviews.counts[status]}
                            </span>
                        </Link>
                    ))}
                </div>
            </div>
            <div className="px-5 pt-5 pb-2">
                <h2 className="mb-1 font-semibold">Top failure reasons</h2>
                <p className="text-xs text-zinc-500">From edited and rejected drafts</p>
            </div>
            {reviews.reasons.length > 0 ? (
                <ul className="divide-y">
                    {reviews.reasons.map(({ reason, total }) => (
                        <li key={reason}>
                            <Link
                                href={withQuery('/ai-reviews', { ai_failure_reason: reason })}
                                className="flex items-center gap-3 px-5 py-3 text-[13px] hover:bg-zinc-50"
                            >
                                {failureReasons[reason]}
                                <span className="ml-auto font-mono text-xs">{total}</span>
                                <ChevronRight className="size-3.5 text-zinc-400" />
                            </Link>
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="px-5 py-8 text-xs text-zinc-500">No failure reasons recorded.</p>
            )}
        </section>
    );
}

function Overdue({ tickets }: { tickets: OverviewMetrics['oldestOverdue'] }) {
    return (
        <section className="panel">
            <header className="flex flex-wrap items-center justify-between gap-2 border-b px-5 py-4">
                <h2 className="font-semibold">Oldest first-response breaches</h2>
                <Link
                    href="/tickets?view=breached"
                    className="inline-flex items-center gap-1.5 text-xs font-medium text-zinc-600 hover:text-zinc-950"
                >
                    View queue <ArrowRight className="size-3.5" />
                </Link>
            </header>
            {tickets.length > 0 ? (
                <ul className="divide-y">
                    {tickets.map((ticket) => (
                        <li key={ticket.id}>
                            <Link
                                href={'/tickets/' + ticket.id}
                                className="flex flex-wrap items-center gap-x-5 gap-y-2 px-5 py-3.5 hover:bg-zinc-50"
                            >
                                <code className="text-xs text-zinc-600">{ticket.reference}</code>
                                <div className="min-w-0 grow basis-full space-y-0.5 sm:basis-48">
                                    <p className="text-[13px] font-medium wrap-anywhere">
                                        <PaymentText>{ticket.subject}</PaymentText>
                                    </p>
                                    <p className="text-xs text-zinc-500">{ticket.merchant.name}</p>
                                </div>
                                <span className="w-20">
                                    <TicketPriority priority={ticket.priority} />
                                </span>
                                <span className="ml-auto text-xs text-zinc-500">
                                    Opened <Timestamp value={ticket.created_at} />
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            ) : (
                <div className="p-5 text-[13px] text-zinc-500">
                    No tickets are past the first-response deadline.
                </div>
            )}
        </section>
    );
}

export default function Overview({
    openTickets,
    overdueTickets,
    webhooks,
    reviews,
    oldestOverdue,
    asOf,
}: OverviewMetrics) {
    return (
        <>
            <PageHeading
                title="Overview"
                description={
                    <>
                        Updated{' '}
                        <time dateTime={asOf} className="font-mono text-xs">
                            {fullTime(asOf)}
                        </time>
                    </>
                }
                action={<RefreshButton />}
            />
            <div className="space-y-5">
                <section
                    aria-label="Operational metrics"
                    className="grid grid-cols-2 gap-px overflow-hidden rounded-lg border bg-zinc-200 xl:grid-cols-5 [&>*:last-child]:col-span-2 xl:[&>*:last-child]:col-span-1"
                >
                    <Metric
                        title="Open tickets"
                        href="/tickets?status=open"
                        value={openTickets}
                        detail="All channels"
                    />
                    <Metric
                        title="SLA breached"
                        href="/tickets?view=breached"
                        value={overdueTickets}
                        warning={overdueTickets > 0}
                        detail="No reply within 1h"
                    />
                    {(['24h', '7d'] as const).map((period) => (
                        <Metric
                            key={period}
                            href={failuresUrl(period)}
                            title={'Failure rate · ' + period}
                            value={percent(webhooks[period].rate)}
                            detail={
                                webhooks[period].failed +
                                ' of ' +
                                webhooks[period].total +
                                ' webhooks'
                            }
                        />
                    ))}
                    <Metric
                        title="Draft approval"
                        href="/ai-reviews?ai_review_status=approved"
                        value={percent(reviews.approval_rate)}
                        detail={reviews.counts.approved + ' of ' + reviews.reviewed + ' reviewed'}
                    />
                </section>
                <div className="grid gap-5 xl:grid-cols-[minmax(0,1.5fr)_minmax(345px,1fr)]">
                    <RailTable webhooks={webhooks} />
                    <DraftStats reviews={reviews} />
                </div>
                <Overdue tickets={oldestOverdue} />
            </div>
        </>
    );
}
