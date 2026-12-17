import { FieldError } from '@/components/field-error';
import { withQuery } from '@/components/filter-bar';
import { JsonViewer } from '@/components/json-viewer';
import { HttpStatus } from '@/components/pill';
import { Timestamp } from '@/components/timestamp';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import type { EventChoice } from '@/types/ticket';
import type { WebhookDetails } from '@/types/webhook';
import { Link, useForm } from '@inertiajs/react';
import { ArrowUpRight, Link2, Unlink2 } from 'lucide-react';
import { useState } from 'react';

type Props = {
    ticketId: number;
    merchant: string;
    webhook: WebhookDetails | null;
    events: EventChoice[];
};

function LinkDialog({ ticketId, merchant, webhook, events }: Props) {
    const [open, setOpen] = useState(false);
    const form = useForm({ event_uid: webhook?.event_uid ?? '' });

    function submit(remove = false) {
        form.transform((data) => (remove ? { event_uid: null } : data));
        form.patch('/tickets/' + ticketId, {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
        });
    }

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (next) {
                    form.setData('event_uid', webhook?.event_uid ?? '');
                    form.clearErrors();
                }
                setOpen(next);
            }}
        >
            <DialogTrigger asChild>
                <Button
                    variant={webhook ? 'ghost' : 'outline'}
                    size="sm"
                    className="h-7 px-2 text-xs"
                >
                    {webhook ? (
                        'Change'
                    ) : (
                        <>
                            <Link2 />
                            Link event
                        </>
                    )}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Link a failed webhook</DialogTitle>
                    <DialogDescription>
                        Choose a recent failure for {merchant} or enter its event ID.
                    </DialogDescription>
                </DialogHeader>
                <form
                    className="min-w-0 space-y-4"
                    onSubmit={(e) => {
                        e.preventDefault();
                        submit();
                    }}
                >
                    <div className="space-y-1.5">
                        <label htmlFor="event_uid">Event ID</label>
                        <Input
                            required
                            id="event_uid"
                            className="font-mono"
                            maxLength={128}
                            value={form.data.event_uid}
                            onChange={(e) => form.setData('event_uid', e.target.value)}
                        />
                        <FieldError message={form.errors.event_uid} />
                    </div>
                    {events.length > 0 ? (
                        <div className="max-h-64 divide-y overflow-auto rounded-lg border">
                            {events.map((event) => (
                                <button
                                    type="button"
                                    key={event.event_uid}
                                    aria-pressed={form.data.event_uid === event.event_uid}
                                    className={cn(
                                        'block w-full space-y-1.5 p-3 text-left hover:bg-zinc-50',
                                        form.data.event_uid === event.event_uid &&
                                            'bg-zinc-100 ring-1 ring-zinc-400 ring-inset',
                                    )}
                                    onClick={() => form.setData('event_uid', event.event_uid)}
                                >
                                    <span className="flex items-center gap-2">
                                        <HttpStatus code={event.http_status} />
                                        <code className="text-xs break-all">
                                            {event.event_type}
                                        </code>
                                    </span>
                                    <span className="flex flex-wrap justify-between gap-2">
                                        <code className="text-xs break-all text-zinc-600">
                                            {event.event_uid}
                                        </code>
                                        <Timestamp value={event.received_at} />
                                    </span>
                                </button>
                            ))}
                        </div>
                    ) : (
                        <p className="text-xs text-zinc-500">
                            No recent failures for this merchant.
                        </p>
                    )}
                    <DialogFooter>
                        {webhook && (
                            <Button
                                type="button"
                                className="mr-auto text-rose-700"
                                variant="ghost"
                                disabled={form.processing}
                                onClick={() => submit(true)}
                            >
                                <Unlink2 />
                                Unlink
                            </Button>
                        )}
                        <DialogClose asChild>
                            <Button type="button" variant="outline">
                                Cancel
                            </Button>
                        </DialogClose>
                        <Button
                            disabled={
                                form.processing ||
                                !form.data.event_uid.trim() ||
                                form.data.event_uid === webhook?.event_uid
                            }
                        >
                            Link webhook
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export function LinkedWebhook(props: Props) {
    const { webhook } = props;
    return (
        <section className="panel space-y-3 p-4">
            <div className="flex items-center justify-between">
                <h2 className="text-[13px] font-semibold">Linked webhook</h2>
                <LinkDialog {...props} />
            </div>
            {webhook ? (
                <>
                    <div className="flex items-start gap-2">
                        <HttpStatus code={webhook.http_status} />
                        <p className="min-w-0 font-mono text-xs leading-5 break-all">
                            {webhook.event_type}
                        </p>
                    </div>
                    <Link
                        className="flex w-fit items-center gap-1 font-mono text-xs break-all text-zinc-600 underline underline-offset-2 hover:text-zinc-950"
                        href={withQuery('/webhooks', { event: webhook.event_uid })}
                    >
                        {webhook.event_uid}
                        <ArrowUpRight className="size-3.5" />
                    </Link>
                    <JsonViewer title="Request payload" value={webhook.request_payload} compact />
                </>
            ) : (
                <p className="text-xs text-zinc-500">No event linked.</p>
            )}
        </section>
    );
}
