import { JsonViewer } from '@/components/json-viewer';
import { PaymentText } from '@/components/payment-text';
import { Pill } from '@/components/pill';
import { ReviewPill } from '@/components/ticket-labels';
import { Timestamp } from '@/components/timestamp';
import { cn, initials } from '@/lib/utils';
import { failureReasons, targets, type Escalation, type TicketMessage } from '@/types/ticket';
import { ArrowUpRight, Building2, FilePenLine, LockKeyhole, Radio } from 'lucide-react';

function Message({ message, merchant }: { message: TicketMessage; merchant: string }) {
    const draft = message.author_type === 'ai_draft';
    const customer = message.author_type === 'customer';
    const internal = message.visibility === 'internal' && !draft;
    const name = draft ? 'AI draft' : customer ? merchant : (message.author?.name ?? 'API alert');
    return (
        <article
            className={cn(
                'flex min-w-0 gap-3 rounded-lg border bg-white p-4 sm:p-5',
                internal && 'border-amber-200/80 bg-amber-50/60',
                draft && 'border-dashed border-zinc-300 bg-zinc-50',
            )}
        >
            <div
                aria-hidden
                className={cn(
                    'hidden size-8 shrink-0 place-items-center rounded-full border bg-zinc-100 text-[11px] font-medium text-zinc-600 sm:grid',
                    internal && 'border-amber-200 bg-amber-100 text-amber-800',
                )}
            >
                {draft ? (
                    <FilePenLine className="size-4" />
                ) : customer ? (
                    <Building2 className="size-4" />
                ) : message.author ? (
                    initials(name)
                ) : (
                    <Radio className="size-4" />
                )}
            </div>
            <div className="min-w-0 flex-1">
                <header className="mb-2 flex flex-wrap items-center gap-2">
                    <span className="text-[13px] font-semibold">{name}</span>
                    {internal && (
                        <span className="flex items-center gap-1 text-xs text-amber-800">
                            <LockKeyhole className="size-3" /> Internal note
                        </span>
                    )}
                    {!draft && !customer && !internal && (
                        <span className="text-xs text-zinc-500">Public reply</span>
                    )}
                    {message.ai_review_status && <ReviewPill status={message.ai_review_status} />}
                    <span className="ml-auto">
                        <Timestamp value={message.created_at} />
                    </span>
                </header>
                <p className="leading-[1.65] wrap-anywhere whitespace-pre-wrap text-zinc-700">
                    <PaymentText>{message.body}</PaymentText>
                </p>
                {draft && message.author && (
                    <p className="mt-3 text-xs text-zinc-500">
                        Reviewed by {message.author.name}
                        {message.ai_failure_reason &&
                            message.ai_failure_reason !== 'none' &&
                            ' · ' + failureReasons[message.ai_failure_reason]}
                    </p>
                )}
            </div>
        </article>
    );
}

const deliveryLabels = {
    logged_dry_run: 'Logged locally',
    sent: 'Sent',
    failed: 'Delivery failed',
};

function EscalationEntry({ entry }: { entry: Escalation }) {
    return (
        <article className="panel space-y-3 p-4">
            <div className="flex flex-wrap items-center gap-2 text-[13px]">
                <ArrowUpRight className="size-4 text-sky-700" />
                <span className="font-medium">Escalated to {targets[entry.target]}</span>
                <code className="text-xs">{entry.external_ref}</code>
                <Pill
                    tone={
                        entry.delivery_status === 'failed'
                            ? 'danger'
                            : entry.delivery_status === 'sent'
                              ? 'success'
                              : 'neutral'
                    }
                >
                    {deliveryLabels[entry.delivery_status]}
                </Pill>
                <span className="ml-auto">
                    <Timestamp value={entry.created_at} />
                </span>
            </div>
            <details>
                <summary className="w-fit cursor-pointer text-xs font-medium text-zinc-600 hover:text-zinc-950">
                    Issue payload
                </summary>
                <div className="mt-3">
                    <JsonViewer title="Escalation JSON" value={entry.payload_sent} />
                </div>
            </details>
        </article>
    );
}

type Props = { messages: TicketMessage[]; escalations: Escalation[]; merchant: string };

export function Thread({ messages, escalations, merchant }: Props) {
    const items = [...messages, ...escalations].sort((a, b) =>
        a.created_at.localeCompare(b.created_at),
    );
    if (!items.length)
        return <p className="panel px-5 py-8 text-center text-zinc-500">No messages yet.</p>;
    return (
        <ol className="space-y-3" aria-label="Conversation timeline">
            {items.map((item) =>
                'author_type' in item ? (
                    <li key={'message-' + item.id}>
                        <Message message={item} merchant={merchant} />
                    </li>
                ) : (
                    <li key={'escalation-' + item.id}>
                        <EscalationEntry entry={item} />
                    </li>
                ),
            )}
        </ol>
    );
}
