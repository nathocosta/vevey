import { MoneyField, MultiSelectField, SwitchField, TextField, TextareaField } from '@/components/form-fields';
import { SubmitButton } from '@/components/submit-button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { FieldGroup } from '@/components/ui/field';
import type { Option } from '@/lib/page';
import { SlugFields } from '@admin/features/catalog/components/slug-fields';
import { useForm } from '@inertiajs/react';

type Product = Vevey.PanelAdmin.Features.Catalog.Products.Data.ProductFormData;

type Props = {
    product?: Product;
    categories: Option[];
    attributeValues: Option[];
    route: { url: string; method: 'post' | 'put' };
};

export function ProductForm({ product, categories, attributeValues, route }: Props) {
    const form = useForm({
        name: product?.name ?? '',
        slug: product?.slug ?? '',
        sku: product?.sku ?? '',
        barcode: product?.barcode ?? '',
        description: product?.description ?? '',
        is_active: product?.isActive ?? true,
        price_cents: product?.priceCents ?? null,
        promo_price_cents: product?.promoPriceCents ?? null,
        category_ids: product?.categoryIds ?? [],
        attribute_value_ids: product?.attributeValueIds ?? [],
    });
    const { data, setData, errors } = form;

    return (
        <form
            noValidate
            className="flex flex-col gap-6"
            onSubmit={(event) => {
                event.preventDefault();
                form.submit(route, { preserveScroll: product ? true : 'errors', onSuccess: () => form.setDefaults() });
            }}
        >
            <Card data-tour="product-data">
                <CardHeader>
                    <CardTitle>Dados do produto</CardTitle>
                </CardHeader>
                <CardContent>
                    <FieldGroup className="grid gap-5 sm:grid-cols-2">
                        <SlugFields
                            name={data.name}
                            slug={data.slug}
                            follow={!product}
                            errors={errors}
                            onChange={(values) => setData((current) => ({ ...current, ...values }))}
                        />
                        <TextField
                            label="SKU"
                            required
                            maxLength={64}
                            autoComplete="off"
                            value={data.sku}
                            onValueChange={(sku) => setData('sku', sku)}
                            error={errors.sku}
                        />
                        <TextField
                            label="Código de barras"
                            maxLength={64}
                            autoComplete="off"
                            value={data.barcode}
                            onValueChange={(barcode) => setData('barcode', barcode)}
                            error={errors.barcode}
                        />
                        <TextareaField
                            label="Descrição"
                            className="sm:col-span-2"
                            value={data.description}
                            onValueChange={(description) => setData('description', description)}
                            error={errors.description}
                        />
                        <SwitchField
                            label="Ativo"
                            description="Só produtos ativos são vendidos."
                            checked={data.is_active}
                            onCheckedChange={(isActive) => setData('is_active', isActive)}
                        />
                    </FieldGroup>
                </CardContent>
            </Card>
            <Card data-tour="product-prices">
                <CardHeader>
                    <CardTitle>Preços</CardTitle>
                </CardHeader>
                <CardContent>
                    <FieldGroup className="grid gap-5 sm:grid-cols-2">
                        <MoneyField
                            label="Preço"
                            required
                            cents={data.price_cents}
                            onCentsChange={(cents) => setData('price_cents', cents)}
                            error={errors.price_cents}
                        />
                        <MoneyField
                            label="Preço promocional"
                            description="Enquanto estiver preenchido, é o preço cobrado."
                            cents={data.promo_price_cents}
                            onCentsChange={(cents) => setData('promo_price_cents', cents)}
                            error={errors.promo_price_cents}
                        />
                    </FieldGroup>
                </CardContent>
            </Card>
            <Card data-tour="product-groups">
                <CardHeader>
                    <CardTitle>Categorias e atributos</CardTitle>
                </CardHeader>
                <CardContent>
                    <FieldGroup className="grid gap-5 sm:grid-cols-2">
                        <MultiSelectField
                            label="Categorias"
                            placeholder="Escolha as categorias"
                            options={categories}
                            values={data.category_ids}
                            onValuesChange={(ids) => setData('category_ids', ids)}
                            error={errors.category_ids}
                        />
                        <MultiSelectField
                            label="Atributos"
                            placeholder="Cor, tamanho…"
                            options={attributeValues}
                            values={data.attribute_value_ids}
                            onValuesChange={(ids) => setData('attribute_value_ids', ids)}
                            error={errors.attribute_value_ids}
                        />
                    </FieldGroup>
                </CardContent>
            </Card>
            <div className="flex justify-end">
                <SubmitButton data-tour="save" size="lg" processing={form.processing}>
                    {product ? 'Salvar' : 'Criar produto'}
                </SubmitButton>
            </div>
        </form>
    );
}
