import type { User } from './index';

declare module '@inertiajs/core' {
    interface InertiaConfig {
        sharedPageProps: {
            auth: { user: User | null };
            notice: { message: string; level?: 'warning' | 'success' } | null;
            [key: string]: unknown;
        };
    }
}
