import { Notice } from '@/layouts/app-layout';
import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

export function PageHeading({
    title,
    description,
    action,
    showNotice = true,
}: {
    title: string;
    description?: ReactNode;
    action?: ReactNode;
    showNotice?: boolean;
}) {
    return (
        <>
            <Head title={title} />
            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">{title}</h1>
                    {description && <p className="mt-1 text-[13px] text-zinc-500">{description}</p>}
                </div>
                {action}
            </div>
            {showNotice && <Notice />}
        </>
    );
}
