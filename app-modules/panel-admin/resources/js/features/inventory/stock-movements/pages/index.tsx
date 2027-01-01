import { X } from 'lucide-react';
import { DataTable, columnsFor } from '@/components/data-table';
import { PageHeader } from '@/components/page-header';
import { SearchPicker } from '@/components/search-picker';
import { FilterSelect } from '@/components/table-filters';
import { OptionBadge } from '@/components/tone-badge';
import { useTour } from '@/components/tour';
import { Button } from '@/components/ui/button';
import { useTableQuery } from '@/hooks/use-table-query';
import { formatDateTime, formatNumber } from '@/lib/format';
import type { Option, Page } from '@/lib/page';
import { stockMovementsTour } from '@admin/features/inventory/stock-movements/tour';
import { Link } from '@inertiajs/react';
import orders from '@/wayfinder/routes/admin/orders';
import stockLevels from '@/wayfinder/routes/admin/stock-levels';

type Row = Vevey.PanelAdmin.Features.Inventory.StockMovements.Data.StockMovementRowData;
type Props = { page: Page<Row>; product: Option | null; reasons: Option[]; directions: Option[] };

const column = columnsFor<Row>();

const columns = column.columns([
    column.accessor('createdAt', {
        id: 'created_at',
        header: 'Data',
        enableSorting: true,
        cell: ({ row }) => formatDateTime(row.original.createdAt),
        meta: { className: 'tabular-nums' },
    }),
    column.display({
        id: 'product',
        header: 'Produto',
        cell: ({ row: { original } }) => (
            <span className="flex max-w-64 flex-col">
                <span className="truncate font-medium">{original.name}</span>
                <span className="text-xs text-muted-foreground">{original.sku}</span>
            </span>
        ),
    }),
    column.display({ id: 'reason', header: 'Motivo', cell: ({ row }) => <OptionBadge option={row.original.reason} /> }),
    column.display({
        id: 'quantity',
        header: 'Quantidade',
        cell: ({ row: { original } }) => (
            <span className={original.quantity < 0 ? 'text-destructive' : 'text-success'}>
                {original.quantity > 0 && '+'}
                {formatNumber(original.quantity)}
            </span>
        ),
        meta: { className: 'text-right font-medium tabular-nums' },
    }),
    column.display({
        id: 'balance',
        header: 'Saldo',
        cell: ({ row }) => formatNumber(row.original.balanceAfter),
        meta: { className: 'text-right tabular-nums' },
    }),
    column.display({
        id: 'origin',
        header: 'Origem',
        cell: ({ row: { original } }) =>
            original.orderId ? (
                <Link href={orders.show(original.orderId)} prefetch className="underline underline-offset-4">
                    {original.origin}
                </Link>
            ) : (
                original.origin
            ),
    }),
    column.display({ id: 'user', header: 'Por', cell: ({ row }) => row.original.userName ?? '—' }),
    column.display({
        id: 'note',
        header: 'Observação',
        cell: ({ row }) => row.original.note ?? '—',
        meta: { className: 'max-w-60 truncate text-muted-foreground' },
    }),
]);

export default function StockMovementsIndex({ page, product, reasons, directions }: Props) {
    useTour(stockMovementsTour);
    const table = useTableQuery('-created_at', ['page', 'product']);

    return (
        <>
            <PageHeader title="Movimentações" description="Tudo o que entrou e saiu do estoque. Nada aqui é apagado." />
            <DataTable
                columns={columns}
                page={page}
                table={table}
                getRowId={(row) => row.id}
                emptyTitle="Nenhuma movimentação ainda"
                filters={
                    <>
                        {product && table.query.filters.product ? (
                            <Button
                                variant="secondary"
                                aria-label={`Tirar o filtro do produto ${product.label}`}
                                onClick={() => table.setFilter('product', '')}
                            >
                                <span className="max-w-64 truncate">{product.label}</span>
                                <X />
                            </Button>
                        ) : (
                            <SearchPicker<Option>
                                className="sm:w-80"
                                url={stockLevels.products.url()}
                                placeholder="Filtrar por produto"
                                getKey={(option) => option.value}
                                getLabel={(option) => option.label}
                                onPick={(option) => table.setFilter('product', option.value)}
                            />
                        )}
                        <FilterSelect table={table} name="direction" label="Sentido" options={directions} />
                        <FilterSelect table={table} name="reason" label="Motivo" options={reasons} />
                    </>
                }
            />
        </>
    );
}
