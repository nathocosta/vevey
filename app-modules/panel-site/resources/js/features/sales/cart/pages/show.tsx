import { formatMoney } from '@/lib/format';
import { StoreLinkButton } from '@site/components/store-button';
import { CartLine } from '@site/features/sales/cart/components/cart-line';
import { PageTitle, SectionTitle, StoreShell } from '@site/layouts/store-shell';
import { SHOP_ADDRESS } from '@site/lib/shop';
import { Head, Link, usePage } from '@inertiajs/react';
import { home } from '@/wayfinder/routes/site';
import checkout from '@/wayfinder/routes/site/checkout';

type Cart = Vevey.PanelSite.Features.Sales.Cart.Data.CartData;

export default function ShowCart({ cart }: { cart: Cart }) {
    const { store } = usePage().props;
    const color = cart.lines.find((line) => line.color)?.color ?? null;

    if (cart.lines.length === 0) {
        return (
            <StoreShell
                color={null}
                opening={
                    <div className="pt-6 pb-14">
                        <Head title="Sacola" />
                        <PageTitle>A sacola está vazia</PageTitle>
                        <p className="mt-5 mb-7 text-lg">Comece pela cor da festa e veja o que combina com ela.</p>
                        <StoreLinkButton look="dark" href={home()}>
                            Escolher a cor da festa
                        </StoreLinkButton>
                    </div>
                }
            />
        );
    }

    return (
        <StoreShell
            color={color}
            opening={
                <div className="pt-6 pb-10">
                    <Head title="Sacola" />
                    <PageTitle>Sua sacola</PageTitle>
                </div>
            }
        >
            <div className="flex flex-wrap items-start gap-x-14 gap-y-12">
                <ul aria-label="Produtos na sacola" className="flex min-w-0 flex-[2_1_560px] flex-col gap-3">
                    {cart.lines.map((line) => (
                        <CartLine key={line.productId} line={line} />
                    ))}
                </ul>
                <section aria-label="Resumo" className="min-w-0 flex-[1_1_300px]">
                    <SectionTitle>Retirada na loja, grátis</SectionTitle>
                    <p className="mt-2">{SHOP_ADDRESS}</p>
                    <p className="mt-7 mb-4 flex items-baseline justify-between gap-4 font-heading font-extrabold">
                        <span className="text-xl">Total</span>
                        <span className="text-[40px] leading-none tracking-[-0.04em] tabular-nums">
                            {formatMoney(cart.totalCents)}
                        </span>
                    </p>
                    {cart.canCheckOut ? (
                        <StoreLinkButton href={checkout.create()} className="h-[52px] w-full text-[17px]">
                            {store.customerName ? 'Ir para o pagamento' : 'Entrar para comprar'}
                        </StoreLinkButton>
                    ) : (
                        <p role="alert" className="font-semibold text-destructive">
                            Ajuste os produtos marcados para seguir para o pagamento.
                        </p>
                    )}
                    {!store.customerName && (
                        <p className="mt-4">Para comprar é preciso entrar na sua conta. A sacola continua guardada.</p>
                    )}
                    <p className="mt-4">O pagamento é por Pix. Você tem {store.minutesToPay} minutos para pagar.</p>
                    <Link href={home()} className="mt-3 inline-block py-2.5 underline underline-offset-4">
                        Continuar comprando
                    </Link>
                </section>
            </div>
        </StoreShell>
    );
}
