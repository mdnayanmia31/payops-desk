import { fullTime, shortDate, shortTime } from '@/lib/dates';
import { cn } from '@/lib/utils';

export function Timestamp({ value, stacked = false }: { value: string; stacked?: boolean }) {
    return (
        <time
            className="inline-block font-mono text-xs whitespace-nowrap text-zinc-600"
            dateTime={value}
            title={fullTime(value)}
        >
            {shortDate(value)}{' '}
            <span className={cn(stacked && 'mt-0.5 block text-zinc-500')}>{shortTime(value)}</span>
        </time>
    );
}
