import { PageHeader } from '@/components/page-header';
import type { Option } from '@/lib/page';
import { ProductForm } from '@admin/features/catalog/products/components/product-form';
import products from '@/wayfinder/routes/admin/products';

export default function ProductCreate({
    categories,
    attributeValues,
}: {
    categories: Option[];
    attributeValues: Option[];
}) {
    return (
        <>
            <PageHeader
                title="Novo produto"
                back={{ href: products.index.url(), label: 'Produtos' }}
                description="As imagens são enviadas depois de criar."
            />
            <ProductForm categories={categories} attributeValues={attributeValues} route={products.store()} />
        </>
    );
}
