import { DialogForm } from '@/components/form-dialog';
import { SelectField, SwitchField, TextareaField } from '@/components/form-fields';
import { SlugFields } from '@admin/features/catalog/components/slug-fields';
import { useForm } from '@inertiajs/react';
import routes from '@/wayfinder/routes/admin/categories';

type Category = Vevey.PanelAdmin.Features.Catalog.Categories.Data.CategoryRowData;

/** Categories have one level: a parent is always one of the top. */
export function CategoryForm({
    category,
    categories,
    onDone,
}: {
    category?: Category;
    categories: Category[];
    onDone: () => void;
}) {
    const form = useForm({
        name: category?.name ?? '',
        slug: category?.slug ?? '',
        parent_id: category?.parentId ?? '',
        description: category?.description ?? '',
        is_active: category?.isActive ?? true,
    });
    const parents = categories.filter((other) => other.parentId === null && other.id !== category?.id);

    return (
        <DialogForm
            submitLabel={category ? 'Salvar' : 'Criar categoria'}
            processing={form.processing}
            onSubmit={() =>
                form.submit(category ? routes.update(category.id) : routes.store(), {
                    preserveScroll: true,
                    onSuccess: onDone,
                })
            }
        >
            <SlugFields
                name={form.data.name}
                slug={form.data.slug}
                follow={!category}
                errors={form.errors}
                onChange={(values) => form.setData((current) => ({ ...current, ...values }))}
            />
            <SelectField
                label="Categoria pai"
                placeholder="Nenhuma (primeiro nível)"
                value={form.data.parent_id}
                onValueChange={(parent) => form.setData('parent_id', parent)}
                options={parents.map((parent) => ({ value: parent.id, label: parent.name }))}
                disabled={category?.hasSubcategories}
                description={
                    category?.hasSubcategories
                        ? 'Esta categoria tem subcategorias, então fica no primeiro nível.'
                        : 'Só categorias de primeiro nível podem ser pai.'
                }
                error={form.errors.parent_id}
            />
            <TextareaField
                label="Descrição"
                rows={3}
                value={form.data.description}
                onValueChange={(description) => form.setData('description', description)}
                error={form.errors.description}
            />
            <SwitchField
                label="Ativa"
                checked={form.data.is_active}
                onCheckedChange={(isActive) => form.setData('is_active', isActive)}
            />
        </DialogForm>
    );
}
