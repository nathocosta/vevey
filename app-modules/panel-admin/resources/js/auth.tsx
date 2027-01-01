import { FlashToaster } from '@/components/flash-toaster';
import { ThemeProvider } from '@/components/theme-provider';
import { findPage } from '@admin/lib/find-page';
import { createInertiaApp } from '@inertiajs/react';
import type { ResolvedComponent } from '@inertiajs/react';
import '../../../../resources/css/app.css';
import { createRoot } from 'react-dom/client';

const pages = import.meta.glob<{ default: ResolvedComponent }>('./features/auth/pages/*.tsx');

/** Its own entry, so whoever is not signed in downloads only the login. */
void createInertiaApp({
    title: (title) => (title ? `${title} · Vevey` : 'Vevey'),
    resolve: (name) => findPage(pages, name),
    setup({ el, App, props }) {
        createRoot(el!).render(
            <ThemeProvider>
                <App {...props} />
                <FlashToaster />
            </ThemeProvider>,
        );
    },
    progress: { color: 'var(--primary)' },
});
