import { ConfirmDialog } from '@/components/confirm-dialog';
import { DataTable, columnsFor } from '@/components/data-table';
import { FormDialog } from '@/components/form-dialog';
import { PageHeader } from '@/components/page-header';
import { ToneBadge } from '@/components/tone-badge';
import { useTour } from '@/components/tour';
import { Button } from '@/components/ui/button';
import { useDialogSubject } from '@/hooks/use-dialog-subject';
import { useTableQuery } from '@/hooks/use-table-query';
import type { Page } from '@/lib/page';
import { AttributeForm } from '@admin/features/catalog/attributes/components/attribute-form';
import { attributesTour } from '@admin/features/catalog/attributes/tour';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import routes from '@/wayfinder/routes/admin/attributes';

type Row = Vevey.PanelAdmin.Features.Catalog.Attributes.Data.AttributeRowData;
type Props = { page: Page<Row>; can: { create: boolean; update: boolean; delete: boolean } };

const VALUES_SHOWN = 8;
const column = columnsFor<Row>();

export default function AttributesIndex({ page, can }: Props) {
    useTour(attributesTour);
    const table = useTableQuery('name');
    const form = useDialogSubject<Row | undefined>();
    const deletion = useDialogSubject<Row>();

    const columns = column.columns([
        column.accessor('name', { header: 'Nome', enableSorting: true, meta: { className: 'font-medium' } }),
        column.display({
            id: 'values',
            header: 'Valores',
            cell: ({ row: { original } }) => (
                <span className="flex flex-wrap gap-1">
                    {original.values.slice(0, VALUES_SHOWN).map((value) => (
                        <ToneBadge key={value.id} tone="neutral">
                            {value.value}
                        </ToneBadge>
                    ))}
                    {original.values.length > VALUES_SHOWN && (
                        <span className="text-sm text-muted-foreground">
                            e mais {original.values.length - VALUES_SHOWN}
                        </span>
                    )}
                </span>
            ),
            meta: { className: 'whitespace-normal' },
        }),
        column.display({
            id: 'actions',
            header: () => <span className="sr-only">Ações</span>,
            cell: ({ row: { original } }) => (
                <>
                    {can.update && (
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label={`Editar ${original.name}`}
                            onClick={() => form.open(original)}
                        >
                            <Pencil />
                        </Button>
                    )}
                    {can.delete && (
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label={`Excluir ${original.name}`}
                            onClick={() => deletion.open(original)}
                        >
                            <Trash2 />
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
                title="Atributos"
                description="Cor, tamanho, sabor: o que diferencia um produto do outro."
                actions={
                    can.create && (
                        <Button onClick={() => form.open(undefined)}>
                            <Plus />
                            Novo atributo
                        </Button>
                    )
                }
            />
            <DataTable
                columns={columns}
                page={page}
                table={table}
                getRowId={(row) => row.id}
                searchPlaceholder="Nome do atributo"
                emptyTitle="Nenhum atributo ainda"
            />
            <FormDialog
                open={form.isOpen}
                onOpenChange={form.setIsOpen}
                title={form.subject ? 'Editar atributo' : 'Novo atributo'}
            >
                <AttributeForm attribute={form.subject ?? undefined} onDone={form.close} />
            </FormDialog>
            <ConfirmDialog
                open={deletion.isOpen}
                onOpenChange={deletion.setIsOpen}
                title={`Excluir ${deletion.subject?.name}`}
                description="O atributo e os valores dele são apagados de vez. Se algum produto usar um valor, nada é excluído."
                confirmLabel="Excluir"
                destructive
                action={deletion.subject && routes.destroy(deletion.subject.id)}
            />
        </>
    );
}
