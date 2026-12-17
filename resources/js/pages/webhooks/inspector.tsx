import { JsonViewer } from '@/components/json-viewer';
import { HttpStatus, Pill } from '@/components/pill';
import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetTitle } from '@/components/ui/sheet';
import { Notice } from '@/layouts/app-layout';
import { fullTime } from '@/lib/dates';
import { rails, type WebhookDetails } from '@/types/webhook';
import { Link, router, useForm } from '@inertiajs/react';
import { ArrowUpRight, RotateCw, TicketPlus } from 'lucide-react';
import { type ReactNode } from 'react';

function Value({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="min-w-0 space-y-1">
            <dt className="text-xs text-zinc-500">{label}</dt>
            <dd className="text-[13px] font-medium break-words">{children}</dd>
        </div>
    );
}

export function WebhookInspector({ event, listUrl }: { event: WebhookDetails; listUrl: string }) {
    const replay = useForm({});
    const ticket = useForm({});
    const close = () => router.get(listUrl, {}, { preserveScroll: true, replace: true });

    return (
        <Sheet
            open
            onOpenChange={(open) => {
                if (!open) close();
            }}
        >
            <SheetContent className="w-full gap-0 overflow-hidden sm:max-w-[590px]">
                <div className="border-b px-5 py-5 pr-12 sm:px-6 sm:pr-12">
                    <div className="mb-2 flex flex-wrap items-center gap-2 text-xs">
                        <HttpStatus code={event.http_status} />
                        <span className="font-medium">{rails[event.source]}</span>
                        <span className="text-zinc-400">/</span>
                        <span className="text-zinc-600">{event.merchant.name}</span>
                        {event.merchant.environment === 'sandbox' && <Pill>Sandbox</Pill>}
                    </div>
                    <SheetTitle className="font-mono text-[15px] break-all">
                        {event.event_type}
                    </SheetTitle>
                    <SheetDescription className="mt-1 font-mono text-xs break-all">
                        {event.event_uid}
                    </SheetDescription>
                </div>
                <div className="px-5 pt-3 empty:hidden sm:px-6 [&>div]:mb-0">
                    <Notice />
                </div>
                <div className="min-h-0 flex-1 overflow-auto p-5 sm:p-6">
                    <dl className="grid grid-cols-2 gap-5 sm:grid-cols-3">
                        <Value label="Signature">
                            <span
                                className={
                                    event.signature_valid ? 'text-emerald-700' : 'text-rose-700'
                                }
                            >
                                {event.signature_valid ? 'Verified' : 'Invalid'}
                            </span>
                        </Value>
                        <Value label="Latency">
                            <code>{event.latency_ms.toLocaleString('en-US')} ms</code>
                        </Value>
                        <Value label="Attempts">
                            <code>{event.attempt_count}</code>
                        </Value>
                        <Value label="Amount">
                            <code>{event.amount ?? '—'}</code>
                        </Value>
                        <div className="col-span-2">
                            <Value label="Received">
                                <code>{fullTime(event.received_at)}</code>
                            </Value>
                        </div>
                        <div className="col-span-full">
                            <Value label="Endpoint">
                                <code className="text-xs break-all">{event.endpoint_url}</code>
                            </Value>
                        </div>
                    </dl>
                    <div className="mt-6 space-y-4">
                        <JsonViewer title="Request payload" value={event.request_payload} />
                        <JsonViewer title="Response body" value={event.response_body} />
                        <JsonViewer title="Request headers" value={event.request_headers} />
                    </div>
                </div>
                <footer className="flex flex-wrap items-center justify-between gap-3 border-t p-4 sm:px-6">
                    <Button
                        variant="outline"
                        disabled={replay.processing}
                        onClick={() =>
                            replay.post('/webhooks/' + event.id + '/replay', {
                                preserveScroll: true,
                            })
                        }
                    >
                        <RotateCw />
                        {replay.processing ? 'Replaying…' : 'Simulate replay'}
                    </Button>
                    {event.tickets?.length ? (
                        <div className="flex max-h-24 flex-wrap gap-2 overflow-auto">
                            {event.tickets.map((item) => (
                                <Button key={item.id} asChild>
                                    <Link href={'/tickets/' + item.id}>
                                        View <code>{item.reference}</code>
                                        <ArrowUpRight />
                                    </Link>
                                </Button>
                            ))}
                        </div>
                    ) : (
                        event.failed && (
                            <Button
                                disabled={ticket.processing || replay.processing}
                                onClick={() => ticket.post('/webhooks/' + event.id + '/ticket')}
                            >
                                <TicketPlus />
                                Open ticket
                            </Button>
                        )
                    )}
                </footer>
            </SheetContent>
        </Sheet>
    );
}
