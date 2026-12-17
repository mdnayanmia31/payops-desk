import AppLayout from '@/layouts/app-layout';
import { createInertiaApp } from '@inertiajs/react';

void createInertiaApp({
    title: (title) => (title ? title + ' · PayOps Desk' : 'PayOps Desk'),
    layout: (name) => (name.startsWith('auth/') ? null : AppLayout),
    strictMode: true,
    progress: { color: '#52525b' },
});
