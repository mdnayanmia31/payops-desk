import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types';
import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';

export function Pagination({ page }: { page: Paginated<unknown> }) {
    const { links, meta } = page;
    if (!meta.total) return null;
    return (
        <footer className="flex flex-wrap items-center justify-between gap-2 border-t px-4 py-3 text-xs text-zinc-500">
            <span className="tabular-nums">
                {meta.from ?? 0}–{meta.to ?? 0} of {meta.total}
            </span>
            <nav aria-label="Pagination" className="flex items-center gap-2">
                <Button
                    size="icon"
                    variant="outline"
                    className="size-7"
                    disabled={!links.prev}
                    aria-label="Previous page"
                    asChild={!!links.prev}
                >
                    {links.prev ? (
                        <Link href={links.prev}>
                            <ChevronLeft />
                        </Link>
                    ) : (
                        <ChevronLeft />
                    )}
                </Button>
                <span>
                    Page {meta.current_page} of {meta.last_page}
                </span>
                <Button
                    size="icon"
                    variant="outline"
                    className="size-7"
                    disabled={!links.next}
                    aria-label="Next page"
                    asChild={!!links.next}
                >
                    {links.next ? (
                        <Link href={links.next}>
                            <ChevronRight />
                        </Link>
                    ) : (
                        <ChevronRight />
                    )}
                </Button>
            </nav>
        </footer>
    );
}
