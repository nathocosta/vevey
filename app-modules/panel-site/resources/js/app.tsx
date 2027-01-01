import { FlashToaster } from '@/components/flash-toaster';
import { findPage } from '@/lib/find-page';
import { flushPrefetchAfterWrites } from '@/lib/prefetch';
import { createInertiaApp } from '@inertiajs/react';
import type { ResolvedComponent } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import '../css/site.css';

const pages = import.meta.glob<{ default: ResolvedComponent }>('./features/**/pages/*.tsx');

void createInertiaApp({
    title: (title) => (title ? `${title} · Vevey` : 'Vevey, balões, descartáveis e doces para festa'),
    resolve: (name) => findPage(pages, name),
    setup({ el, App, props }) {
        createRoot(el!).render(
            <>
                <App {...props} />
                {/* The store is light only, whatever the system prefers. */}
                <FlashToaster theme="light" />
            </>,
        );
    },
    progress: { color: 'var(--primary)' },
});

flushPrefetchAfterWrites();
