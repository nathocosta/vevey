import { formatMoney, formatNumber } from '@/lib/format';
import { ProductPictureLink } from '@site/components/product-picture';
import { QuantityStepper } from '@site/components/quantity-stepper';
import { StoreButton } from '@site/components/store-button';
import { themeStyle } from '@site/lib/party-theme';
import { Link, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import items from '@/wayfinder/routes/site/cart/items';
import products from '@/wayfinder/routes/site/products';

type Line = Vevey.PanelSite.Features.Sales.Cart.Data.CartLineData;

const WAIT_MS = 350;

/**
 * The number answers each tap; only the last of a run of taps goes to the server. Who leaves the page before that has the
 * number saved first, and then goes where they were going: the payment never opens with the old quantity.
 */
function useLineQuantity(line: Line) {
    const [draft, setDraft] = useState<number | null>(null);
    const timer = useRef<ReturnType<typeof setTimeout>>(undefined);
    const unsaved = useRef<number | null>(null);

    const save = (then?: () => void) => {
        const quantity = unsaved.current;
        clearTimeout(timer.current);
        unsaved.current = null;
        router.visit(items.update(line.productId), {
            data: { quantity },
            preserveScroll: true,
            // The answer must not take away a tap made while it was on the way.
            preserveState: true,
            onSuccess: then,
        });
    };

    useEffect(() => {
        const stopListening = router.on('before', (event) => {
            const { visit } = event.detail;

            // Another line may have stopped this visit already; it starts again once that one is saved.
            if (unsaved.current === null || event.defaultPrevented || visit.prefetch || visit.method === 'patch') {
                return;
            }

            event.preventDefault();
            save(() =>
                router.visit(visit.url, {
                    method: visit.method,
                    data: visit.data,
                    preserveScroll: visit.preserveScroll,
                    preserveState: visit.preserveState,
                }),
            );
        });
        // The number of the server takes over only when nothing is left to save. A save stopped by the next one, of this
        // line or of another, has not brought it yet.
        const stopWaiting = router.on('finish', ({ detail: { visit } }) => {
            if (unsaved.current === null && !visit.async && !visit.interrupted && !visit.cancelled) {
                setDraft(null);
            }
        });

        return () => {
            stopListening();
            stopWaiting();
            clearTimeout(timer.current);
        };
    }, []);

    const change = (quantity: number) => {
        setDraft(quantity);
        unsaved.current = quantity;
        clearTimeout(timer.current);
        timer.current = setTimeout(save, WAIT_MS);
    };

    return [draft ?? line.quantity, change] as const;
}

function Problem({ line, onTakeAll }: { line: Line; onTakeAll: () => void }) {
    if (!line.isForSale || line.available === 0) {
        return (
            <p className="mt-1 font-semibold text-destructive">
                {line.isForSale ? 'Acabou.' : 'Saiu de venda.'} Tire da sacola para continuar.
            </p>
        );
    }

    if (line.quantity > line.available) {
        return (
            <div className="mt-1 flex flex-wrap items-center gap-3">
                <p className="font-semibold text-destructive">Só temos {formatNumber(line.available)} agora.</p>
                <StoreButton type="button" look="quiet" className="h-11 text-[15px]" onClick={onTakeAll}>
                    {`Levar ${formatNumber(line.available)}`}
                </StoreButton>
            </div>
        );
    }

    return null;
}

export function CartLine({ line }: { line: Line }) {
    const [quantity, changeQuantity] = useLineQuantity(line);
    const canBuy = line.isForSale && line.available > 0;

    return (
        <li
            style={themeStyle(line.color)}
            className="flex flex-wrap items-center gap-x-5 gap-y-3 rounded-xl bg-tint p-4 md:p-5"
        >
            <ProductPictureLink
                product={{ ...line, slug: line.isForSale ? line.slug : null }}
                className="w-20 shrink-0 md:w-24"
            />
            <div className="min-w-0 flex-[1_1_180px]">
                <h2 className="font-heading text-lg leading-snug font-bold">
                    {line.isForSale ? (
                        <Link href={products.show(line.slug)} className="underline-offset-4 hover:underline">
                            {line.name}
                        </Link>
                    ) : (
                        line.name
                    )}
                </h2>
                <p>{formatMoney(line.unitPriceCents)} cada</p>
                <Problem line={line} onTakeAll={() => changeQuantity(line.available)} />
            </div>
            <div className="flex flex-wrap items-center gap-x-3 gap-y-2 max-md:w-full md:gap-x-5">
                {canBuy && (
                    <QuantityStepper
                        name={line.name}
                        value={quantity}
                        max={line.available}
                        onValueChange={changeQuantity}
                    />
                )}
                <Link
                    href={items.destroy(line.productId)}
                    as="button"
                    preserveScroll
                    aria-label={`Tirar da sacola: ${line.name}`}
                    className="h-12 cursor-pointer underline underline-offset-4"
                >
                    Tirar
                </Link>
                {canBuy && (
                    <strong className="ml-auto text-right font-heading text-xl whitespace-nowrap tabular-nums md:min-w-24">
                        {formatMoney(line.unitPriceCents * quantity)}
                    </strong>
                )}
            </div>
        </li>
    );
}
