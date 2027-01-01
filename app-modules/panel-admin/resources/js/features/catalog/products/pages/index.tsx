import { ConfirmDialog } from '@/components/confirm-dialog';
import { DataTable, columnsFor } from '@/components/data-table';
import { FormDialog } from '@/components/form-dialog';
import { PageHeader } from '@/components/page-header';
import { FilterSelect } from '@/components/table-filters';
import { ToneBadge } from '@/components/tone-badge';
import { useTour } from '@/components/tour';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useDialogSubject } from '@/hooks/use-dialog-subject';
import { useTableQuery } from '@/hooks/use-table-query';
import { formatDateTime, formatMoney } from '@/lib/format';
import type { Option, Page } from '@/lib/page';
import { ActiveBadge } from '@admin/components/active-badge';
import { DuplicateProductForm } from '@admin/features/catalog/products/components/duplicate-product-form';
import { productsTour } from '@admin/features/catalog/products/tour';
import { TRASH_FILTER } from '@admin/lib/trash-filter';
import { Link } from '@inertiajs/react';
import { ArchiveRestore, CopyPlus, Ellipsis, ImageOff, Pencil, Plus, Trash2 } from 'lucide-react';
import { useRef } from 'react';
import products from '@/wayfinder/routes/admin/products';

type Row = Vevey.PanelAdmin.Features.Catalog.Products.Data.ProductRowData;

type Props = {
    page: Page<Row>;
    categories: Option[];
    can: {
        create: boolean;
        update: boolean;
        duplicate: boolean;
        delete: boolean;
        deleteMany: boolean;
        restore: boolean;
        restoreMany: boolean;
    };
};

type Confirmation = { ids: string[]; restore: boolean; name: string | null };

const column = columnsFor<Row>();

