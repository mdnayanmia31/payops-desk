import { FieldError } from '@/components/field-error';
import { FormField, Textarea } from '@/components/form-field';
import { PaymentText } from '@/components/payment-text';
import { Options, SelectField } from '@/components/select-field';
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
import type { Draft } from '@/types/operations';
import { failureReasons, type ReviewStatus } from '@/types/ticket';
import { useForm } from '@inertiajs/react';
import { Check, PencilLine, Send, X } from 'lucide-react';
import { useState } from 'react';

type Decision = Exclude<ReviewStatus, 'pending'>;

export function ReviewActions({ draft }: { draft: Draft }) {
    const [modal, setModal] = useState<'edited' | 'rejected' | null>(null);
    const form = useForm({ ai_review_status: '', edited_body: draft.body, ai_failure_reason: '' });
    const editing = modal === 'edited';

    function decide(decision: Decision) {
        form.transform((data) => ({
            ai_review_status: decision,
            edited_body: decision === 'edited' ? data.edited_body : null,
            ai_failure_reason: decision === 'approved' ? null : data.ai_failure_reason || null,
        }));
        form.patch('/ai-reviews/' + draft.id, {
            preserveScroll: true,
            onSuccess: () => setModal(null),
        });
    }

    function start(action: 'edited' | 'rejected') {
        form.reset();
        form.clearErrors();
        setModal(action);
    }

    return (
        <div className="space-y-2">
            {!modal && <FieldError message={form.errors.ai_review_status} />}
            <div className="flex flex-wrap items-center justify-end gap-2">
                <Button
                    size="sm"
                    variant="ghost"
                    className="mr-auto text-rose-700 hover:bg-rose-50 hover:text-rose-800"
                    disabled={form.processing}
                    onClick={() => start('rejected')}
                >
                    <X />
                    Reject
                </Button>
                <Button
                    size="sm"
                    variant="outline"
                    disabled={form.processing}
                    onClick={() => start('edited')}
                >
                    <PencilLine />
                    Edit &amp; Send
                </Button>
                <Button size="sm" disabled={form.processing} onClick={() => decide('approved')}>
                    <Check />
                    Approve
                </Button>
            </div>
            <Dialog
                open={modal !== null}
                onOpenChange={(open) => {
                    if (!open) setModal(null);
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{editing ? 'Edit & Send' : 'Reject draft'}</DialogTitle>
                        <DialogDescription>
                            <code>{draft.ticket.reference}</code> · {draft.ticket.merchant}
                        </DialogDescription>
                    </DialogHeader>
                    <form
                        className="grid gap-4"
                        onSubmit={(event) => {
                            event.preventDefault();
                            if (modal) decide(modal);
                        }}
                    >
                        {editing ? (
                            <FormField
                                id="edited_body"
                                label="Public reply"
                                error={form.errors.edited_body}
                            >
                                <Textarea
                                    required
                                    id="edited_body"
                                    value={form.data.edited_body}
                                    maxLength={10000}
                                    onChange={(event) =>
                                        form.setData('edited_body', event.target.value)
                                    }
                                    rows={6}
                                />
                            </FormField>
                        ) : (
                            <p className="max-h-40 overflow-auto rounded-md border bg-zinc-50 p-3 text-[13px] leading-5 whitespace-pre-wrap text-zinc-700">
                                <PaymentText>{draft.body}</PaymentText>
                            </p>
                        )}
                        <FormField
                            id="ai_failure_reason"
                            label={editing ? 'Failure reason (optional)' : 'Failure reason'}
                            error={form.errors.ai_failure_reason}
                        >
                            <SelectField
                                id="ai_failure_reason"
                                required={!editing}
                                value={form.data.ai_failure_reason}
                                onChange={(event) =>
                                    form.setData('ai_failure_reason', event.target.value)
                                }
                            >
                                <option value="" disabled={!editing}>
                                    {editing ? 'No failure' : 'Select a reason'}
                                </option>
                                <Options values={failureReasons} />
                            </SelectField>
                        </FormField>
                        <FieldError message={form.errors.ai_review_status} />
                        <DialogFooter>
                            <DialogClose asChild>
                                <Button variant="outline" type="button">
                                    Cancel
                                </Button>
                            </DialogClose>
                            <Button
                                variant={editing ? 'default' : 'destructive'}
                                disabled={
                                    form.processing ||
                                    (editing
                                        ? !form.data.edited_body.trim()
                                        : !form.data.ai_failure_reason)
                                }
                            >
                                {editing ? (
                                    <>
                                        <Send />
                                        Send reply
                                    </>
                                ) : (
                                    'Reject draft'
                                )}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}
