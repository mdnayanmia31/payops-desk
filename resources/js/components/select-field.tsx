import { cn } from '@/lib/utils';
import { ChevronDown, type LucideIcon } from 'lucide-react';
import type { ComponentProps } from 'react';

type SelectProps = ComponentProps<'select'> & { icon?: LucideIcon };

export function SelectField({ icon: Icon, className, children, ...props }: SelectProps) {
    return (
        <span className="relative inline-flex min-w-0 items-center">
            {Icon && (
                <Icon className="pointer-events-none absolute left-3 size-3.5 text-zinc-500" />
            )}
            <select
                {...props}
                className={cn(
                    'h-9 w-full cursor-pointer appearance-none rounded-md border bg-white pr-8 pl-3 text-[13px] font-medium text-zinc-700 hover:border-zinc-300 focus-visible:ring-2 focus-visible:ring-zinc-300 focus-visible:outline-none disabled:opacity-60',
                    Icon && 'pl-9',
                    className,
                )}
            >
                {children}
            </select>
            <ChevronDown className="pointer-events-none absolute right-2.5 size-3.5 text-zinc-500" />
        </span>
    );
}

export function Options({ values }: { values: Record<string, string> }) {
    return Object.entries(values).map(([key, label]) => (
        <option key={key} value={key}>
            {label}
        </option>
    ));
}
