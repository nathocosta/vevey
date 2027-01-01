import { ConfirmDialog } from '@/components/confirm-dialog';
import { FormDialog } from '@/components/form-dialog';
import { PageHeader } from '@/components/page-header';
import { useTour } from '@/components/tour';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import type { Option } from '@/lib/page';
import { DuplicateProductForm } from '@admin/features/catalog/products/components/duplicate-product-form';
import { ProductForm } from '@admin/features/catalog/products/components/product-form';
import { ProductImages } from '@admin/features/catalog/products/components/product-images';
import { editProductTour } from '@admin/features/catalog/products/tour';
import { Archive, ArchiveRestore, CopyPlus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import products from '@/wayfinder/routes/admin/products';

type Props = {
    product: Vevey.PanelAdmin.Features.Catalog.Products.Data.ProductFormData;
    images: Vevey.PanelAdmin.Features.Catalog.Products.Data.ProductImageData[];
    maxImages: number;
    can: { duplicate: boolean; delete: boolean; restore: boolean };
    categories: Option[];
    attributeValues: Option[];
};

export default function ProductEdit({ product, images, maxImages, can, categories, attributeValues }: Props) {
    useTour(editProductTour);
    const [isDuplicating, setIsDuplicating] = useState(false);
    const [isConfirming, setIsConfirming] = useState(false);

    return (
        <>
            <PageHeader
                title={product.name}
                back={{ href: products.index.url(), label: 'Produtos' }}
                actions={
                    <>
                        {can.duplicate && !product.isDeleted && (
                            <Button data-tour="duplicate" variant="outline" onClick={() => setIsDuplicating(true)}>
                                <CopyPlus />
                                Duplicar
                            </Button>
                        )}
                        {product.isDeleted
                            ? can.restore && (
                                  <Button data-tour="restore" variant="outline" onClick={() => setIsConfirming(true)}>
                                      <ArchiveRestore />
                                      Restaurar
                                  </Button>
                              )
                            : can.delete && (
                                  <Button
                                      data-tour="delete"
                                      variant="destructive"
                                      onClick={() => setIsConfirming(true)}
                                  >
                                      <Trash2 />
                                      Excluir
                                  </Button>
                              )}
                    </>
                }
            />
            {product.isDeleted && (
                <Alert>
                    <Archive />
                    <AlertDescription>
                        Este produto está na lixeira e não é vendido. O que você mudar aqui vale quando ele for
                        restaurado.
                    </AlertDescription>
                </Alert>
            )}
            <ProductForm
                key={product.id}
                product={product}
                categories={categories}
                attributeValues={attributeValues}
                route={products.update(product.id)}
            />
            <ProductImages productId={product.id} images={images} max={maxImages} />

            <FormDialog
                open={isDuplicating}
                onOpenChange={setIsDuplicating}
                title="Duplicar produto"
                description="A cópia leva preços, categorias e atributos. Código de barras e imagens ficam."
            >
                <DuplicateProductForm product={product} onDone={() => setIsDuplicating(false)} />
            </FormDialog>
            <ConfirmDialog
                open={isConfirming}
                onOpenChange={setIsConfirming}
                title={product.isDeleted ? 'Restaurar produto' : 'Excluir produto'}
                description={
                    product.isDeleted
                        ? 'O produto volta para o catálogo.'
                        : 'O produto vai para a lixeira e sai da venda. Os pedidos antigos continuam iguais.'
                }
                confirmLabel={product.isDeleted ? 'Restaurar' : 'Excluir'}
                destructive={!product.isDeleted}
                action={product.isDeleted ? products.trash.destroy() : products.trash.store()}
                data={{ ids: [product.id] }}
            />
        </>
    );
}
