import { FormField } from '@/components/form-field';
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
import { Input } from '@/components/ui/input';
import { ruleFields, type TriageRule } from '@/types/operations';
import { categories, channels, priorities } from '@/types/ticket';
import { rails } from '@/types/webhook';
import { useForm } from '@inertiajs/react';

const examples = {
    event_type: 'bkash.payment.execution_timeout',
    subject: 'duplicate debit',
    channel: 'api_alert',
    source: 'sslcommerz',
};

export function RuleEditor({ rule, close }: { rule: TriageRule | null; close: () => void }) {
    const form = useForm({
        name: rule?.name ?? '',
        match_field: rule?.match_field ?? 'event_type',
        match_pattern: rule?.match_pattern ?? '',
        assign_priority: rule?.assign_priority ?? 'normal',
        assign_category: rule?.assign_category ?? 'general',
        auto_escalate: rule?.auto_escalate ?? false,
        is_active: rule?.is_active ?? true,
    });
    const { data, setData, errors } = form;
    const suggestions =
        data.match_field === 'channel' ? channels : data.match_field === 'source' ? rails : null;

    function submit() {
        const options = { preserveScroll: true, onSuccess: close };
        if (rule) form.patch('/rules/' + rule.id, options);
        else form.post('/rules', options);
    }

    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (!open) close();
            }}
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{rule ? 'Edit rule' : 'New rule'}</DialogTitle>
                    <DialogDescription>
                        Rules match text anywhere in the selected field, ignoring case.
                    </DialogDescription>
                </DialogHeader>
                <form
                    className="grid min-w-0 gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        submit();
                    }}
                >
                    <FormField id="rule-name" label="Rule name" error={errors.name}>
                        <Input
                            id="rule-name"
                            required
                            maxLength={100}
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                        />
                    </FormField>
                    <div className="grid gap-4 sm:grid-cols-[145px_minmax(0,1fr)]">
                        <FormField id="match_field" label="Match field" error={errors.match_field}>
                            <SelectField
                                id="match_field"
                                value={data.match_field}
                                onChange={(e) =>
                                    setData(
                                        'match_field',
                                        e.target.value as TriageRule['match_field'],
                                    )
                                }
                            >
                                <Options values={ruleFields} />
                            </SelectField>
                        </FormField>
                        <FormField id="match_pattern" label="Contains" error={errors.match_pattern}>
                            <Input
                                id="match_pattern"
                                required
                                maxLength={150}
                                className="font-mono md:text-xs"
                                list={suggestions ? 'match-suggestions' : undefined}
                                value={data.match_pattern}
                                placeholder={examples[data.match_field]}
                                onChange={(e) => setData('match_pattern', e.target.value)}
                            />
                            {suggestions && (
                                <datalist id="match-suggestions">
                                    <Options values={suggestions} />
                                </datalist>
                            )}
                        </FormField>
                    </div>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <FormField
                            id="assign_priority"
                            label="Assign priority"
                            error={errors.assign_priority}
                        >
                            <SelectField
                                id="assign_priority"
                                value={data.assign_priority}
                                onChange={(e) =>
                                    setData(
                                        'assign_priority',
                                        e.target.value as TriageRule['assign_priority'],
                                    )
                                }
                            >
                                <Options values={priorities} />
                            </SelectField>
                        </FormField>
                        <FormField
                            id="assign_category"
                            label="Assign category"
                            error={errors.assign_category}
                        >
                            <SelectField
                                id="assign_category"
                                value={data.assign_category}
                                onChange={(e) =>
                                    setData(
                                        'assign_category',
                                        e.target.value as TriageRule['assign_category'],
                                    )
                                }
                            >
                                <Options values={categories} />
                            </SelectField>
                        </FormField>
                    </div>
                    <div className="space-y-3 rounded-md border bg-zinc-50 p-4">
                        <label className="flex cursor-pointer items-center gap-2">
                            <input
                                className="size-4 accent-zinc-900"
                                type="checkbox"
                                checked={data.is_active}
                                onChange={(e) => setData('is_active', e.target.checked)}
                            />
                            Enable rule
                        </label>
                        <label className="flex cursor-pointer items-center gap-2">
                            <input
                                className="size-4 accent-zinc-900"
                                type="checkbox"
                                checked={data.auto_escalate}
                                onChange={(e) => setData('auto_escalate', e.target.checked)}
                            />
                            Automatically escalate to Linear
                        </label>
                        <p className="text-xs leading-5 text-zinc-500">
                            Automatic escalations use the configured relay or log the issue locally
                            when no relay is set.
                        </p>
                    </div>
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button variant="outline" type="button">
                                Cancel
                            </Button>
                        </DialogClose>
                        <Button disabled={form.processing}>
                            {rule ? 'Save changes' : 'Create rule'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
