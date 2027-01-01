import { ConfirmDialog } from '@/components/confirm-dialog';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { FieldError } from '@/components/ui/field';
import { Spinner } from '@/components/ui/spinner';
import { useDialogSubject } from '@/hooks/use-dialog-subject';
import { router, useForm } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, ImagePlus, Trash2 } from 'lucide-react';
import { useRef, useState } from 'react';
import products from '@/wayfinder/routes/admin/products';

type Image = Vevey.PanelAdmin.Features.Catalog.Products.Data.ProductImageData;

/** Each change is saved at once. The first image is the one the store shows in lists. */
export function ProductImages({ productId, images, max }: { productId: string; images: Image[]; max: number }) {
    const input = useRef<HTMLInputElement>(null);
    const form = useForm<{ images: File[] }>({ images: [] });
    const deletion = useDialogSubject<Image>();
    const [isMoving, setIsMoving] = useState(false);
    const error = Object.values(form.errors)[0];

    const upload = (files: FileList | null) => {
        if (!files || files.length === 0) {
            return;
        }

        form.transform(() => ({ images: Array.from(files) }));
        form.submit(products.images.store(productId), {
            preserveScroll: true,
            onFinish: () => {
                if (input.current) {
                    input.current.value = '';
                }
            },
        });
    };

    const move = (index: number, to: number) => {
        const ids = images.map((image) => image.id);
        const [moved] = ids.splice(index, 1);
        ids.splice(to, 0, moved!);
        router.patch(
            products.images.update.url(productId),
            { ids },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setIsMoving(true),
                onFinish: () => setIsMoving(false),
            },
        );
    };

    return (
        <Card data-tour="product-images">
            <CardHeader>
                <CardTitle>Imagens</CardTitle>
                <CardDescription>
                    JPG, PNG ou WebP de até 5 MB. No máximo {max}. A primeira é a que aparece nas listas.
                </CardDescription>
                <CardAction>
                    <Button
                        variant="outline"
                        disabled={form.processing || images.length >= max}
                        onClick={() => input.current?.click()}
                    >
                        {form.processing ? <Spinner /> : <ImagePlus />}
                        Enviar
                    </Button>
                </CardAction>
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                <input
                    ref={input}
                    type="file"
                    multiple
                    accept="image/jpeg,image/png,image/webp"
                    className="hidden"
                    aria-label="Enviar imagens"
                    onChange={(event) => upload(event.target.files)}
                />
                {error && <FieldError>{error}</FieldError>}
                {images.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">
                        Nenhuma imagem ainda.
                    </p>
                ) : (
                    <ul className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                        {images.map((image, index) => (
                            <li key={image.id} className="flex flex-col gap-2">
                                <img
                                    src={image.url}
                                    alt={`Imagem ${index + 1}`}
                                    loading="lazy"
                                    className="aspect-square w-full rounded-lg border bg-muted object-cover"
                                />
                                <div className="flex items-center justify-between">
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        aria-label={`Mover a imagem ${index + 1} para antes`}
                                        disabled={index === 0 || isMoving}
                                        onClick={() => move(index, index - 1)}
                                    >
                                        <ArrowLeft />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        aria-label={`Excluir a imagem ${index + 1}`}
                                        onClick={() => deletion.open(image)}
                                    >
                                        <Trash2 />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        aria-label={`Mover a imagem ${index + 1} para depois`}
                                        disabled={index === images.length - 1 || isMoving}
                                        onClick={() => move(index, index + 1)}
                                    >
                                        <ArrowRight />
                                    </Button>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
            <ConfirmDialog
                open={deletion.isOpen}
                onOpenChange={deletion.setIsOpen}
                title="Excluir imagem"
                description="A imagem é apagada de vez."
                confirmLabel="Excluir"
                destructive
                action={deletion.subject && products.images.destroy({ product: productId, image: deletion.subject.id })}
            />
        </Card>
    );
}
