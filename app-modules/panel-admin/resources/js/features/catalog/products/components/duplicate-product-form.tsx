import { DialogForm } from '@/components/form-dialog';
import { TextField } from '@/components/form-fields';
import { slugify } from '@/lib/slug';
import { SlugFields } from '@admin/features/catalog/components/slug-fields';
import { useForm } from '@inertiajs/react';
import products from '@/wayfinder/routes/admin/products';

type Props = { product: { id: string; name: string; slug: string; sku: string }; onDone: () => void };

export function DuplicateProductForm({ product, onDone }: Props) {
    const form = useForm({
        name: `${product.name} (cópia)`,
        slug: `${product.slug}-copia`,
        sku: `${product.sku}-COPIA`,
    });

    return (
        <DialogForm
            submitLabel="Duplicar"
            processing={form.processing}
            onSubmit={() => form.submit(products.copies.store(product.id), { onSuccess: onDone })}
        >
            <SlugFields
                name={form.data.name}
                slug={form.data.slug}
                follow
                errors={form.errors}
                onChange={(values) =>
                    form.setData((current) => ({
                        ...current,
                        ...values,
                        slug: values.name === current.name ? values.slug : slugify(values.name),
                    }))
                }
            />
            <TextField
                label="SKU"
                required
                maxLength={64}
                autoComplete="off"
                value={form.data.sku}
                onValueChange={(sku) => form.setData('sku', sku)}
                error={form.errors.sku}
            />
        </DialogForm>
    );
}
