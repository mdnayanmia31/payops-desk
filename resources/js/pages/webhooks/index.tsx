import { EmptyState } from '@/components/empty-state';
import { FilterBar, withQuery } from '@/components/filter-bar';
import { PageHeading } from '@/components/page-heading';
import { Pagination } from '@/components/pagination';
import { HttpStatus } from '@/components/pill';
import { RefreshButton } from '@/components/refresh-button';
import { Options, SelectField } from '@/components/select-field';
import { Timestamp } from '@/components/timestamp';
import type { Paginated } from '@/types';
import {
    rails,
    type WebhookDetails,
    type WebhookEvent,
    type WebhookFilters,
} from '@/types/webhook';
import { Link } from '@inertiajs/react';
import {
    CalendarDays,
    ChevronRight,
    ListFilter,
    Network,
    ShieldAlert,
    ShieldCheck,
} from 'lucide-react';
import { WebhookInspector } from './inspector';

type Props = {
    events: Paginated<WebhookEvent>;
    filters: WebhookFilters;
    selected: WebhookDetails | null;
};

function Signature({ valid }: { valid: boolean }) {
    return valid ? (
        <span className="inline-flex items-center gap-1.5 text-xs text-zinc-600">
            <ShieldCheck className="size-4 text-emerald-700" />
            Valid
        </span>
    ) : (
        <span className="inline-flex items-center gap-1.5 text-xs font-medium text-rose-700">
            <ShieldAlert className="size-4" />
            Invalid
        </span>
    );
}

const statuses = {
    failed: 'All failures',
    '2xx': 'HTTP 2xx',
    '4xx': 'HTTP 4xx',
    '5xx': 'HTTP 5xx',
    invalid: 'Invalid signature',
};

export default function Webhooks({ events, filters, selected }: Props) {
    const listParams = {
        ...filters,
        page: events.meta.current_page > 1 ? events.meta.current_page : undefined,
    };
    const details = (event: WebhookEvent) =>
        withQuery('/webhooks', { ...listParams, event: event.event_uid });

    return (
        <>
            <PageHeading
                title="Webhooks"
                showNotice={!selected}
                description={
                    events.meta.total +
                    (events.meta.total === 1 ? ' event' : ' events') +
                    ' · Times in Dhaka (UTC+6)'
                }
                action={<RefreshButton />}
            />
            <FilterBar
                path="/webhooks"
                filters={filters}
                placeholder="Search event ID, type or merchant"
            >
                {(apply) => (
                    <>
                        <SelectField
                            aria-label="Payment rail"
                            icon={Network}
                            value={filters.source ?? ''}
                            onChange={(e) => apply('source', e.target.value)}
                        >
                            <option value="">All rails</option>
                            <Options values={rails} />
                        </SelectField>
                        <SelectField
                            aria-label="Delivery status"
                            icon={ListFilter}
                            value={filters.status ?? ''}
                            onChange={(e) => apply('status', e.target.value)}
                        >
                            <option value="">All statuses</option>
                            <Options values={statuses} />
                        </SelectField>
                        <SelectField
                            aria-label="Time period"
                            icon={CalendarDays}
                            value={filters.period ?? ''}
                            onChange={(e) => apply('period', e.target.value)}
                        >
                            <option value="">All time</option>
                            <option value="24h">Last 24 hours</option>
                            <option value="7d">Last 7 days</option>
                        </SelectField>
                    </>
                )}
            </FilterBar>

            <section className="panel mt-4" aria-label="Webhook events">
                <table className="data-table hidden lg:table">
                    <thead>
                        <tr>
                            <th>Received</th>
                            <th>Event</th>
                            <th>Rail</th>
                            <th className="hidden text-right xl:table-cell">Amount</th>
                            <th>HTTP</th>
                            <th>Signature</th>
                            <th className="text-right">Latency</th>
                            <th aria-label="Inspect" />
                        </tr>
                    </thead>
                    <tbody>
                        {events.data.map((event) => (
                            <tr key={event.id}>
                                <td>
                                    <Timestamp value={event.received_at} stacked />
                                </td>
                                <td className="w-[35%] max-w-0">
                                    <Link
                                        href={details(event)}
                                        preserveScroll
                                        className="row-link block truncate font-mono text-xs font-semibold text-zinc-800"
                                        title={event.event_type}
                                    >
                                        {event.event_type}
                                    </Link>
                                    <p className="mt-1 truncate text-xs text-zinc-500">
                                        {event.merchant.name}
                                    </p>
                                </td>
                                <td className="text-xs font-medium whitespace-nowrap">
                                    {rails[event.source]}
                                </td>
                                <td className="hidden text-right font-mono text-xs whitespace-nowrap text-zinc-600 xl:table-cell">
                                    {event.amount ?? '—'}
                                </td>
                                <td>
                                    <HttpStatus code={event.http_status} />
                                </td>
                                <td>
                                    <Signature valid={event.signature_valid} />
                                </td>
                                <td className="text-right font-mono text-xs whitespace-nowrap text-zinc-600">
                                    {event.latency_ms.toLocaleString('en-US')} ms
                                </td>
                                <td>
                                    <ChevronRight className="size-4 text-zinc-400" />
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
                <ul className="divide-y lg:hidden">
                    {events.data.map((event) => (
                        <li key={event.id}>
                            <Link
                                href={details(event)}
                                preserveScroll
                                className="block space-y-2.5 p-4 hover:bg-zinc-50"
                            >
                                <div className="flex items-center gap-2">
                                    <HttpStatus code={event.http_status} />
                                    <span className="text-xs font-medium">
                                        {rails[event.source]}
                                    </span>
                                    <div className="ml-auto">
                                        <Timestamp value={event.received_at} />
                                    </div>
                                </div>
                                <div className="font-mono text-xs font-semibold break-all">
                                    {event.event_type}
                                </div>
                                <div className="flex flex-wrap items-center justify-between gap-1 text-xs text-zinc-500">
                                    <span>{event.merchant.name}</span>
                                    <Signature valid={event.signature_valid} />
                                </div>
                            </Link>
                        </li>
                    ))}
                </ul>
                {!events.data.length && <EmptyState title="No events found" clear="/webhooks" />}
                <Pagination page={events} />
            </section>
            {selected && (
                <WebhookInspector event={selected} listUrl={withQuery('/webhooks', listParams)} />
            )}
        </>
    );
}
