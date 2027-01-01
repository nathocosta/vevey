import { formatDateTime, formatMoney, formatNumber } from '@/lib/format';
import { ProductPictureLink } from '@site/components/product-picture';
import { CancelOrder } from '@site/features/account/orders/components/cancel-order';
import { OrderSteps } from '@site/features/account/orders/components/order-steps';
import { PixPayment } from '@site/features/account/orders/components/pix-payment';
import { PageTitle, SectionTitle, StoreShell } from '@site/layouts/store-shell';
import { SHOP_ADDRESS } from '@site/lib/shop';
import { Head, Link, usePoll } from '@inertiajs/react';
import { useEffect } from 'react';
import orders from '@/wayfinder/routes/site/orders';
import products from '@/wayfinder/routes/site/products';

type Order = Vevey.PanelSite.Features.Account.Orders.Data.SiteOrderDetailData;

const ASK_EVERY_MS = 5000;

function Amount({ label, cents }: { label: string; cents: number }) {
    return (
        <p className="flex justify-between gap-4 border-t py-3">
            <span>{label}</span>
            <span className="tabular-nums">{formatMoney(cents)}</span>
        </p>
    );
}

export default function ShowOrder({ order }: { order: Order }) {
    const isWaiting = order.mayStillBePaid;
    const { start, stop } = usePoll(ASK_EVERY_MS, { only: ['order'] }, { autoStart: false });

    useEffect(() => {
        if (isWaiting) {
            start();
        } else {
            stop();
        }

        return stop;
        // The functions of usePoll are new on every render.
    }, [isWaiting]);

    return (
        <StoreShell
            color={order.items.find((item) => item.color)?.color}
            opening={
                <section className="pt-4 pb-12 text-center">
                    <Head title={`Pedido ${order.number}`} />
                    <Link href={orders.index()} className="inline-block py-2.5 underline underline-offset-4">
                        Voltar para meus pedidos
                    </Link>
                    <div role="status" className="mt-2">
                        <PageTitle>{order.situation.label}</PageTitle>
                        <p className="mx-auto mt-4 max-w-[56ch] text-lg">
                            Pedido <span className="whitespace-nowrap">{order.number}</span>. {order.note}
                        </p>
                    </div>
                    {order.steps.length > 0 && <OrderSteps steps={order.steps} />}
                </section>
            }
        >
            <div className="flex flex-wrap items-start gap-x-16 gap-y-12">
                <div className="flex min-w-0 flex-[2_1_520px] flex-col gap-12">
                    {order.pix && <PixPayment pix={order.pix} totalCents={order.totalCents} />}
                    <section>
                        <SectionTitle>Itens do pedido</SectionTitle>
                        <ul className="mt-4">
                            {order.items.map((item) => (
                                <li key={item.id} className="flex items-center gap-4 border-t py-3.5">
                                    <ProductPictureLink product={item} className="w-[72px] shrink-0" />
                                    <span className="min-w-0 flex-1">
                                        <strong className="block leading-snug">
                                            {item.slug ? (
                                                <Link
                                                    href={products.show(item.slug)}
                                                    className="underline-offset-4 hover:underline"
                                                >
                                                    {item.name}
                                                </Link>
                                            ) : (
                                                item.name
                                            )}
                                        </strong>
                                        <span className="text-[15px]">
                                            {formatNumber(item.quantity)} de {formatMoney(item.unitPriceCents)}
                                        </span>
                                    </span>
                                    <span className="font-heading text-lg font-bold whitespace-nowrap tabular-nums">
                                        {formatMoney(item.totalCents)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                        {order.shippingCents > 0 && <Amount label="Entrega" cents={order.shippingCents} />}
                        {order.discountCents > 0 && <Amount label="Desconto" cents={-order.discountCents} />}
                        <p className="flex items-baseline justify-between gap-4 border-t-2 border-foreground pt-4 font-heading text-[28px] font-extrabold">
                            <span>Total</span>
                            <span className="tabular-nums">{formatMoney(order.totalCents)}</span>
                        </p>
                    </section>
                </div>
                <div className="flex min-w-0 flex-[1_1_280px] flex-col gap-8">
                    <section>
                        <SectionTitle>{order.isPickup ? 'Retirada' : 'Entrega'}</SectionTitle>
                        <p className="mt-3">{order.isPickup ? SHOP_ADDRESS : order.address}</p>
                        {order.trackingCode && <p className="mt-1">Rastreio: {order.trackingCode}</p>}
                    </section>
                    {order.paidAt && (
                        <section>
                            <SectionTitle>Pagamento</SectionTitle>
                            <p className="mt-3">
                                {order.paymentMethod}, pago em {formatDateTime(order.paidAt)}
                            </p>
                        </section>
                    )}
                    {order.canCancel && <CancelOrder order={order} />}
                    {order.onlyShopCancels && (
                        <section>
                            <SectionTitle>Mudou de ideia?</SectionTitle>
                            <p className="mt-3">Este pedido já foi pago. Para cancelar, fale com a loja.</p>
                        </section>
                    )}
                </div>
            </div>
        </StoreShell>
    );
}
