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
import { targets, type Ticket } from '@/types/ticket';
import { Form } from '@inertiajs/react';
import { ArrowUpRight } from 'lucide-react';

type Props = {
    ticket: Ticket;
    eventUid?: string;
    relayConfigured: boolean;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

export function EscalateDialog({ ticket, eventUid, relayConfigured, open, onOpenChange }: Props) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Escalate to engineering</DialogTitle>
                    <DialogDescription className="wrap-anywhere">
                        <code>{ticket.reference}</code> ·{' '}
                        <PaymentText>{ticket.subject}</PaymentText>
                    </DialogDescription>
                </DialogHeader>
                <Form
                    action={'/tickets/' + ticket.id + '/escalate'}
                    method="post"
                    onSuccess={() => onOpenChange(false)}
                    className="grid min-w-0 gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <FormField id="target" label="Target" error={errors.target}>
                                <SelectField id="target" name="target">
                                    <Options values={targets} />
                                </SelectField>
                            </FormField>
                            <FormField
                                id="reproduction_steps"
                                label="Reproduction steps"
                                error={errors.reproduction_steps}
                            >
                                <Textarea
                                    id="reproduction_steps"
                                    name="reproduction_steps"
                                    required
                                    rows={5}
                                    maxLength={4000}
                                    placeholder="Describe what you did, what you expected and what happened."
                                />
                            </FormField>
                            <div className="space-y-1 rounded-md border bg-zinc-50 p-3 text-xs leading-5 text-zinc-600">
                                {eventUid && (
                                    <p>
                                        Includes a JSON excerpt from{' '}
                                        <code className="break-all">{eventUid}</code>.
                                    </p>
                                )}
                                <p>
                                    {relayConfigured
                                        ? 'The configured webhook will receive the issue details.'
                                        : 'Local log only. No outbound webhook is configured.'}
                                </p>
                            </div>
                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button variant="outline" type="button">
                                        Cancel
                                    </Button>
                                </DialogClose>
                                <Button disabled={processing}>
                                    <ArrowUpRight />
                                    {processing ? 'Escalating…' : 'Escalate ticket'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
