import { FieldError } from '@/components/field-error';
import { Options, SelectField } from '@/components/select-field';
import { Timestamp } from '@/components/timestamp';
import { fullTime } from '@/lib/dates';
import {
    categories,
    priorities,
    ticketStatuses,
    type Engineer,
    type MerchantContact,
    type Ticket,
} from '@/types/ticket';
import { router } from '@inertiajs/react';
import { useState } from 'react';

function elapsed(start: string, end: string) {
    const minutes = Math.floor((Date.parse(end) - Date.parse(start)) / 60000);
    if (minutes < 1) return '<1 min';
    if (minutes < 60) return minutes + ' min';
    return Math.floor(minutes / 60) + 'h ' + (minutes % 60) + 'm';
}

function ResponseTimes({ ticket }: { ticket: Ticket }) {
    const {
        first_response_at: response,
        resolved_at: resolved,
        created_at: start,
        first_response_due_at: due,
    } = ticket;
    return (
        <dl className="space-y-2 border-t px-4 py-4 text-xs">
            <div className="flex items-center justify-between gap-2">
                <dt className="text-zinc-500">Opened</dt>
                <dd>
                    <Timestamp value={start} />
                </dd>
            </div>
            <div className="flex items-center justify-between gap-2">
                <dt className="text-zinc-500">First response</dt>
                <dd className="font-mono tabular-nums">
                    {response ? (
                        <time
                            title={fullTime(response)}
                            dateTime={response}
                            className={response > due ? 'text-rose-700' : 'text-emerald-700'}
                        >
                            {elapsed(start, response)}
                        </time>
                    ) : resolved ? (
                        'No reply'
                    ) : ticket.sla_breached ? (
                        <span className="text-rose-700" title={'Due ' + fullTime(due)}>
                            Overdue
                        </span>
                    ) : (
                        <span title={fullTime(due)}>
                            Due <Timestamp value={due} />
                        </span>
                    )}
                </dd>
            </div>
            <div className="flex items-center justify-between gap-2">
                <dt className="text-zinc-500">Resolution</dt>
                <dd className="font-mono">
                    {resolved ? (
                        <time title={fullTime(resolved)} dateTime={resolved}>
                            {elapsed(start, resolved)}
                        </time>
                    ) : (
                        '—'
                    )}
                </dd>
            </div>
        </dl>
    );
}

type Props = {
    ticket: Ticket;
    engineers: Engineer[];
    contact: MerchantContact;
    escalate: () => void;
};
export function TicketSidebar({ ticket, engineers, contact, escalate }: Props) {
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState<string>();

    function update(field: string, value: string) {
        if (field === 'status' && value === 'escalated' && !ticket.escalated_issue_ref) {
            escalate();
            return;
        }
        setError(undefined);
        setSaving(true);
        router.patch(
            '/tickets/' + ticket.id,
            { [field]: value || null },
            {
                preserveScroll: true,
                onError: (errors) => setError(errors[field]),
                onFinish: () => setSaving(false),
            },
        );
    }

    const fields = [
        { field: 'status', label: 'Status', value: ticket.status, values: ticketStatuses },
        { field: 'priority', label: 'Priority', value: ticket.priority, values: priorities },
        {
            field: 'assignee_id',
            label: 'Assignee',
            value: ticket.assignee?.id ?? '',
            values: {
                '': 'Unassigned',
                ...Object.fromEntries(engineers.map((user) => [user.id, user.name])),
            },
        },
        { field: 'category', label: 'Category', value: ticket.category, values: categories },
    ];

    return (
        <section aria-label="Ticket details" className="panel">
            <div className="space-y-2 p-4">
                <h2 className="mb-3 text-[13px] font-semibold">Ticket details</h2>
                {fields.map(({ field, label, value, values }) => (
                    <div
                        key={field}
                        className="grid grid-cols-[78px_minmax(0,1fr)] items-center gap-2"
                    >
                        <label className="text-xs font-normal text-zinc-500" htmlFor={field}>
                            {label}
                        </label>
                        <SelectField
                            id={field}
                            className="h-8 truncate pl-2 text-xs"
                            value={value}
                            disabled={saving}
                            onChange={(e) => update(field, e.target.value)}
                        >
                            <Options values={values} />
                        </SelectField>
                    </div>
                ))}
                <FieldError message={error} />
            </div>
            <ResponseTimes ticket={ticket} />
            <div className="space-y-1.5 border-t p-4 text-xs text-zinc-600">
                <h2 className="mb-2 text-[13px] font-semibold text-zinc-900">
                    {ticket.merchant.name}
                </h2>
                <p className="capitalize">
                    {contact.plan_tier} · {ticket.merchant.environment}
                </p>
                <p className="break-all">{contact.contact_email}</p>
                <p className="break-all">{contact.telegram_handle}</p>
            </div>
        </section>
    );
}
