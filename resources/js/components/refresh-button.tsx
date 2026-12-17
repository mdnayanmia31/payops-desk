import { Button } from '@/components/ui/button';
import { router } from '@inertiajs/react';
import { RefreshCw } from 'lucide-react';
import { useState } from 'react';

export function RefreshButton() {
    const [busy, setBusy] = useState(false);
    return (
        <Button
            aria-label="Refresh"
            className="max-sm:size-9"
            variant="outline"
            disabled={busy}
            onClick={() => {
                setBusy(true);
                router.reload({ onFinish: () => setBusy(false) });
            }}
        >
            <RefreshCw className={busy ? 'animate-spin' : ''} />
            <span className="hidden sm:inline">Refresh</span>
        </Button>
    );
}