export default function ProductsIndex({ page, categories, can }: Props) {
    useTour(productsTour);
    const table = useTableQuery('name');
    const duplication = useDialogSubject<Row>();
    const confirmation = useDialogSubject<Confirmation>();
    const clearSelection = useRef<() => void>(undefined);
    const deletedIds = new Set(page.rows.filter((row) => row.isDeleted).map((row) => row.id));

    const columns = column.columns([
        column.display({
            id: 'image',
            header: () => <span className="sr-only">Imagem</span>,
            cell: ({ row }) =>
                row.original.thumbnailUrl ? (
                    <img
                        src={row.original.thumbnailUrl}
                        alt=""
                        loading="lazy"
                        className="size-10 rounded-md border bg-muted object-cover"
                    />
                ) : (
                    <span className="flex size-10 items-center justify-center rounded-md border bg-muted text-muted-foreground">
                        <ImageOff className="size-4" />
                    </span>
                ),
            meta: { className: 'w-14' },
        }),
        column.accessor('name', {
            header: 'Nome',
            enableSorting: true,
            cell: ({ row }) => (
                <span className="flex items-center gap-2">
                    {can.update ? (
                        <Link
                            href={products.edit(row.original.id)}
                            prefetch
                            className="max-w-72 truncate font-medium underline-offset-4 hover:underline"
                        >
                            {row.original.name}
                        </Link>
                    ) : (
                        <span className="max-w-72 truncate font-medium">{row.original.name}</span>
                    )}
                    {row.original.isDeleted && <ToneBadge tone="danger">Excluído</ToneBadge>}
                </span>
            ),
        }),
        column.accessor('sku', { header: 'SKU', enableSorting: true, meta: { className: 'text-muted-foreground' } }),
        column.accessor('priceCents', {
            id: 'price',
            header: 'Preço',
            enableSorting: true,
            cell: ({ row }) => formatMoney(row.original.priceCents),
            meta: { className: 'text-right tabular-nums' },
        }),
        column.accessor('promoPriceCents', {
            id: 'promo_price',
            header: 'Promocional',
            enableSorting: true,
            cell: ({ row }) =>
                row.original.promoPriceCents === null ? '—' : formatMoney(row.original.promoPriceCents),
            meta: { className: 'text-right tabular-nums' },
        }),
        column.display({
            id: 'categories',
            header: 'Categorias',
            cell: ({ row }) => (
                <span className="flex max-w-60 flex-wrap gap-1">
                    {row.original.categories.map((category) => (
                        <ToneBadge key={category} tone="neutral">
                            {category}
                        </ToneBadge>
                    ))}
                </span>
            ),
        }),
        column.display({
            id: 'active',
            header: 'Situação',
            cell: ({ row }) => <ActiveBadge isActive={row.original.isActive} />,
        }),
        column.accessor('updatedAt', {
            id: 'updated_at',
            header: 'Atualizado',
            enableSorting: true,
            cell: ({ row }) => formatDateTime(row.original.updatedAt),
            meta: { className: 'tabular-nums text-muted-foreground' },
        }),
        column.display({
            id: 'actions',
            header: () => <span className="sr-only">Ações</span>,
            cell: ({ row: { original } }) => {
                const canDuplicate = can.duplicate && !original.isDeleted;
                const canTrash = original.isDeleted ? can.restore : can.delete;

                return (
                    (can.update || canDuplicate || canTrash) && (
                        <DropdownMenu>
                            <DropdownMenuTrigger
                                render={<Button variant="ghost" size="icon" aria-label={`Ações de ${original.name}`} />}
                            >
                                <Ellipsis />
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" className="min-w-40">
                                {can.update && (
                                    <DropdownMenuItem render={<Link href={products.edit(original.id)} />}>
                                        <Pencil />
                                        Editar
                                    </DropdownMenuItem>
                                )}
                                {canDuplicate && (
                                    <DropdownMenuItem onClick={() => duplication.open(original)}>
                                        <CopyPlus />
                                        Duplicar
                                    </DropdownMenuItem>
                                )}
                                {canTrash && (
                                    <DropdownMenuItem
                                        variant={original.isDeleted ? 'default' : 'destructive'}
                                        onClick={() =>
                                            confirmation.open({
                                                ids: [original.id],
                                                restore: original.isDeleted,
                                                name: original.name,
                                            })
                                        }
                                    >
                                        {original.isDeleted ? <ArchiveRestore /> : <Trash2 />}
                                        {original.isDeleted ? 'Restaurar' : 'Excluir'}
                                    </DropdownMenuItem>
                                )}
                            </DropdownMenuContent>
                        </DropdownMenu>
                    )
                );
            },
            meta: { className: 'w-12 text-right' },
        }),
    ]);

    const confirm = confirmation.subject;

    return (
        <>
            <PageHeader
                title="Produtos"
                actions={
                    can.create && (
                        <Button render={<Link href={products.create()} prefetch />} nativeButton={false}>
                            <Plus />
                            Novo produto
                        </Button>
                    )
                }
            />
            <DataTable
                columns={columns}
                page={page}
                table={table}
                getRowId={(row) => row.id}
                searchPlaceholder="Nome, descrição, SKU ou código de barras"
                emptyTitle="Nenhum produto ainda"
                emptyDescription="Crie o primeiro produto para começar a vender."
                filters={
                    <>
                        <FilterSelect table={table} name="category" label="Categoria" options={categories} />
                        <FilterSelect
                            table={table}
                            name="is_active"
                            label="Situação"
                            options={[
                                { value: '1', label: 'Ativos' },
                                { value: '0', label: 'Inativos' },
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
                                  confirmation.open({ ids: chosen, restore, name: null });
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
            <FormDialog
                open={duplication.isOpen}
                onOpenChange={duplication.setIsOpen}
                title="Duplicar produto"
                description="A cópia leva preços, categorias e atributos. Código de barras e imagens ficam."
            >
                {duplication.subject && (
                    <DuplicateProductForm product={duplication.subject} onDone={duplication.close} />
                )}
            </FormDialog>
            <ConfirmDialog
                open={confirmation.isOpen}
                onOpenChange={confirmation.setIsOpen}
                title={`${confirm?.restore ? 'Restaurar' : 'Excluir'} ${confirm?.name ?? `${confirm?.ids.length} ${confirm?.ids.length === 1 ? 'produto' : 'produtos'}`}`}
                description={
                    confirm?.restore
                        ? 'Volta para o catálogo.'
                        : 'Vai para a lixeira e sai da venda. Os pedidos antigos continuam iguais.'
                }
                confirmLabel={confirm?.restore ? 'Restaurar' : 'Excluir'}
                destructive={!confirm?.restore}
                action={confirm?.restore ? products.trash.destroy() : products.trash.store()}
                data={{ ids: confirm?.ids ?? [] }}
                onDone={() => clearSelection.current?.()}
            />
        </>
    );
}
