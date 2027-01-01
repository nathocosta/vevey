import { Drawing } from '@site/components/drawing';
import { themeStyle } from '@site/lib/party-theme';
import { Link } from '@inertiajs/react';
import { cn } from 'cn';
import products from '@/wayfinder/routes/site/products';

type Pictured = { name: string; imageUrl: string | null; color: string | null };

/** The photo of the product, or a drawing in its color while it has none. The name is always written beside it. */
export function ProductPicture({ product, className }: { product: Pictured; className?: string }) {
    if (product.imageUrl) {
        return (
            <img
                src={product.imageUrl}
                alt=""
                loading="lazy"
                className={cn('aspect-square rounded-xl object-cover', className)}
            />
        );
    }

    return (
        <span
            style={themeStyle(product.color)}
            className={cn(
                'block text-balloon',
                // White on a white page needs an edge.
                product.color === 'branco' && 'drop-shadow-[0_0_1px_#4b5563]',
                className,
            )}
        >
            <Drawing name={product.name} className="block w-full" />
        </span>
    );
}

/**
 * The picture opening the product, or only the picture when it has no page. The name beside it is the same link, so the
 * keyboard and screen readers skip this one.
 */
export function ProductPictureLink({
    product,
    className,
}: {
    product: Pictured & { slug: string | null };
    className?: string;
}) {
    if (product.slug === null) {
        return <ProductPicture product={product} className={className} />;
    }

    return (
        <Link href={products.show(product.slug)} tabIndex={-1} aria-hidden="true" className={cn('block', className)}>
            <ProductPicture product={product} className="w-full" />
        </Link>
    );
}
