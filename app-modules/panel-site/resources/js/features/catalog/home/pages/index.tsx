import { formatMoney } from '@/lib/format';
import { AddToCart } from '@site/components/add-to-cart';
import { Balloon } from '@site/components/drawing';
import { ProductPictureLink } from '@site/components/product-picture';
import { LeadProduct, ProductTile } from '@site/components/product-tile';
import { StoreShell } from '@site/layouts/store-shell';
import { themeStyle } from '@site/lib/party-theme';
import { Head, Link } from '@inertiajs/react';
import { cn } from 'cn';
import { useState } from 'react';
import { home } from '@/wayfinder/routes/site';
import productRoutes from '@/wayfinder/routes/site/products';

type Color = Vevey.PanelSite.Features.Catalog.Home.Data.PartyColorData;
type Product = Vevey.PanelSite.Shared.Data.ProductCardData;

/** The balloons are links, so a color can be shared and opened in another tab. */
function ColorPicker({
    colors,
    chosen,
    onPick,
}: {
    colors: Color[];
    chosen: string | undefined;
    onPick: (color: string | null) => void;
}) {
    return (
        <nav
            aria-label="Cor da festa"
            className="mt-7 flex items-end justify-center gap-x-[clamp(2px,2vw,32px)] max-md:-mx-3"
        >
            {colors.map((color) => {
                const isChosen = color.slug === chosen;

                return (
                    <Link
                        key={color.slug}
                        href={home({ query: { cor: color.slug } })}
                        preserveScroll
                        preserveState
                        prefetch
                        aria-current={isChosen ? 'true' : undefined}
                        onStart={() => onPick(color.slug)}
                        onFinish={() => onPick(null)}
                        className="min-w-0 flex-[0_1_220px] pb-[18px] font-heading text-[15px] font-bold md:text-lg"
                    >
                        <span style={themeStyle(color.slug)} className="block text-balloon">
                            <Balloon
                                className={cn(
                                    'block w-full origin-bottom transition-transform duration-350 ease-[cubic-bezier(.3,1.5,.5,1)] motion-reduce:transition-none',
                                    isChosen ? 'scale-100' : 'scale-[.74]',
                                )}
                            />
                        </span>
                        <span
                            className={cn(
                                'inline-block rounded-lg px-2 py-1 md:px-3.5',
                                isChosen && 'bg-foreground text-background',
                            )}
                        >
                            {color.name}
                        </span>
                    </Link>
                );
            })}
        </nav>
    );
}

export default function Home({
    colors,
    color,
    products,
    offer,
}: {
    colors: Color[];
    color: Color | null;
    products: Product[];
    offer: Product | null;
}) {
    // The band and the balloon answer the tap at once, before the products of that color arrive.
    const [picked, setPicked] = useState<string | null>(null);
    const chosen = picked ?? color?.slug;
    const [lead, ...others] = products;

    return (
        <StoreShell
            color={chosen}
            opening={
                <section className="pt-9 text-center">
                    <h1 className="font-heading text-[clamp(44px,8.4vw,116px)] leading-[.96] font-extrabold tracking-[-0.05em] text-balance [word-spacing:.07em]">
                        {colors.length > 0 ? 'A festa é de que cor?' : 'O que vai ter na festa?'}
                    </h1>
                    {colors.length > 0 && (
                        <>
                            <p className="mx-auto mt-5 max-w-[46ch] text-lg">
                                Toque em um balão. A loja mostra o que temos nessa cor e os doces para acompanhar.
                            </p>
                            <ColorPicker colors={colors} chosen={chosen} onPick={setPicked} />
                        </>
                    )}
                    {colors.length === 0 && <div className="pb-14" />}
                </section>
            }
        >
            <Head>
                <meta
                    name="description"
                    content="Balões, descartáveis, brigadeiros e bolos para festa. Escolha a cor, pague com Pix e retire na loja em Santo André."
                />
            </Head>

            <section aria-labelledby="goods" className={cn('transition-opacity', picked && 'opacity-60')}>
                <div className="mb-7 flex flex-wrap items-baseline justify-between gap-x-6 gap-y-2">
                    <h2
                        id="goods"
                        className="font-heading text-[40px] leading-[1.1] font-extrabold tracking-[-0.035em]"
                    >
                        {color ? `Tudo em ${color.name.toLowerCase()}` : 'Nossos produtos'}
                    </h2>
                    <Link
                        href={productRoutes.index({
                            query: color ? { 'filter[attributes]': `cor:${color.slug}` } : {},
                        })}
                        className="font-semibold underline underline-offset-4"
                    >
                        Filtrar por cor, tipo e tamanho
                    </Link>
                </div>
                {lead ? (
                    <div className="grid grid-cols-2 gap-x-6 gap-y-10 md:grid-cols-4">
                        <LeadProduct product={lead} />
                        {others.map((product) => (
                            <ProductTile key={product.id} product={product} />
                        ))}
                    </div>
                ) : (
                    <p className="text-lg">A loja ainda não tem produtos à venda. Volte em breve.</p>
                )}
            </section>

            {offer && offer.oldPriceCents !== null && (
                <section className="mt-20 flex flex-wrap items-center gap-x-16 gap-y-8">
                    <ProductPictureLink product={offer} className="max-w-[420px] min-w-0 flex-[1_1_280px]" />
                    <div className="min-w-0 flex-[1_1_380px]">
                        <h2 className="font-heading text-[clamp(32px,4.4vw,56px)] leading-[1.04] font-extrabold tracking-[-0.04em]">
                            <Link
                                href={productRoutes.show(offer.slug)}
                                className="decoration-4 underline-offset-8 hover:underline"
                            >
                                {offer.name}
                            </Link>{' '}
                            por {formatMoney(offer.priceCents)}
                        </h2>
                        <p className="mt-4 mb-6 text-lg">
                            Antes custava {formatMoney(offer.oldPriceCents)}. Você economiza{' '}
                            {formatMoney(offer.oldPriceCents - offer.priceCents)}.
                        </p>
                        <AddToCart product={offer}>Adicionar à sacola</AddToCart>
                    </div>
                </section>
            )}
        </StoreShell>
    );
}
