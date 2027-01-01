import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

export function AuthCard({
    title,
    description,
    children,
}: {
    title: string;
    description: string;
    children?: ReactNode;
}) {
    return (
        <main className="flex min-h-svh flex-col items-center justify-center gap-6 bg-sidebar p-4">
            <Head title={title} />
            <div className="flex items-center gap-2">
                <span className="flex size-9 items-center justify-center rounded-lg bg-primary text-lg font-semibold text-primary-foreground">
                    V
                </span>
                <span className="text-xl font-semibold">Vevey</span>
            </div>
            <section className="flex w-full max-w-sm flex-col gap-6 rounded-xl border bg-card p-6">
                <header className="flex flex-col gap-1">
                    <h1 className="text-lg font-semibold">{title}</h1>
                    <p className="text-sm text-muted-foreground">{description}</p>
                </header>
                {children}
            </section>
        </main>
    );
}
