import { PageHeading } from '@/components/page-heading';
import { TicketPriority } from '@/components/ticket-labels';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';
import { ruleFields, type TriageRule } from '@/types/operations';
import { categories } from '@/types/ticket';
import { useForm } from '@inertiajs/react';
import { ArrowUpRight, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { RuleEditor } from './rule-editor';

function RuleActions({ rule, edit }: { rule: TriageRule; edit: () => void }) {
    const [deleting, setDeleting] = useState(false);
    const toggle = useForm({ is_active: !rule.is_active });
    const remove = useForm({});
    return (
        <div className="flex items-center justify-end gap-1">
            <button
                role="switch"
                type="button"
                aria-checked={rule.is_active}
                aria-label={'Enable ' + rule.name}
                disabled={toggle.processing}
                className={cn(
                    'mr-auto flex items-center gap-2 rounded text-xs sm:mr-3',
                    toggle.processing && 'opacity-60',
                )}
                onClick={() => {
                    toggle.transform(() => ({ is_active: !rule.is_active }));
                    toggle.patch('/rules/' + rule.id + '/toggle', { preserveScroll: true });
                }}
            >
                <span
                    className={cn(
                        'relative inline-block h-[18px] w-8 rounded-full transition-colors',
                        rule.is_active ? 'bg-zinc-900' : 'bg-zinc-300',
                    )}
                >
                    <span
                        className={cn(
                            'absolute top-[3px] left-[3px] size-3 rounded-full bg-white transition-transform',
                            rule.is_active && 'translate-x-[14px]',
                        )}
                    />
                </span>
                <span className="w-12 text-left text-zinc-600">
                    {rule.is_active ? 'Active' : 'Inactive'}
                </span>
            </button>
            <Button
                aria-label={'Edit ' + rule.name}
                title="Edit rule"
                size="icon"
                className="size-8 text-zinc-600"
                variant="ghost"
                onClick={edit}
            >
                <Pencil className="size-3.5" />
            </Button>
            <Button
                aria-label={'Delete ' + rule.name}
                title="Delete rule"
                size="icon"
                className="size-8 text-zinc-500 hover:bg-rose-50 hover:text-rose-700"
                variant="ghost"
                onClick={() => setDeleting(true)}
            >
                <Trash2 className="size-3.5" />
            </Button>
            <Dialog open={deleting} onOpenChange={setDeleting}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Delete rule?</DialogTitle>
                        <DialogDescription>
                            “{rule.name}” will no longer run. Existing tickets will keep their
                            priority and category.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button variant="outline">Cancel</Button>
                        </DialogClose>
                        <Button
                            variant="destructive"
                            disabled={remove.processing}
                            onClick={() =>
                                remove.delete('/rules/' + rule.id, {
                                    preserveScroll: true,
                                    onSuccess: () => setDeleting(false),
                                })
                            }
                        >
                            Delete rule
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}

export default function Rules({ rules }: { rules: TriageRule[] }) {
    const [editing, setEditing] = useState<TriageRule | 'new' | null>(null);
    return (
        <>
            <PageHeading
                title="Triage Rules"
                description="Rules run from top to bottom. The first active match wins."
                action={
                    <Button onClick={() => setEditing('new')}>
                        <Plus />
                        New rule
                    </Button>
                }
            />
            <section className="panel" aria-label="Triage rules">
                <div className="hidden grid-cols-[minmax(0,1fr)_145px_110px_184px] gap-4 border-b bg-zinc-50 px-5 py-3 text-xs font-medium text-zinc-500 xl:grid">
                    <span>Rule and condition</span>
                    <span>Category</span>
                    <span>Priority</span>
                    <span>Status</span>
                </div>
                <ol className="divide-y">
                    {rules.map((rule, index) => (
                        <li
                            key={rule.id}
                            className="grid items-center gap-4 px-4 py-5 sm:px-5 xl:grid-cols-[minmax(0,1fr)_145px_110px_184px]"
                        >
                            <div className="flex min-w-0 items-start gap-3">
                                <span className="pt-0.5 font-mono text-xs text-zinc-500">
                                    {String(index + 1).padStart(2, '0')}
                                </span>
                                <div className="min-w-0 space-y-1.5">
                                    <h2 className="text-[13px] font-semibold break-words">
                                        {rule.name}
                                    </h2>
                                    <p className="text-xs leading-5 text-zinc-500">
                                        {ruleFields[rule.match_field]} contains{' '}
                                        <code className="rounded border bg-zinc-50 px-1 py-0.5 break-all text-zinc-700">
                                            {rule.match_pattern}
                                        </code>
                                    </p>
                                    {rule.auto_escalate && (
                                        <span className="inline-flex items-center gap-1 text-xs text-sky-800">
                                            <ArrowUpRight className="size-3.5" />
                                            Auto-escalate to Linear
                                        </span>
                                    )}
                                </div>
                            </div>
                            <div className="flex flex-wrap items-center gap-4 pl-6 xl:contents">
                                <span className="text-[13px] text-zinc-600">
                                    {categories[rule.assign_category]}
                                </span>
                                <TicketPriority priority={rule.assign_priority} />
                            </div>
                            <RuleActions rule={rule} edit={() => setEditing(rule)} />
                        </li>
                    ))}
                </ol>
                {rules.length === 0 && (
                    <p className="p-10 text-center text-sm text-zinc-500">
                        No rules yet. Add a rule to triage incoming tickets.
                    </p>
                )}
            </section>
            {editing && (
                <RuleEditor
                    rule={editing === 'new' ? null : editing}
                    close={() => setEditing(null)}
                />
            )}
        </>
    );
}
