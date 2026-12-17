import { Pill, type Tone } from '@/components/pill';
import { cn, initials } from '@/lib/utils';
import {
    channels,
    priorities,
    reviewStatuses,
    ticketStatuses,
    type Channel,
    type Engineer,
    type Priority,
    type ReviewStatus,
    type Status,
} from '@/types/ticket';
import {
    ArrowUpRight,
    CircleCheck,
    CircleDashed,
    CircleDot,
    Clock3,
    Mail,
    OctagonAlert,
    Radio,
    Send,
} from 'lucide-react';

const statusStyle = {
    open: [CircleDashed, 'neutral'],
    investigating: [CircleDot, 'warning'],
    waiting_customer: [Clock3, 'neutral'],
    escalated: [ArrowUpRight, 'info'],
    resolved: [CircleCheck, 'success'],
} as const;

export function TicketStatus({ status }: { status: Status }) {
    const [Icon, tone] = statusStyle[status];
    return (
        <Pill tone={tone}>
            <Icon className="size-3.5" />
            {ticketStatuses[status]}
        </Pill>
    );
}

const reviewTones: Record<ReviewStatus, Tone> = {
    pending: 'neutral',
    approved: 'success',
    edited: 'warning',
    rejected: 'danger',
};
export function ReviewPill({ status }: { status: ReviewStatus }) {
    return <Pill tone={reviewTones[status]}>{reviewStatuses[status]}</Pill>;
}

export function TicketPriority({ priority }: { priority: Priority }) {
    if (priority === 'urgent')
        return (
            <Pill tone="danger">
                <OctagonAlert className="size-3.5" />
                Urgent
            </Pill>
        );
    const bars = { low: 1, normal: 2, high: 3 }[priority];
    return (
        <span className="inline-flex items-center gap-2 text-xs font-medium whitespace-nowrap text-zinc-600">
            <span aria-hidden className="flex h-3 items-end gap-[2px]">
                {['h-1', 'h-2', 'h-3'].map((height, index) => (
                    <span
                        key={height}
                        className={cn(
                            'w-[3px] rounded-[1px]',
                            height,
                            index < bars ? 'bg-zinc-600' : 'bg-zinc-200',
                        )}
                    />
                ))}
            </span>
            {priorities[priority]}
        </span>
    );
}

export function TicketChannel({ channel }: { channel: Channel }) {
    const Icon = { telegram: Send, email: Mail, api_alert: Radio }[channel];
    return (
        <span className="inline-flex items-center gap-1.5 text-xs whitespace-nowrap text-zinc-600">
            <Icon className="size-3.5 text-zinc-500" />
            {channels[channel]}
        </span>
    );
}

export function Assignee({ assignee }: { assignee: Engineer | null }) {
    if (!assignee) return <span className="text-xs text-zinc-500">Unassigned</span>;
    return (
        <span
            className="inline-flex items-center gap-2 text-xs whitespace-nowrap text-zinc-600"
            title={assignee.name}
        >
            <span className="grid size-6 place-items-center rounded-full border bg-zinc-100 text-[10px] font-medium">
                {initials(assignee.name)}
            </span>
            <span className="hidden 2xl:inline">
                {assignee.name.split(' ').slice(0, 2).join(' ')}
            </span>
            <span className="sr-only">{assignee.name}</span>
        </span>
    );
}
