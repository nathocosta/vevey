import { DataTable, columnsFor } from '@/components/data-table';
import { FormDialog } from '@/components/form-dialog';
import { PageHeader } from '@/components/page-header';
import { FilterToggle } from '@/components/table-filters';
import { ToneBadge } from '@/components/tone-badge';
import { useTour } from '@/components/tour';
import { Button } from '@/components/ui/button';
import { useDialogSubject } from '@/hooks/use-dialog-subject';
import { useTableQuery } from '@/hooks/use-table-query';
import { formatNumber } from '@/lib/format';
import type { Page } from '@/lib/page';
import { ReorderPointForm } from '@admin/features/inventory/stock-levels/components/reorder-point-form';
import { StockOperationForm } from '@admin/features/inventory/stock-levels/components/stock-operation-form';
import { stockLevelsTour } from '@admin/features/inventory/stock-levels/tour';
import { Link } from '@inertiajs/react';
import { BellPlus, ClipboardCheck, History, PackagePlus } from 'lucide-react';
import stockMovements from '@/wayfinder/routes/admin/stock-movements';

type Row = Vevey.PanelAdmin.Features.Inventory.StockLevels.Data.StockLevelRowData;
type Props = { page: Page<Row>; can: { post: boolean; setReorderPoint: boolean; seeMovements: boolean } };

const column = columnsFor<Row>();
const NUMBER = { className: 'text-right tabular-nums' };

export default function StockLevelsIndex({ page, can }: Props) {
    useTour(stockLevelsTour);
    const table = useTableQuery('available');
    const operation = useDialogSubject<'receipt' | 'count'>();
    const reorderPoint = useDialogSubject<Row>();

    const columns = column.columns([
        column.accessor('sku', { header: 'SKU', meta: { className: 'text-muted-foreground' } }),
        column.display({
            id: 'name',
            header: 'Produto',
            cell: ({ row: { original } }) => (
                <span className="flex items-center gap-2">
                    <span className="max-w-72 truncate font-medium">{original.name}</span>
                    {original.isNegative && <ToneBadge tone="danger">Negativo</ToneBadge>}
                    {original.isBelowReorderPoint && !original.isNegative && (
                        <ToneBadge tone="warning">Repor</ToneBadge>
                    )}
                </span>
            ),
        }),
        column.accessor('onHand', {
            id: 'on_hand',
            header: 'Em mãos',
            enableSorting: true,
            cell: ({ row }) => formatNumber(row.original.onHand),
            meta: NUMBER,
        }),
        column.accessor('reserved', {
            header: 'Reservado',
            enableSorting: true,
            cell: ({ row }) => formatNumber(row.original.reserved),
            meta: NUMBER,
        }),
        column.accessor('available', {
            header: 'Disponível',
            enableSorting: true,
            cell: ({ row }) => formatNumber(row.original.available),
            meta: { className: 'text-right font-medium tabular-nums' },
        }),
        column.accessor('reorderPoint', {
            id: 'reorder_point',
            header: 'Reposição',
            enableSorting: true,
            cell: ({ row }) => (row.original.reorderPoint === null ? '—' : formatNumber(row.original.reorderPoint)),
            meta: NUMBER,
        }),
        column.display({
            id: 'actions',
            header: () => <span className="sr-only">Ações</span>,
            cell: ({ row: { original } }) => (
                <>
                    {can.setReorderPoint && (
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label={`Ponto de reposição de ${original.name}`}
                            onClick={() => reorderPoint.open(original)}
                        >
                            <BellPlus />
                        </Button>
                    )}
                    {can.seeMovements && (
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label={`Movimentações de ${original.name}`}
                            render={
                                <Link
                                    href={stockMovements.index({ query: { filter: { product: original.productId } } })}
                                    prefetch
                                />
                            }
                            nativeButton={false}
                        >
                            <History />
                        </Button>
                    )}
                </>
            ),
            meta: { className: 'text-right' },
        }),
    ]);

    return (
        <>
            <PageHeader
                title="Estoque"
                actions={
                    can.post && (
                        <>
                            <Button variant="outline" onClick={() => operation.open('count')}>
                                <ClipboardCheck />
                                Contar
                            </Button>
                            <Button onClick={() => operation.open('receipt')}>
                                <PackagePlus />
                                Dar entrada
                            </Button>
                        </>
                    )
                }
            />
            <DataTable
                columns={columns}
                page={page}
                table={table}
                getRowId={(row) => row.productId}
                searchPlaceholder="Nome, SKU ou código de barras"
                emptyTitle="Nenhum saldo ainda"
                emptyDescription="O saldo de um produto aparece aqui depois da primeira entrada."
                filters={
                    <>
                        <FilterToggle table={table} name="below_reorder_point" label="Para repor" />
                        <FilterToggle table={table} name="negative" label="Negativos" />
                    </>
                }
            />
            <FormDialog
                open={operation.isOpen}
                onOpenChange={operation.setIsOpen}
                wide
                title={operation.subject === 'count' ? 'Contagem de estoque' : 'Entrada de mercadoria'}
                description={
                    operation.subject === 'count'
                        ? 'Informe quanto há na prateleira. A diferença vira um ajuste.'
                        : undefined
                }
            >
                {operation.subject && <StockOperationForm kind={operation.subject} onDone={operation.close} />}
            </FormDialog>
            <FormDialog
                open={reorderPoint.isOpen}
                onOpenChange={reorderPoint.setIsOpen}
                title={reorderPoint.subject?.name ?? ''}
            >
                {reorderPoint.subject && <ReorderPointForm level={reorderPoint.subject} onDone={reorderPoint.close} />}
            </FormDialog>
        </>
    );
}
