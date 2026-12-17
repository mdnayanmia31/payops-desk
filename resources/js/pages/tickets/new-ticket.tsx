import { FormField, Textarea } from '@/components/form-field';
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
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { categories, channels, priorities, type Merchant } from '@/types/ticket';
import { Form } from '@inertiajs/react';
import { Plus } from 'lucide-react';

export function NewTicket({ merchants }: { merchants: Pick<Merchant, 'id' | 'name'>[] }) {
    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button>
                    <Plus />
                    New ticket
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>New ticket</DialogTitle>
                    <DialogDescription>
                        Record a customer message or payment alert.
                    </DialogDescription>
                </DialogHeader>
                <Form action="/tickets" method="post" className="grid gap-4">
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-[1.5fr_1fr]">
                                <FormField
                                    id="merchant_id"
                                    label="Merchant"
                                    error={errors.merchant_id}
                                >
                                    <SelectField
                                        required
                                        id="merchant_id"
                                        name="merchant_id"
                                        defaultValue=""
                                    >
                                        <option disabled value="">
                                            Select merchant
                                        </option>
                                        {merchants.map((m) => (
                                            <option key={m.id} value={m.id}>
                                                {m.name}
                                            </option>
                                        ))}
                                    </SelectField>
                                </FormField>
                                <FormField id="channel" label="Channel" error={errors.channel}>
                                    <SelectField required id="channel" name="channel">
                                        <Options values={channels} />
                                    </SelectField>
                                </FormField>
                            </div>
                            <FormField id="subject" label="Subject" error={errors.subject}>
                                <Input name="subject" id="subject" required maxLength={200} />
                            </FormField>
                            <FormField id="body" label="Incoming message" error={errors.body}>
                                <Textarea
                                    id="body"
                                    name="body"
                                    required
                                    maxLength={10000}
                                    rows={4}
                                />
                            </FormField>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <FormField id="priority" label="Priority" error={errors.priority}>
                                    <SelectField id="priority" name="priority">
                                        <option value="">Use triage rules</option>
                                        <Options values={priorities} />
                                    </SelectField>
                                </FormField>
                                <FormField id="category" label="Category" error={errors.category}>
                                    <SelectField id="category" name="category">
                                        <option value="">Use triage rules</option>
                                        <Options values={categories} />
                                    </SelectField>
                                </FormField>
                            </div>
                            <p className="text-xs leading-5 text-zinc-500">
                                Without a matching rule, tickets default to normal priority and the
                                general category.
                            </p>
                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button variant="outline" type="button">
                                        Cancel
                                    </Button>
                                </DialogClose>
                                <Button disabled={processing}>Create ticket</Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
