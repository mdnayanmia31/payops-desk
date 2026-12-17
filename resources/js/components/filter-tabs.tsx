import { withQuery } from '@/components/filter-bar';
import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';

type TabsProps<K extends string> = {
    path: string;
    field: string;
    labels: Record<K, string>;
    counts: Record<K, number>;
    filters: Record<string, string | undefined>;
    ariaLabel: string;
};

export function FilterTabs<K extends string>({
    path,
    field,
    labels,
    counts,
    filters,
    ariaLabel,
}: TabsProps<K>) {
    return (
        <nav aria-label={ariaLabel} className="mb-5 flex gap-5 overflow-x-auto border-b sm:gap-7">
            {(Object.keys(labels) as K[]).map((key) => {
                const active = key === (filters[field] || 'all');
                return (
                    <Link
                        key={key}
                        href={withQuery(path, {
                            ...filters,
                            [field]: key === 'all' ? undefined : key,
                        })}
                        aria-current={active ? 'page' : undefined}
                        className={cn(
                            'flex shrink-0 items-center gap-2 border-b-2 border-transparent px-0.5 pt-1 pb-3 text-[13px] font-medium whitespace-nowrap text-zinc-500 hover:text-zinc-900 focus-visible:-outline-offset-2',
                            active && 'border-zinc-900 text-zinc-900',
                        )}
                    >
                        {labels[key]}
                        <span
                            className={cn(
                                'min-w-5 rounded px-1.5 py-0.5 text-center text-[11px] leading-4 tabular-nums',
                                active ? 'bg-zinc-200 text-zinc-800' : 'bg-zinc-100 text-zinc-500',
                            )}
                        >
                            {counts[key]}
                        </span>
                    </Link>
                );
            })}
        </nav>
    );
}
