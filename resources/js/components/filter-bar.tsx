import { Input } from '@/components/ui/input';
import { Link, router } from '@inertiajs/react';
import { Search, X } from 'lucide-react';
import { type ReactNode, useEffect, useRef, useState } from 'react';

export function withQuery(path: string, values: Record<string, string | number | undefined>) {
    const query = new URLSearchParams();
    for (const [key, value] of Object.entries(values)) {
        if (value !== undefined && value !== '' && value !== null) query.set(key, String(value));
    }
    return query.size ? path + '?' + query : path;
}

type Props = {
    path: string;
    filters: Record<string, string | undefined>;
    placeholder?: string;
    children: (apply: (field: string, value: string) => void) => ReactNode;
};

export function FilterBar({ path, filters, placeholder, children }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const debounce = useRef<ReturnType<typeof setTimeout> | undefined>(undefined);
    const cancelSearch = useRef<(() => void) | undefined>(undefined);
    useEffect(() => {
        setSearch(filters.search ?? '');
        return () => clearTimeout(debounce.current);
    }, [filters.search]);

    function apply(field: string, value: string) {
        clearTimeout(debounce.current);
        const next = { ...filters, search: search.trim(), [field]: value.trim() };
        router.get(
            withQuery(path, next),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: field === 'search',
                onCancelToken: ({ cancel }) => {
                    if (field === 'search') cancelSearch.current = cancel;
                },
                onFinish: () => {
                    cancelSearch.current = undefined;
                },
            },
        );
    }

    return (
        <div className="flex flex-wrap items-center gap-2">
            {placeholder && (
                <form
                    role="search"
                    className="relative min-w-0 grow basis-full sm:basis-60 lg:max-w-[390px]"
                    onSubmit={(event) => {
                        event.preventDefault();
                        apply('search', search);
                    }}
                >
                    <Search className="pointer-events-none absolute top-2.5 left-3 size-4 text-zinc-400" />
                    <Input
                        type="search"
                        maxLength={150}
                        className="bg-white pl-9 shadow-none md:text-[13px]"
                        placeholder={placeholder}
                        aria-label={placeholder}
                        value={search}
                        onChange={(event) => {
                            const term = event.target.value;
                            cancelSearch.current?.();
                            setSearch(term);
                            clearTimeout(debounce.current);
                            debounce.current = setTimeout(() => apply('search', term), 320);
                        }}
                    />
                </form>
            )}
            {children(apply)}
            {Object.values(filters).some(Boolean) && (
                <Link
                    href={path}
                    className="inline-flex items-center gap-1 px-1 py-2 text-xs text-zinc-600 hover:text-zinc-950"
                >
                    <X className="size-3.5" />
                    Clear
                </Link>
            )}
        </div>
    );
}
