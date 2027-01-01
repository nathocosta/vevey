import { FlashToaster } from '@/components/flash-toaster';
import { ThemeProvider } from '@/components/theme-provider';
import { TooltipProvider } from '@/components/ui/tooltip';
import { flushPrefetchAfterWrites } from '@/lib/prefetch';
import { findPage } from '@admin/lib/find-page';
import { createInertiaApp } from '@inertiajs/react';
import type { ResolvedComponent } from '@inertiajs/react';
import type { ReactNode } from 'react';
import '../../../../resources/css/app.css';
import AdminLayout from '@admin/layouts/admin-layout';
import { createRoot } from 'react-dom/client';

const pages = import.meta.glob<{ default: ResolvedComponent }>(['./features/**/pages/*.tsx', '!./features/auth/**']);

void createInertiaApp({
    title: (title) => (title ? `${title} · Vevey` : 'Vevey'),
    resolve: async (name) => {
        const page = await findPage(pages, name);

        page.layout ??= (children: ReactNode) => <AdminLayout>{children}</AdminLayout>;

        return page;
    },
    setup({ el, App, props }) {
        createRoot(el!).render(
            <ThemeProvider>
                <TooltipProvider>
                    <App {...props} />
                    <FlashToaster />
                </TooltipProvider>
            </ThemeProvider>,
        );
    },
    progress: { color: 'var(--primary)' },
});

flushPrefetchAfterWrites();
