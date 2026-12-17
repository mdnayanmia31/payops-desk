import { Link } from '@inertiajs/react';
import { Inbox } from 'lucide-react';

export function EmptyState({ title, clear }: { title: string; clear?: string }) {
    return (
        <div className="space-y-2 border-t px-6 py-16 text-center text-zinc-500">
            <Inbox className="mx-auto size-6" strokeWidth={1.5} />
            <p className="text-sm font-medium text-zinc-700">{title}</p>
            {clear && (
                <Link
                    className="text-xs underline underline-offset-4 hover:text-zinc-900"
                    href={clear}
                >
                    Clear filters
                </Link>
            )}
        </div>
    );
}
