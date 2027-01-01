import { formatMoney } from '@/lib/format';
import { cn } from 'cn';

export function Price({
    priceCents,
    oldPriceCents,
    className,
}: {
    priceCents: number;
    oldPriceCents: number | null;
    className?: string;
}) {
    return (
        <p className={cn('flex flex-wrap items-baseline gap-x-2 font-heading text-lg font-bold', className)}>
            <span>{formatMoney(priceCents)}</span>
            {oldPriceCents !== null && (
                <s className="font-sans text-[0.72em] font-normal">
                    <span className="sr-only">Antes </span>
                    {formatMoney(oldPriceCents)}
                </s>
            )}
        </p>
    );
}
