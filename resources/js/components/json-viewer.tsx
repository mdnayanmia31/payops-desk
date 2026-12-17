import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { Check, Copy } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

export function JsonViewer({
    title,
    value,
    compact = false,
}: {
    title: string;
    value: unknown;
    compact?: boolean;
}) {
    const [copied, setCopied] = useState(false);
    const [manual, setManual] = useState(false);
    const ref = useRef<HTMLPreElement>(null);
    const json = JSON.stringify(value, null, 2);
    useEffect(() => {
        if (!copied) return;
        const timer = setTimeout(() => setCopied(false), 1800);
        return () => clearTimeout(timer);
    }, [copied]);
    async function copy() {
        try {
            await navigator.clipboard.writeText(json);
            setCopied(true);
            setManual(false);
        } catch {
            if (ref.current) window.getSelection()?.selectAllChildren(ref.current);
            setManual(true);
        }
    }
    return (
        <div className="min-w-0 overflow-hidden rounded-lg border bg-zinc-50">
            <div className="flex items-center justify-between border-b bg-white px-3 py-1.5">
                <span className="text-xs font-medium text-zinc-600">{title}</span>
                <Button
                    variant="ghost"
                    size="sm"
                    type="button"
                    className="h-6 gap-1.5 px-1.5 text-xs text-zinc-600"
                    onClick={copy}
                    aria-label={'Copy ' + title}
                >
                    {copied ? <Check className="size-3.5" /> : <Copy className="size-3.5" />}
                    <span aria-live="polite">
                        {copied ? 'Copied' : manual ? 'Select and copy' : 'Copy'}
                    </span>
                </Button>
            </div>
            <pre
                ref={ref}
                tabIndex={0}
                aria-label={title}
                className={cn(
                    'max-h-96 overflow-auto p-3 font-mono text-xs leading-relaxed break-words whitespace-pre-wrap text-zinc-700',
                    compact && 'max-h-60 text-[11px]',
                )}
            >
                {json}
            </pre>
        </div>
    );
}
