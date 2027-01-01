import { StoreButton } from '@site/components/store-button';
import { useForm } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import items from '@/wayfinder/routes/site/cart/items';

/** Puts a product in the cart. Sold out, it says so instead. */
export function AddToCart({
    product,
    quantity = 1,
    look,
    className,
    children,
}: {
    product: { id: string; name: string; isAvailable: boolean };
    quantity?: number;
    children: string;
} & Pick<ComponentProps<typeof StoreButton>, 'look' | 'className'>) {
    const form = useForm({});

    if (!product.isAvailable) {
        return <p className="flex h-12 items-center font-semibold">Acabou</p>;
    }

    return (
        <StoreButton
            type="button"
            look={look}
            className={className}
            disabled={form.processing}
            aria-label={`${children}: ${product.name}`}
            onClick={() => {
                form.transform(() => ({ product_id: product.id, quantity }));
                form.submit(items.store(), { preserveScroll: true });
            }}
        >
            {children}
        </StoreButton>
    );
}
