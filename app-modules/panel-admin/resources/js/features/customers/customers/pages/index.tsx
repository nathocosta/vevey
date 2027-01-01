import { ConfirmDialog } from '@/components/confirm-dialog';
import { DataTable, columnsFor } from '@/components/data-table';
import { PageHeader } from '@/components/page-header';
import { FilterSelect } from '@/components/table-filters';
import { ToneBadge } from '@/components/tone-badge';
import { useTour } from '@/components/tour';
import { Button } from '@/components/ui/button';
import { useDialogSubject } from '@/hooks/use-dialog-subject';
import { useTableQuery } from '@/hooks/use-table-query';
import { formatContact, formatCpf, formatDateTime } from '@/lib/format';
import type { Page } from '@/lib/page';
import { customersTour } from '@admin/features/customers/customers/tour';
import { TRASH_FILTER } from '@admin/lib/trash-filter';
import { Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useRef } from 'react';
import customers from '@/wayfinder/routes/admin/customers';

type Row = Vevey.PanelAdmin.Features.Customers.Customers.Data.CustomerRowData;
type Props = {
    page: Page<Row>;
    can: { create: boolean; delete: boolean; deleteMany: boolean; restore: boolean; restoreMany: boolean };
};

const column = columnsFor<Row>();

const columns = column.columns([
    column.accessor('name', {
        header: 'Nome',
        enableSorting: true,
        cell: ({ row: { original } }) => (
            <span className="flex items-center gap-2">
                <Link
                    href={customers.show(original.id)}
                    prefetch
                    className="max-w-72 truncate font-medium underline-offset-4 hover:underline"
                >
                    {original.name}
                </Link>
                {original.isDeleted && <ToneBadge tone="danger">Excluído</ToneBadge>}
            </span>
        ),
    }),
    column.display({
        id: 'contact',
        header: 'Contato principal',
        cell: ({ row: { original } }) => (
            <span className="flex flex-col">
                <span className="tabular-nums">
                    {original.contact && original.contactType
                        ? formatContact(original.contactType.value, original.contact)
                        : '—'}
                </span>
                {original.retiredMatch && (
                    <span className="text-xs text-warning">Contato antigo: {original.retiredMatch}</span>
                )}
            </span>
        ),
    }),
    column.display({
        id: 'cpf',
        header: 'CPF',
        cell: ({ row }) => (row.original.cpf ? formatCpf(row.original.cpf) : '—'),
        meta: { className: 'tabular-nums' },
    }),
    column.display({
        id: 'account',
        header: 'Conta no site',
        cell: ({ row }) => (
            <ToneBadge tone={row.original.hasAccount ? 'success' : 'neutral'}>
                {row.original.hasAccount ? 'Tem' : 'Não tem'}
            </ToneBadge>
        ),
    }),
    column.accessor('createdAt', {
        id: 'created_at',
        header: 'Cadastro',
        enableSorting: true,
        cell: ({ row }) => formatDateTime(row.original.createdAt),
        meta: { className: 'tabular-nums text-muted-foreground' },
    }),
]);

export default function CustomersIndex({ page, can }: Props) {
    useTour(customersTour);
    const table = useTableQuery('name');
    const confirmation = useDialogSubject<{ ids: string[]; restore: boolean }>();
    const clearSelection = useRef<() => void>(undefined);
    const deletedIds = new Set(page.rows.filter((row) => row.isDeleted).map((row) => row.id));
    const confirm = confirmation.subject;
    const count = confirm?.ids.length ?? 0;

    return (
        <>
            <PageHeader
                title="Clientes"
                actions={
                    can.create && (
                        <Button render={<Link href={customers.create()} prefetch />} nativeButton={false}>
                            <Plus />
                            Novo cliente
                        </Button>
                    )
                }
            />
            <DataTable
                columns={columns}
                page={page}
                table={table}
                getRowId={(row) => row.id}
                searchPlaceholder="Nome, telefone, e-mail ou CPF"
                emptyTitle="Nenhum cliente ainda"
                filters={
                    <>
                        <FilterSelect
                            table={table}
                            name="has_account"
                            label="Conta no site"
                            options={[
                                { value: '1', label: 'Com conta' },
                                { value: '0', label: 'Sem conta' },
                            ]}
                        />
                        <FilterSelect
                            table={table}
                            name="trashed"
                            label="Excluídos"
                            emptyLabel="Sem excluídos"
                            options={TRASH_FILTER}
                        />
                    </>
                }
                bulkActions={
                    can.deleteMany || can.restoreMany
                        ? (ids, clear) => {
                              const toRestore = ids.filter((id) => deletedIds.has(id));
                              const toDelete = ids.filter((id) => !deletedIds.has(id));
                              const ask = (chosen: string[], restore: boolean) => {
                                  clearSelection.current = clear;
                                  confirmation.open({ ids: chosen, restore });
                              };

                              return (
                                  <>
                                      {can.deleteMany && toDelete.length > 0 && (
                                          <Button size="sm" variant="destructive" onClick={() => ask(toDelete, false)}>
                                              Excluir {toDelete.length}
                                          </Button>
                                      )}
                                      {can.restoreMany && toRestore.length > 0 && (
                                          <Button size="sm" variant="outline" onClick={() => ask(toRestore, true)}>
                                              Restaurar {toRestore.length}
                                          </Button>
                                      )}
                                  </>
                              );
                          }
                        : undefined
                }
            />
            <ConfirmDialog
                open={confirmation.isOpen}
                onOpenChange={confirmation.setIsOpen}
                title={`${confirm?.restore ? 'Restaurar' : 'Excluir'} ${count} ${count === 1 ? 'cliente' : 'clientes'}`}
                description={
                    confirm?.restore
                        ? 'O cadastro volta para a lista.'
                        : 'O cadastro vai para a lixeira. Os pedidos continuam iguais.'
                }
                confirmLabel={confirm?.restore ? 'Restaurar' : 'Excluir'}
                destructive={!confirm?.restore}
                action={confirm?.restore ? customers.trash.destroy() : customers.trash.store()}
                data={{ ids: confirm?.ids ?? [] }}
                onDone={() => clearSelection.current?.()}
            />
        </>
    );
}
