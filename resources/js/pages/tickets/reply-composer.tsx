import { FieldError } from '@/components/field-error';
import { Textarea } from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { useForm } from '@inertiajs/react';
import { LockKeyhole, MessageSquare, Send } from 'lucide-react';
import { useState } from 'react';

const modes = {
    public: { label: 'Public Reply', icon: MessageSquare },
    internal: { label: 'Internal Note', icon: LockKeyhole },
};

export function ReplyComposer({ ticketId }: { ticketId: number }) {
    const [mode, setMode] = useState<keyof typeof modes>('public');
    const publicReply = useForm({ visibility: 'public', body: '' });
    const note = useForm({ visibility: 'internal', body: '' });
    const internal = mode === 'internal';
    const form = internal ? note : publicReply;

    function send() {
        if (form.processing || !form.data.body.trim()) return;
        form.post('/tickets/' + ticketId + '/messages', {
            preserveScroll: true,
            onSuccess: () => {
                form.reset('body');
                requestAnimationFrame(() =>
                    document.getElementById('composer')?.scrollIntoView({ block: 'nearest' }),
                );
            },
        });
    }

    return (
        <form
            id="composer"
            className={cn(
                'rounded-lg border bg-white',
                internal && 'border-amber-200 bg-amber-50/60',
            )}
            onSubmit={(e) => {
                e.preventDefault();
                send();
            }}
        >
            <div className="flex gap-1 border-b p-2" role="group" aria-label="Message visibility">
                {(Object.keys(modes) as (keyof typeof modes)[]).map((key) => {
                    const { label, icon: Icon } = modes[key];
                    return (
                        <Button
                            key={key}
                            size="sm"
                            variant={key === mode ? 'secondary' : 'ghost'}
                            className={cn(
                                'gap-1.5 text-xs text-zinc-600',
                                key === mode && 'text-zinc-950',
                                key === mode &&
                                    internal &&
                                    'bg-amber-100 text-amber-900 hover:bg-amber-100',
                            )}
                            disabled={form.processing}
                            type="button"
                            aria-pressed={key === mode}
                            onClick={() => setMode(key)}
                        >
                            <Icon className="size-3.5" />
                            {label}
                        </Button>
                    );
                })}
            </div>
            <Textarea
                aria-label={modes[mode].label}
                required
                rows={4}
                maxLength={10000}
                value={form.data.body}
                onChange={(e) => form.setData('body', e.target.value)}
                disabled={form.processing}
                placeholder={
                    internal
                        ? 'Write a note for the support team…'
                        : 'Write a reply to the merchant…'
                }
                onKeyDown={(e) => {
                    if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                        e.preventDefault();
                        send();
                    }
                }}
                className="block rounded-none border-none bg-transparent p-4 leading-6 focus-visible:ring-inset"
            />
            <div className="space-y-2 p-3 pt-0">
                <FieldError message={form.errors.body || form.errors.visibility} />
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <span className="text-xs text-zinc-500">
                        {internal ? 'Visible only to the team' : 'Posts to the public thread'}
                    </span>
                    <Button size="sm" disabled={form.processing || !form.data.body.trim()}>
                        {internal ? <LockKeyhole /> : <Send />}
                        {internal ? 'Add note' : 'Send reply'}
                    </Button>
                </div>
            </div>
        </form>
    );
}
