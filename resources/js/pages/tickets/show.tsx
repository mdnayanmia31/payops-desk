import { PaymentText } from '@/components/payment-text';
import { TicketChannel, TicketPriority, TicketStatus } from '@/components/ticket-labels';
import { Button } from '@/components/ui/button';
import { Notice } from '@/layouts/app-layout';
import type {
    Engineer,
    Escalation,
    EventChoice,
    MerchantContact,
    Ticket,
    TicketMessage,
} from '@/types/ticket';
import type { WebhookDetails } from '@/types/webhook';
import { Head, Link } from '@inertiajs/react';
import { ArrowUpRight, ChevronRight } from 'lucide-react';
import { useState } from 'react';
import { DraftAction } from './draft-action';
import { EscalateDialog } from './escalate-dialog';
import { LinkedWebhook } from './linked-webhook';
import { ReplyComposer } from './reply-composer';
import { Thread } from './thread';
import { TicketSidebar } from './ticket-sidebar';

type Props = {
    ticket: Ticket;
    contact: MerchantContact;
    messages: TicketMessage[];
    escalations: Escalation[];
    engineers: Engineer[];
    webhook: WebhookDetails | null;
    linkableEvents: EventChoice[];
    relayConfigured: boolean;
};

export default function ShowTicket({
    ticket,
    contact,
    messages,
    escalations,
    engineers,
    webhook,
    linkableEvents,
    relayConfigured,
}: Props) {
    const [escalating, setEscalating] = useState(false);

    return (
        <>
            <Head title={ticket.reference + ' · ' + ticket.subject} />
            <header className="mb-6 space-y-3">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <nav aria-label="Breadcrumb" className="flex items-center gap-2 text-[13px]">
                        <Link className="text-zinc-500 hover:text-zinc-900" href="/tickets">
                            Tickets
                        </Link>
                        <ChevronRight className="size-3.5 text-zinc-400" />
                        <code>{ticket.reference}</code>
                    </nav>
                    <div className="flex flex-wrap gap-2">
                        <DraftAction
                            ticket={ticket}
                            pending={messages.some(
                                (message) => message.ai_review_status === 'pending',
                            )}
                        />
                        <Button variant="outline" onClick={() => setEscalating(true)}>
                            <ArrowUpRight />
                            {ticket.escalated_issue_ref ? 'Escalate again' : 'Escalate'}
                        </Button>
                    </div>
                </div>
                <h1 className="text-[22px] leading-8 font-semibold tracking-tight wrap-anywhere">
                    <PaymentText>{ticket.subject}</PaymentText>
                </h1>
                <div className="flex flex-wrap items-center gap-3">
                    <TicketStatus status={ticket.status} />
                    <TicketPriority priority={ticket.priority} />
                    <TicketChannel channel={ticket.channel} />
                    {ticket.escalated_issue_ref && (
                        <code className="text-xs text-sky-800">{ticket.escalated_issue_ref}</code>
                    )}
                </div>
            </header>
            <Notice />
            <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_320px] xl:grid-cols-[minmax(0,1fr)_350px] xl:gap-6">
                <div className="min-w-0 space-y-5">
                    <Thread
                        messages={messages}
                        escalations={escalations}
                        merchant={ticket.merchant.name}
                    />
                    <ReplyComposer ticketId={ticket.id} key={ticket.id} />
                </div>
                <aside className="min-w-0 space-y-4">
                    <TicketSidebar
                        ticket={ticket}
                        contact={contact}
                        engineers={engineers}
                        escalate={() => setEscalating(true)}
                    />
                    <LinkedWebhook
                        ticketId={ticket.id}
                        merchant={ticket.merchant.name}
                        webhook={webhook}
                        events={linkableEvents}
                    />
                </aside>
            </div>
            <EscalateDialog
                open={escalating}
                onOpenChange={setEscalating}
                ticket={ticket}
                eventUid={webhook?.event_uid}
                relayConfigured={relayConfigured}
            />
        </>
    );
}
