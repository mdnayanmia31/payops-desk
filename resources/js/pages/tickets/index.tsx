import { EmptyState } from '@/components/empty-state';
import { FilterBar } from '@/components/filter-bar';
import { FilterTabs } from '@/components/filter-tabs';
import { PageHeading } from '@/components/page-heading';
import { Pagination } from '@/components/pagination';
import { PaymentText } from '@/components/payment-text';
import { Options, SelectField } from '@/components/select-field';
import { Assignee, TicketChannel, TicketPriority, TicketStatus } from '@/components/ticket-labels';
import { Timestamp } from '@/components/timestamp';
import type { Paginated } from '@/types';
import {
    channels,
    priorities,
    ticketStatuses,
    type Merchant,
    type Ticket,
    type TicketFilters,
    type TicketViews,
} from '@/types/ticket';
import { Link } from '@inertiajs/react';
import { ChartNoAxesColumn, CircleDashed, MessagesSquare, Timer } from 'lucide-react';
import { NewTicket } from './new-ticket';

type Props = {
    tickets: Paginated<Ticket>;
    merchants: Pick<Merchant, 'id' | 'name'>[];
    counts: Record<TicketViews, number>;
    filters: TicketFilters;
};

const views = {
    all: 'All tickets',
    mine: 'Assigned to me',
    unassigned: 'Unassigned',
    breached: 'SLA breached',
};

function Reference({ ticket }: { ticket: Ticket }) {
    return (
        <span className="inline-flex items-center gap-1.5 font-mono text-xs whitespace-nowrap text-zinc-600">
            {ticket.reference}
            {ticket.sla_breached && (
                <span title="First response overdue" className="text-rose-600">
                    <Timer aria-label="SLA breached" className="size-3.5" />
                </span>
            )}
        </span>
    );
}

export default function Tickets({ tickets, merchants, filters, counts }: Props) {
    return (
        <>
            <PageHeading title="Tickets" action={<NewTicket merchants={merchants} />} />
            <FilterTabs
                path="/tickets"
                field="view"
                filters={filters}
                counts={counts}
                labels={views}
                ariaLabel="Ticket queues"
            />
            <FilterBar
                path="/tickets"
                filters={filters}
                placeholder="Search reference, subject or merchant"
            >
                {(apply) => (
                    <>
                        <SelectField
                            aria-label="Filter by status"
                            icon={CircleDashed}
                            value={filters.status ?? ''}
                            onChange={(e) => apply('status', e.target.value)}
                        >
                            <option value="">All statuses</option>
                            <Options values={ticketStatuses} />
                        </SelectField>
                        <SelectField
                            aria-label="Filter by priority"
                            icon={ChartNoAxesColumn}
                            value={filters.priority ?? ''}
                            onChange={(e) => apply('priority', e.target.value)}
                        >
                            <option value="">All priorities</option>
                            <Options values={priorities} />
                        </SelectField>
                        <SelectField
                            aria-label="Filter by channel"
                            icon={MessagesSquare}
                            value={filters.channel ?? ''}
                            onChange={(e) => apply('channel', e.target.value)}
                        >
                            <option value="">All channels</option>
                            <Options values={channels} />
                        </SelectField>
                    </>
                )}
            </FilterBar>

            <section className="panel mt-4" aria-label="Ticket inbox">
                <table className="data-table hidden lg:table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Subject</th>
                            <th>Status</th>
                            <th>Priority</th>
                            <th className="hidden xl:table-cell">Channel</th>
                            <th className="hidden xl:table-cell">Assignee</th>
                            <th className="text-right" title="Dhaka time (UTC+6)">
                                Updated
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {tickets.data.map((ticket) => (
                            <tr key={ticket.id}>
                                <td>
                                    <Reference ticket={ticket} />
                                </td>
                                <td className="w-full min-w-48">
                                    <Link
                                        className="row-link leading-5 font-medium wrap-anywhere text-zinc-900"
                                        href={'/tickets/' + ticket.id}
                                    >
                                        <PaymentText>{ticket.subject}</PaymentText>
                                    </Link>
                                    <p className="mt-1 text-xs text-zinc-500">
                                        {ticket.merchant.name}
                                    </p>
                                </td>
                                <td>
                                    <TicketStatus status={ticket.status} />
                                </td>
                                <td>
                                    <TicketPriority priority={ticket.priority} />
                                </td>
                                <td className="hidden xl:table-cell">
                                    <TicketChannel channel={ticket.channel} />
                                </td>
                                <td className="hidden xl:table-cell">
                                    <Assignee assignee={ticket.assignee} />
                                </td>
                                <td className="text-right">
                                    <Timestamp value={ticket.updated_at} stacked />
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
                <ul className="divide-y lg:hidden">
                    {tickets.data.map((ticket) => (
                        <li key={ticket.id}>
                            <Link
                                className="block space-y-2.5 p-4 hover:bg-zinc-50"
                                href={'/tickets/' + ticket.id}
                            >
                                <div className="flex items-center justify-between">
                                    <Reference ticket={ticket} />
                                    <Timestamp value={ticket.updated_at} />
                                </div>
                                <div>
                                    <p className="font-medium wrap-anywhere">
                                        <PaymentText>{ticket.subject}</PaymentText>
                                    </p>
                                    <p className="mt-1 text-xs text-zinc-500">
                                        {ticket.merchant.name}
                                    </p>
                                </div>
                                <div className="flex flex-wrap items-center gap-3">
                                    <TicketStatus status={ticket.status} />
                                    <TicketPriority priority={ticket.priority} />
                                    <TicketChannel channel={ticket.channel} />
                                </div>
                            </Link>
                        </li>
                    ))}
                </ul>
                {!tickets.data.length && (
                    <EmptyState title="No tickets in this view" clear="/tickets" />
                )}
                <Pagination page={tickets} />
            </section>
        </>
    );
}
