import { withQuery } from '@/components/filter-bar';
import { FormField, Textarea } from '@/components/form-field';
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
import type { Ticket } from '@/types/ticket';
import { Form, Link } from '@inertiajs/react';
import { FilePenLine } from 'lucide-react';
import { useState } from 'react';

export function DraftAction({ ticket, pending }: { ticket: Ticket; pending: boolean }) {
    const [open, setOpen] = useState(false);
    if (pending) {
        return (
            <Button variant="outline" asChild>
                <Link
                    href={withQuery('/ai-reviews', {
                        search: ticket.reference,
                        ai_review_status: 'pending',
                    })}
                >
                    <FilePenLine />
                    Review draft
                </Link>
            </Button>
        );
    }
    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline">
                    <FilePenLine />
                    Add draft
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Add a draft for review</DialogTitle>
                    <DialogDescription>
                        Paste the original automated reply for <code>{ticket.reference}</code>. The
                        draft stays internal until reviewed.
                    </DialogDescription>
                </DialogHeader>
                <Form
                    action={'/tickets/' + ticket.id + '/drafts'}
                    method="post"
                    className="space-y-4"
                    onSuccess={() => setOpen(false)}
                >
                    {({ processing, errors }) => (
                        <>
                            <FormField id="draft" label="Draft reply" error={errors.body}>
                                <Textarea
                                    id="draft"
                                    name="body"
                                    required
                                    rows={6}
                                    maxLength={10000}
                                />
                            </FormField>
                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button variant="outline" type="button">
                                        Cancel
                                    </Button>
                                </DialogClose>
                                <Button disabled={processing}>Queue for review</Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
