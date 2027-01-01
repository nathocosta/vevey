import { ConfirmDialog } from '@/components/confirm-dialog';
import { FormDialog } from '@/components/form-dialog';
import { PageHeader } from '@/components/page-header';
import { useTour } from '@/components/tour';
import { Button } from '@/components/ui/button';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useDialogSubject } from '@/hooks/use-dialog-subject';
import { formatNumber } from '@/lib/format';
import { ActiveBadge } from '@admin/components/active-badge';
import { CategoryForm } from '@admin/features/catalog/categories/components/category-form';
import { categoriesTour } from '@admin/features/catalog/categories/tour';
import { router } from '@inertiajs/react';
import { cn } from 'cn';
import { ArrowDown, ArrowUp, CornerDownRight, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import routes from '@/wayfinder/routes/admin/categories';

type Category = Vevey.PanelAdmin.Features.Catalog.Categories.Data.CategoryRowData;
type Props = { categories: Category[]; can: { create: boolean; update: boolean; reorder: boolean; delete: boolean } };

/** The order with the category one place up or down among the ones of its level; its subcategories go along. */
function moved(categories: Category[], category: Category, step: -1 | 1): string[] | null {
    const siblings = categories.filter((other) => other.parentId === category.parentId);
    const index = siblings.indexOf(category);
    const neighbour = siblings[index + step];

    if (!neighbour) {
        return null;
    }

    siblings[index + step] = category;
    siblings[index] = neighbour;

    const top = category.parentId === null ? siblings : categories.filter((other) => other.parentId === null);

    return top.flatMap((parent) => [
        parent.id,
        ...(parent.id === category.parentId
            ? siblings
            : categories.filter((other) => other.parentId === parent.id)
        ).map((child) => child.id),
    ]);
}

export default function CategoriesIndex({ categories, can }: Props) {
    useTour(categoriesTour);
    const form = useDialogSubject<Category | undefined>();
    const deletion = useDialogSubject<Category>();
    const [isMoving, setIsMoving] = useState(false);

    const move = (ids: string[]) =>
        router.patch(
            routes.order.update.url(),
            { ids },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setIsMoving(true),
                onFinish: () => setIsMoving(false),
            },
        );

    return (
        <>
            <PageHeader
                title="Categorias"
                description="Nesta ordem elas aparecem na loja."
                actions={
                    can.create && (
                        <Button onClick={() => form.open(undefined)}>
                            <Plus />
                            Nova categoria
                        </Button>
                    )
                }
            />
            <div data-tour="table" className="overflow-hidden rounded-xl border bg-card">
                <Table>
                    <TableHeader>
                        <TableRow className="hover:bg-transparent">
                            {can.reorder && (
                                <TableHead data-tour="category-order" className="w-20 pl-3">
                                    Ordem
                                </TableHead>
                            )}
                            <TableHead>Nome</TableHead>
                            <TableHead className="text-right">Produtos</TableHead>
                            <TableHead>Situação</TableHead>
                            <TableHead>
                                <span className="sr-only">Ações</span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {categories.map((category) => {
                            const up = moved(categories, category, -1);
                            const down = moved(categories, category, 1);

                            return (
                                <TableRow key={category.id}>
                                    {can.reorder && (
                                        <TableCell className="pl-3">
                                            <Button
                                                variant="ghost"
                                                size="icon-sm"
                                                aria-label={`Subir ${category.name}`}
                                                disabled={!up || isMoving}
                                                onClick={() => up && move(up)}
                                            >
                                                <ArrowUp />
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon-sm"
                                                aria-label={`Descer ${category.name}`}
                                                disabled={!down || isMoving}
                                                onClick={() => down && move(down)}
                                            >
                                                <ArrowDown />
                                            </Button>
                                        </TableCell>
                                    )}
                                    <TableCell className="font-medium">
                                        <span
                                            className={cn(
                                                'flex items-center gap-2',
                                                category.parentId && 'pl-6 font-normal',
                                            )}
                                        >
                                            {category.parentId && (
                                                <CornerDownRight
                                                    className="size-4 text-muted-foreground"
                                                    aria-label="Subcategoria"
                                                />
                                            )}
                                            {category.name}
                                        </span>
                                    </TableCell>
                                    <TableCell className="text-right tabular-nums">
                                        {formatNumber(category.productsCount)}
                                    </TableCell>
                                    <TableCell>
                                        <ActiveBadge isActive={category.isActive} />
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {can.update && (
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Editar ${category.name}`}
                                                onClick={() => form.open(category)}
                                            >
                                                <Pencil />
                                            </Button>
                                        )}
                                        {can.delete && (
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Excluir ${category.name}`}
                                                onClick={() => deletion.open(category)}
                                            >
                                                <Trash2 />
                                            </Button>
                                        )}
                                    </TableCell>
                                </TableRow>
                            );
                        })}
                        {categories.length === 0 && (
                            <TableRow className="hover:bg-transparent">
                                <TableCell colSpan={5} className="py-10 text-center text-muted-foreground">
                                    Nenhuma categoria ainda
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
            </div>
            <FormDialog
                open={form.isOpen}
                onOpenChange={form.setIsOpen}
                title={form.subject ? 'Editar categoria' : 'Nova categoria'}
            >
                <CategoryForm category={form.subject ?? undefined} categories={categories} onDone={form.close} />
            </FormDialog>
            <ConfirmDialog
                open={deletion.isOpen}
                onOpenChange={deletion.setIsOpen}
                title={`Excluir ${deletion.subject?.name}`}
                description="A categoria é apagada de vez. Se ainda tiver produtos ou subcategorias, ela não é excluída."
                confirmLabel="Excluir"
                destructive
                action={deletion.subject && routes.destroy(deletion.subject.id)}
            />
        </>
    );
}
