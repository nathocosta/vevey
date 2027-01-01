import { Head, Link } from '@inertiajs/react';
import { ChevronLeft } from 'lucide-react';
import type { ReactNode } from 'react';

type PageHeaderProps = {
    title: string;
    description?: ReactNode;
    back?: { href: string; label: string };
    actions?: ReactNode;
};

/** The title of the page and of the browser tab, with what can be done here. */
export function PageHeader({ title, description, back, actions }: PageHeaderProps) {
    return (
        <header className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <Head title={title} />
            <div className="flex min-w-0 flex-col gap-1">
                {back && (
                    <Link
                        href={back.href}
                        prefetch
                        className="flex w-fit items-center gap-1 rounded-sm text-sm text-muted-foreground outline-none hover:text-foreground focus-visible:ring-3 focus-visible:ring-ring/50"
                    >
                        <ChevronLeft className="size-4" />
                        {back.label}
                    </Link>
                )}
                <h1 className="truncate text-2xl font-semibold tracking-tight">{title}</h1>
                {description && <div className="text-sm text-muted-foreground">{description}</div>}
            </div>
            {actions && (
                <div data-tour="page-actions" className="flex flex-wrap items-center gap-2">
                    {actions}
                </div>
            )}
        </header>
    );
}
