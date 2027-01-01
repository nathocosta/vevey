import { columnsFor } from '@/components/data-table';
import { DataTable } from '@/components/data-table';
import { PageHeader } from '@/components/page-header';
import { FilterSelect, FilterToggle } from '@/components/table-filters';
import { OptionBadge } from '@/components/tone-badge';
import { useTour } from '@/components/tour';
import { Button } from '@/components/ui/button';
import { useTableQuery } from '@/hooks/use-table-query';
import { formatDateTime, formatMoney } from '@/lib/format';
import type { Option, Page } from '@/lib/page';
import { ordersTour } from '@admin/features/sales/orders/tour';
import { Link } from '@inertiajs/react';
import { Calculator } from 'lucide-react';
import orders from '@/wayfinder/routes/admin/orders';
import pointOfSale from '@/wayfinder/routes/admin/point-of-sale';

type Row = Vevey.PanelAdmin.Features.Sales.Orders.Data.OrderRowData;

type Props = {
    page: Page<Row>;
    paymentStatuses: Option[];
    fulfillmentStatuses: Option[];
    channels: Option[];
    deliveryMethods: Option[];
    canSell: boolean;
};

const column = columnsFor<Row>();

const columns = column.columns([
    column.accessor('number', {
        header: 'Número',
        cell: ({ row }) => (
            <Link
                href={orders.show(row.original.id)}
                prefetch
                className="font-medium tabular-nums underline-offset-4 hover:underline"
            >
                {row.original.number}
            </Link>
        ),
    }),
    column.accessor('createdAt', {
        id: 'created_at',
        header: 'Data',
        enableSorting: true,
        cell: ({ row }) => formatDateTime(row.original.createdAt),
        meta: { className: 'tabular-nums' },
    }),
    column.accessor('customerName', { header: 'Cliente', meta: { className: 'max-w-56 truncate' } }),
    column.accessor('totalCents', {
        id: 'total',
        header: 'Total',
        enableSorting: true,
        cell: ({ row }) => formatMoney(row.original.totalCents),
        meta: { className: 'text-right tabular-nums' },
    }),
    column.display({
        id: 'payment',
        header: 'Pagamento',
        cell: ({ row }) => <OptionBadge option={row.original.paymentStatus} />,
    }),
    column.display({
        id: 'fulfillment',
        header: 'Separação e entrega',
        cell: ({ row }) => <OptionBadge option={row.original.fulfillmentStatus} />,
    }),
    column.display({
        id: 'channel',
        header: 'Canal',
        cell: ({ row }) => <OptionBadge option={row.original.channel} />,
    }),
    column.display({
        id: 'delivery',
        header: 'Recebimento',
        cell: ({ row }) => <OptionBadge option={row.original.deliveryMethod} />,
    }),
]);

export default function OrdersIndex({
    page,
    paymentStatuses,
    fulfillmentStatuses,
    channels,
    deliveryMethods,
    canSell,
}: Props) {
    useTour(ordersTour);
    const table = useTableQuery('-created_at');

    return (
        <>
            <PageHeader
                title="Pedidos"
                actions={
                    canSell && (
                        <Button render={<Link href={pointOfSale.create()} prefetch />} nativeButton={false}>
                            <Calculator />
                            Balcão
                        </Button>
                    )
                }
            />
            <DataTable
                columns={columns}
                page={page}
                table={table}
                getRowId={(row) => row.id}
                searchPlaceholder="Número, cliente, e-mail ou telefone"
                emptyTitle="Nenhum pedido ainda"
                emptyDescription="Os pedidos do site, do WhatsApp e do balcão aparecem aqui."
                filters={
                    <>
                        <FilterSelect table={table} name="payment_status" label="Pagamento" options={paymentStatuses} />
                        <FilterSelect
                            table={table}
                            name="fulfillment_status"
                            label="Separação"
                            options={fulfillmentStatuses}
                        />
                        <FilterSelect table={table} name="channel" label="Canal" options={channels} />
                        <FilterSelect
                            table={table}
                            name="delivery_method"
                            label="Recebimento"
                            options={deliveryMethods}
                        />
                        <FilterToggle
                            table={table}
                            name="waiting_for_stock_decision"
                            label="Pago sem baixa no estoque"
                        />
                    </>
                }
            />
        </>
    );
}
