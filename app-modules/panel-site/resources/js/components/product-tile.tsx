import { AddToCart } from '@site/components/add-to-cart';
import { Price } from '@site/components/price';
import { ProductPictureLink } from '@site/components/product-picture';
import { themeStyle } from '@site/lib/party-theme';
import { Link } from '@inertiajs/react';
import products from '@/wayfinder/routes/site/products';

type Product = Vevey.PanelSite.Shared.Data.ProductCardData;

export function ProductTile({ product }: { product: Product }) {
    return (
        <article className="flex min-w-0 flex-col">
            <ProductPictureLink product={product} className="mx-auto w-[78%]" />
            <h3 className="mt-3.5 leading-snug font-medium">
                <Link href={products.show(product.slug)} prefetch className="underline-offset-4 hover:underline">
                    {product.name}
                </Link>
            </h3>
            <div className="mt-auto flex flex-wrap items-center justify-between gap-2 pt-2">
                <Price priceCents={product.priceCents} oldPriceCents={product.oldPriceCents} />
                <AddToCart product={product} look="quiet" className="h-11 px-3.5 text-[15px]">
                    Adicionar
                </AddToCart>
            </div>
        </article>
    );
}

/** The first product of the page, at four times the size of the others. */
export function LeadProduct({ product }: { product: Product }) {
    return (
        <article
            style={themeStyle(product.color)}
            className="col-span-2 flex min-w-0 flex-col rounded-xl bg-tint p-5 md:row-span-2 md:p-7"
        >
            <ProductPictureLink product={product} className="m-auto w-[74%]" />
            <h3 className="mt-5 font-heading text-[26px] leading-tight font-bold tracking-tight">
                <Link
                    href={products.show(product.slug)}
                    prefetch
                    className="underline decoration-2 underline-offset-[5px]"
                >
                    {product.name}
                </Link>
            </h3>
            <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
                <Price priceCents={product.priceCents} oldPriceCents={product.oldPriceCents} className="text-[22px]" />
                <AddToCart product={product}>Adicionar à sacola</AddToCart>
            </div>
        </article>
    );
}
