import { FieldError } from '@/components/field-error';
import { cn } from '@/lib/utils';
import type { ComponentProps, PropsWithChildren } from 'react';

export function FormField({
    id,
    label,
    error,
    children,
}: PropsWithChildren<{ id: string; label: string; error?: string }>) {
    return (
        <div className="grid min-w-0 gap-1.5">
            <label htmlFor={id}>{label}</label>
            {children}
            <FieldError message={error} />
        </div>
    );
}

export function Textarea({ className, ...props }: ComponentProps<'textarea'>) {
    return (
        <textarea
            {...props}
            className={cn(
                'w-full resize-y rounded-md border bg-white px-3 py-2 text-sm focus-visible:border-zinc-400 focus-visible:ring-2 focus-visible:ring-zinc-200 focus-visible:outline-none',
                className,
            )}
        />
    );
}
