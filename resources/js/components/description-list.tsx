import { cn } from 'cn';
import type { ComponentProps, ReactNode } from 'react';

export function DescriptionList({ className, ...props }: ComponentProps<'dl'>) {
    return (
        <dl className={cn('grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-4', className)} {...props} />
    );
}

export function DescriptionItem({
    label,
    className,
    children,
}: {
    label: string;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={cn('flex min-w-0 flex-col items-start gap-1', className)}>
            <dt className="text-sm text-muted-foreground">{label}</dt>
            <dd className="max-w-full text-sm font-medium wrap-break-word">{children ?? '—'}</dd>
        </div>
    );
}
