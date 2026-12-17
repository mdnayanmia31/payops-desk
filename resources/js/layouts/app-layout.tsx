import { Brand } from '@/components/brand';
import { PaymentText } from '@/components/payment-text';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Sheet, SheetContent, SheetTitle, SheetTrigger } from '@/components/ui/sheet';
import { cn, initials } from '@/lib/utils';
import { Link, router, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    CheckCircle2,
    ChevronsUpDown,
    Inbox,
    LayoutDashboard,
    ListChecks,
    LogOut,
    Menu,
    Webhook,
    Workflow,
    X,
} from 'lucide-react';
import { type PropsWithChildren, useState } from 'react';

const navigation = [
    { name: 'Overview', href: '/dashboard', icon: LayoutDashboard },
    { name: 'Tickets', href: '/tickets', icon: Inbox },
    { name: 'Webhooks', href: '/webhooks', icon: Webhook },
    { name: 'AI Reviews', href: '/ai-reviews', icon: ListChecks },
    { name: 'Triage Rules', href: '/rules', icon: Workflow },
];

function Sidebar({ close }: { close?: () => void }) {
    const {
        url,
        props: {
            auth: { user },
        },
    } = usePage();
    const path = url.split('?')[0];

    if (!user) return null;

    return (
        <>
            <div className="px-5 pt-6 pb-8">
                <Brand />
            </div>
            <nav aria-label="Workspace" className="space-y-1 px-3">
                {navigation.map(({ name, href, icon: Icon }) => {
                    const active = path === href || path.startsWith(href + '/');
                    return (
                        <Link
                            key={href}
                            href={href}
                            onClick={close}
                            aria-current={active ? 'page' : undefined}
                            className={cn(
                                'flex items-center gap-3 rounded-md px-3 py-2.5 text-[13px] font-medium text-zinc-600 hover:bg-zinc-50',
                                active && 'bg-zinc-100 text-zinc-950 hover:bg-zinc-100',
                            )}
                        >
                            <Icon className="size-[17px]" strokeWidth={1.8} />
                            {name}
                        </Link>
                    );
                })}
            </nav>
            <div className="mt-auto border-t p-3">
                <DropdownMenu>
                    <DropdownMenuTrigger className="flex w-full items-center gap-2.5 rounded-md p-2 text-left hover:bg-zinc-50">
                        <span className="grid size-8 shrink-0 place-items-center rounded-full bg-zinc-200 text-xs font-semibold text-zinc-700">
                            {initials(user.name)}
                        </span>
                        <span className="min-w-0">
                            <span className="block truncate text-[13px] font-medium">
                                {user.name}
                            </span>
                            <span className="block truncate text-xs text-zinc-500 capitalize">
                                {user.role}
                            </span>
                        </span>
                        <ChevronsUpDown className="ml-auto size-4 shrink-0 text-zinc-500" />
                    </DropdownMenuTrigger>
                    <DropdownMenuContent className="w-[195px]" side="top" align="start">
                        <DropdownMenuItem onSelect={() => router.post('/logout')}>
                            <LogOut />
                            Sign out
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </>
    );
}

export default function AppLayout({ children }: PropsWithChildren) {
    const [open, setOpen] = useState(false);
    return (
        <>
            <a
                href="#workspace"
                className="sr-only focus:not-sr-only focus:fixed focus:top-1 focus:left-1 focus:z-50 focus:bg-white focus:p-3"
            >
                Skip to content
            </a>
            <aside className="fixed inset-y-0 left-0 hidden w-[220px] flex-col border-r bg-white md:flex">
                <Sidebar />
            </aside>
            <header className="flex items-center justify-between border-b bg-white px-5 py-3 md:hidden">
                <Brand />
                <Sheet open={open} onOpenChange={setOpen}>
                    <SheetTrigger asChild>
                        <Button aria-label="Open navigation" variant="ghost" size="icon">
                            <Menu />
                        </Button>
                    </SheetTrigger>
                    <SheetContent
                        side="left"
                        className="w-[260px] gap-0"
                        aria-describedby={undefined}
                    >
                        <SheetTitle className="sr-only">Workspace</SheetTitle>
                        <Sidebar close={() => setOpen(false)} />
                    </SheetContent>
                </Sheet>
            </header>
            <main id="workspace" className="md:ml-[220px]">
                <div className="mx-auto max-w-[1600px] p-4 sm:p-6 lg:p-8 xl:px-10">{children}</div>
            </main>
        </>
    );
}

export function Notice() {
    const { notice } = usePage().props;
    const [dismissed, setDismissed] = useState<typeof notice>(null);
    if (!notice || dismissed === notice) return null;
    const warning = notice.level === 'warning';
    const Icon = warning ? AlertCircle : CheckCircle2;
    return (
        <div
            role="status"
            className={cn(
                'mb-5 flex items-center gap-2.5 rounded-md border px-3 py-2 text-[13px]',
                warning
                    ? 'border-amber-200 bg-amber-50 text-amber-900'
                    : 'border-emerald-200 bg-emerald-50 text-emerald-900',
            )}
        >
            <Icon className="size-4 shrink-0" />
            <span className="min-w-0 wrap-anywhere">
                <PaymentText>{notice.message}</PaymentText>
            </span>
            <button
                className="ml-auto p-1"
                aria-label="Dismiss message"
                onClick={() => setDismissed(notice)}
            >
                <X className="size-4" />
            </button>
        </div>
    );
}
