import { formatDateTime, formatMoney, formatNumber } from '@/lib/format';
import type { Page } from '@/lib/page';
import { Pager } from '@site/components/pager';
import { ProductPicture } from '@site/components/product-picture';
import { StoreLinkButton } from '@site/components/store-button';
import { AccountNav } from '@site/components/account-nav';
import { PageTitle, StoreShell } from '@site/layouts/store-shell';
import { Head } from '@inertiajs/react';
import { home } from '@/wayfinder/routes/site';
import orders from '@/wayfinder/routes/site/orders';

type Order = Vevey.PanelSite.Features.Account.Orders.Data.SiteOrderRowData;

const PICTURES = 3;

/** What each tone of the server looks like as the background of an order. */
const BAND: Record<App.Enums.Tone, string> = {
    neutral: 'bg-[#f3f4f6]',
    info: 'bg-[#cfe1ff]',
    primary: 'bg-[#efe7fd]',
    success: 'bg-[#f3f4f6]',
    warning: 'bg-[#fef3c7]',
    danger: 'bg-[#f3f4f6]',
};

function OrderBand({ order }: { order: Order }) {
    return (
        <li
            className={`flex flex-wrap items-center gap-x-7 gap-y-4 rounded-xl p-5 md:p-6 ${BAND[order.situation.tone]}`}
        >
            <div aria-hidden="true" className="flex shrink-0 -space-x-4">
                {order.items.slice(0, PICTURES).map((item) => (
                    <ProductPicture key={item.id} product={item} className="w-[72px]" />
                ))}
            </div>
            {order.items.length > PICTURES && (
                <span className="-ml-4 font-heading font-bold whitespace-nowrap">
                    mais {formatNumber(order.items.length - PICTURES)}
                </span>
            )}
            <div className="min-w-0 flex-[1_1_280px]">
                <h2 className="font-heading text-2xl leading-tight font-extrabold tracking-tight">
                    {order.situation.label}
                </h2>
                <p className="mt-1">{order.note}</p>
                <p className="mt-1 text-[15px]">
                    Pedido <span className="whitespace-nowrap">{order.number}</span>, feito em{' '}
                    {formatDateTime(order.createdAt)}
                </p>
            </div>
            <div className="flex flex-wrap items-center gap-x-5 gap-y-3 max-md:w-full max-md:justify-between">
                <strong className="font-heading text-xl whitespace-nowrap">{formatMoney(order.totalCents)}</strong>
                <StoreLinkButton href={orders.show(order.id)} look={order.canPay ? 'main' : 'quiet'}>
                    {order.canPay ? 'Pagar com Pix' : 'Ver pedido'}
                </StoreLinkButton>
            </div>
        </li>
    );
}

export default function OrderList({ page }: { page: Page<Order> }) {
    return (
        <StoreShell
            color={page.rows[0]?.items.find((item) => item.color)?.color}
            opening={
                <div className="pt-6 pb-10">
                    <Head title="Meus pedidos" />
                    <PageTitle>Meus pedidos</PageTitle>
                    <AccountNav current="orders" />
                </div>
            }
        >
            {page.rows.length > 0 ? (
                <>
                    <ul className="flex flex-col gap-4">
                        {page.rows.map((order) => (
                            <OrderBand key={order.id} order={order} />
                        ))}
                    </ul>
                    <Pager page={page} to={(number) => orders.index({ query: { page: number } })} />
                </>
            ) : (
                <div className="flex flex-col items-start gap-6">
                    <p className="max-w-[52ch] text-lg">Você ainda não fez pedidos.</p>
                    <StoreLinkButton href={home()}>Escolher a cor da festa</StoreLinkButton>
                </div>
            )}
        </StoreShell>
    );
}
