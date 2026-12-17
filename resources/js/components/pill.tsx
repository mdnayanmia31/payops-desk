import { cn } from '@/lib/utils';
import type { PropsWithChildren } from 'react';

const tones = {
    neutral: 'border-zinc-200 bg-zinc-50 text-zinc-600',
    success: 'border-emerald-200/70 bg-emerald-50 text-emerald-800',
    warning: 'border-amber-200/70 bg-amber-50 text-amber-800',
    danger: 'border-rose-200/70 bg-rose-50 text-rose-800',
    info: 'border-sky-200/70 bg-sky-50 text-sky-800',
};
export type Tone = keyof typeof tones;

export function Pill({
    tone = 'neutral',
    className,
    children,
}: PropsWithChildren<{ tone?: Tone; className?: string }>) {
    return (
        <span
            className={cn(
                'inline-flex w-fit shrink-0 items-center gap-1.5 rounded-md border px-2 py-0.5 text-[11.5px] leading-4 font-medium whitespace-nowrap',
                tones[tone],
                className,
            )}
        >
            {children}
        </span>
    );
}

export function HttpStatus({ code }: { code: number }) {
    const tone =
        code >= 500
            ? 'danger'
            : code >= 400
              ? 'warning'
              : code >= 200 && code < 300
                ? 'success'
                : 'neutral';
    return (
        <Pill className="font-mono text-xs" tone={tone}>
            {code}
        </Pill>
    );
}
