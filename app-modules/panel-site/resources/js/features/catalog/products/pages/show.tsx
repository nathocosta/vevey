import { formatMoney } from '@/lib/format';
import { AddToCart } from '@site/components/add-to-cart';
import { Balloon, Drawing } from '@site/components/drawing';
import { Price } from '@site/components/price';
import { ProductTile } from '@site/components/product-tile';
import { QuantityStepper } from '@site/components/quantity-stepper';
import { SectionTitle, StoreShell } from '@site/layouts/store-shell';
import { themeStyle } from '@site/lib/party-theme';
import { Head, Link } from '@inertiajs/react';
import { cn } from 'cn';
import { useState } from 'react';
import products from '@/wayfinder/routes/site/products';

type Product = Vevey.PanelSite.Features.Catalog.Products.Data.ProductDetailData;
type Card = Vevey.PanelSite.Shared.Data.ProductCardData;

const FEW = 5;

function Pictures({ product }: { product: Product }) {
    const [shown, setShown] = useState(0);

    if (product.imageUrls.length === 0) {
        return <Drawing name={product.name} className="mx-auto block w-full max-w-[440px] text-balloon" />;
    }

    return (
        <div>
            <img
                src={product.imageUrls[shown]}
                alt={product.name}
                className="aspect-square w-full rounded-xl object-cover"
            />
            {product.imageUrls.length > 1 && (
                <ul className="mt-3 flex flex-wrap gap-3">
                    {product.imageUrls.map((url, index) => (
                        <li key={url}>
                            <button
                                type="button"
                                aria-label={`Foto ${index + 1}`}
                                aria-pressed={index === shown}
                                onClick={() => setShown(index)}
                                className="block cursor-pointer rounded-lg border-3 border-transparent aria-pressed:border-foreground"
                            >
                                <img src={url} alt="" className="size-16 rounded-md object-cover" />
                            </button>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}

function OtherColors({ product }: { product: Product }) {
    return (
        <nav aria-labelledby="colors" className="mt-7">
            <h2 id="colors" className="font-heading font-bold">
                Este produto em outras cores
            </h2>
            <ul className="mt-2 flex flex-wrap gap-2">
                {product.colors.map((sibling) => (
                    <li key={sibling.productSlug}>
                        <Link
                            href={products.show(sibling.productSlug)}
                            prefetch
                            aria-current={sibling.productSlug === product.slug ? 'page' : undefined}
                            style={themeStyle(sibling.color)}
                            className={cn(
                                'flex w-[76px] flex-col items-center rounded-lg border-3 border-transparent bg-background p-1.5 text-sm font-semibold text-foreground',
                                'aria-[current]:border-foreground',
                            )}
                        >
                            <Balloon className="w-11 text-balloon" />
                            {sibling.colorName}
                        </Link>
                    </li>
                ))}
            </ul>
        </nav>
    );
}

function Buy({ product }: { product: Product }) {
    const [quantity, setQuantity] = useState(1);
    const isAvailable = product.available > 0;

    if (!isAvailable) {
        return <p className="mt-8 font-heading text-2xl font-bold">Acabou por enquanto</p>;
    }

    return (
        <>
            <div className="mt-8 flex flex-wrap items-center gap-3">
                <QuantityStepper
                    name={product.name}
                    value={quantity}
                    max={product.available}
                    onValueChange={setQuantity}
                />
                <AddToCart
                    product={{ ...product, isAvailable }}
                    quantity={quantity}
                    className="h-[52px] px-6 text-[17px]"
                >
                    {`Adicionar ${quantity} por ${formatMoney(product.priceCents * quantity)}`}
                </AddToCart>
            </div>
            {product.available <= FEW && (
                <p className="mt-3 font-semibold">
                    {product.available === 1 ? 'É o último' : `Só temos ${product.available}`}
                </p>
            )}
        </>
    );
}

export default function ShowProduct({ product, pairs }: { product: Product; pairs: Card[] }) {
    return (
        <StoreShell
            color={product.color}
            opening={
                <div className="grid items-center gap-x-16 gap-y-8 pt-4 pb-14 md:grid-cols-2">
                    <Pictures product={product} />
                    <div className="min-w-0">
                        <h1 className="font-heading text-[clamp(34px,4.8vw,64px)] leading-[1.02] font-extrabold tracking-[-0.04em] text-balance">
                            {product.name}
                        </h1>
                        <Price
                            priceCents={product.priceCents}
                            oldPriceCents={product.oldPriceCents}
                            className="mt-5 text-[32px]"
                        />
                        {product.colors.length > 0 && <OtherColors product={product} />}
                        {/* Another color is another product, with its own quantity. */}
                        <Buy key={product.id} product={product} />
                    </div>
                </div>
            }
        >
            <Head title={product.name}>
                <meta
                    name="description"
                    content={product.description ?? `${product.name} na Vevey. Pague com Pix e retire na loja.`}
                />
            </Head>
            <div className="flex flex-wrap gap-x-16 gap-y-12">
                <section className="min-w-0 flex-[1_1_300px]">
                    <SectionTitle>Sobre o produto</SectionTitle>
                    {product.description && (
                        <p className="mt-4 max-w-[60ch] whitespace-pre-line">{product.description}</p>
                    )}
                    <dl className="mt-4 grid grid-cols-[auto_minmax(0,1fr)] gap-x-6 gap-y-2.5">
                        {product.attributes.map((attribute) => (
                            <div key={`${attribute.name}-${attribute.value}`} className="contents">
                                <dt className="text-muted-foreground">{attribute.name}</dt>
                                <dd className="font-semibold">{attribute.value}</dd>
                            </div>
                        ))}
                        <dt className="text-muted-foreground">Código</dt>
                        <dd className="font-semibold">{product.sku}</dd>
                    </dl>
                </section>
                {pairs.length > 0 && (
                    <section className="min-w-0 flex-[2_1_520px]">
                        <SectionTitle>
                            {product.colorName
                                ? `Para completar a mesa em ${product.colorName.toLowerCase()}`
                                : 'Para completar a mesa'}
                        </SectionTitle>
                        <div className="mt-6 grid grid-cols-2 gap-6 md:grid-cols-3">
                            {pairs.map((pair) => (
                                <ProductTile key={pair.id} product={pair} />
                            ))}
                        </div>
                    </section>
                )}
            </div>
        </StoreShell>
    );
}
