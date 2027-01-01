import { CategoryMenu } from '@site/components/category-menu';
import { StoreLinkButton } from '@site/components/store-button';
import { StoreSearch } from '@site/components/store-search';
import { themeStyle } from '@site/lib/party-theme';
import { SHOP_ADDRESS } from '@site/lib/shop';
import { formatNumber } from '@/lib/format';
import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { home } from '@/wayfinder/routes/site';
import cart from '@/wayfinder/routes/site/cart';
import login from '@/wayfinder/routes/site/login';
import orders from '@/wayfinder/routes/site/orders';
import profile from '@/wayfinder/routes/site/profile';

const WIDTH = 'mx-auto w-full max-w-[1240px] px-6';
const NAV_LINK = 'py-2.5 font-heading font-semibold underline-offset-4 hover:underline';

function Header() {
    const { store } = usePage().props;

    return (
        <header className={`${WIDTH} flex flex-wrap items-center gap-x-3 gap-y-3 py-5 md:gap-x-7`}>
            <Link href={home()} className="font-heading text-[26px] font-extrabold tracking-tight">
                Vevey
            </Link>
            {store.categories.length > 0 && <CategoryMenu categories={store.categories} />}
            <StoreSearch />
            <Link
                href={store.customerName ? profile.edit() : login.create()}
                className={`${NAV_LINK} order-1 ml-auto text-[15px] md:order-none md:text-base`}
            >
                {store.customerName ? 'Minha conta' : 'Entrar'}
            </Link>
            <StoreLinkButton href={cart.show()} look="dark" className="order-1 h-[46px] md:order-none">
                Sacola ({formatNumber(store.cartCount)})
            </StoreLinkButton>
            <div aria-hidden="true" className="order-1 h-0 basis-full md:hidden" />
        </header>
    );
}

function Footer() {
    const { store } = usePage().props;

    return (
        <footer className="mt-auto bg-foreground text-background">
            <div className={`${WIDTH} flex flex-wrap gap-x-[72px] gap-y-7 py-12`}>
                <p className="flex-[1_1_260px]">
                    <strong className="block font-heading text-xl">Compre aqui e retire na loja</strong>
                    {SHOP_ADDRESS}
                </p>
                <p className="flex-[1_1_260px]">
                    <strong className="block font-heading text-xl">Pague com Pix</strong>O código vale{' '}
                    {store.minutesToPay} minutos e segura seus produtos
                </p>
                <div className="flex flex-col">
                    {store.customerName ? (
                        <>
                            <Link href={profile.edit()} className="py-2.5 underline underline-offset-4">
                                Conta de {store.customerName}
                            </Link>
                            <Link href={orders.index()} className="py-2.5 underline underline-offset-4">
                                Meus pedidos
                            </Link>
                            <Link
                                href={login.destroy()}
                                as="button"
                                className="cursor-pointer py-2.5 text-left underline underline-offset-4"
                            >
                                Sair da conta
                            </Link>
                        </>
                    ) : (
                        <Link href={login.create()} className="py-2.5 underline underline-offset-4">
                            Entrar na sua conta
                        </Link>
                    )}
                </div>
            </div>
        </footer>
    );
}

/**
 * Every page of the store: a band in the color of the party, with the header and the opening of the page, and the rest on white.
 */
export function StoreShell({
    color,
    opening,
    children,
}: {
    color: string | null | undefined;
    opening: ReactNode;
    children?: ReactNode;
}) {
    return (
        <div style={themeStyle(color)} className="flex min-h-dvh flex-col overflow-x-clip text-base leading-normal">
            <div className="bg-flood text-on-flood transition-colors duration-400 motion-reduce:transition-none">
                <Header />
                <div className={WIDTH}>{opening}</div>
            </div>
            <main className={`${WIDTH} py-14`}>{children}</main>
            <Footer />
        </div>
    );
}

export function PageTitle({ children }: { children: ReactNode }) {
    return (
        <h1 className="font-heading text-[clamp(36px,6vw,76px)] leading-none font-extrabold tracking-[-0.045em] text-balance">
            {children}
        </h1>
    );
}

export function SectionTitle({ children }: { children: ReactNode }) {
    return <h2 className="font-heading text-[28px] leading-tight font-extrabold tracking-[-0.03em]">{children}</h2>;
}
