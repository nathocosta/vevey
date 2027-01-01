import { DialogForm } from '@/components/form-dialog';
import { TextField } from '@/components/form-fields';
import { SearchPicker } from '@/components/search-picker';
import { Button } from '@/components/ui/button';
import { FieldError, FieldLegend, FieldSet } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import type { Option } from '@/lib/page';
import { uuid7 } from '@/lib/uuid';
import { QuantityInput } from '@admin/components/quantity-input';
import { useForm } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { useState } from 'react';
import stockLevels from '@/wayfinder/routes/admin/stock-levels';

type Line = { product: Option; quantity: string; note: string };

/**
 * Receives goods or counts the shelf. The id of the operation is made when the form opens, so the same one sent twice is
 * recorded once.
 */
export function StockOperationForm({ kind, onDone }: { kind: 'receipt' | 'count'; onDone: () => void }) {
    const isCount = kind === 'count';
    const quantityField = isCount ? 'counted_quantity' : 'quantity';
    const [lines, setLines] = useState<Line[]>([]);
    const form = useForm(() => ({ operation_id: uuid7(), document: '', note: '' }));
    const errors = form.errors as Record<string, string | undefined>;

    const change = (id: string, changes: Partial<Line>) =>
        setLines((current) => current.map((line) => (line.product.value === id ? { ...line, ...changes } : line)));

    const save = () => {
        form.transform(
            ({ operation_id, document, note }) =>
                ({
                    operation_id,
                    note,
                    ...(isCount ? {} : { document }),
                    items: lines.map((line) => ({
                        product_id: line.product.value,
                        [quantityField]: line.quantity,
                        ...(isCount ? { note: line.note } : {}),
                    })),
                }) as never,
        );
        form.submit(isCount ? stockLevels.counts.store() : stockLevels.receipts.store(), {
            preserveScroll: true,
            onSuccess: onDone,
        });
    };

    return (
        <DialogForm
            submitLabel={isCount ? 'Registrar contagem' : 'Registrar entrada'}
            processing={form.processing}
            onSubmit={save}
        >
            {!isCount && (
                <TextField
                    label="Documento"
                    description="Número da nota ou do pedido ao fornecedor."
                    maxLength={255}
                    autoComplete="off"
                    value={form.data.document}
                    onValueChange={(document) => form.setData('document', document)}
                    error={errors.document}
                />
            )}
            <TextField
                label="Observação"
                maxLength={255}
                autoComplete="off"
                value={form.data.note}
                onValueChange={(note) => form.setData('note', note)}
                error={errors.note}
            />
            <FieldSet>
                <FieldLegend>Produtos</FieldLegend>
                <SearchPicker<Option>
                    url={stockLevels.products.url()}
                    placeholder="Nome, SKU ou código de barras"
                    getKey={(product) => product.value}
                    getLabel={(product) => product.label}
                    invalid={Boolean(errors.items)}
                    onPick={(product) =>
                        setLines((current) =>
                            current.some((line) => line.product.value === product.value)
                                ? current
                                : [...current, { product, quantity: '', note: '' }],
                        )
                    }
                />
                {errors.items && <FieldError>{errors.items}</FieldError>}
                <ul className="divide-y">
                    {lines.map(({ product, quantity, note }, index) => {
                        const error =
                            errors[`items.${index}.${quantityField}`] ??
                            errors[`items.${index}.product_id`] ??
                            errors[`items.${index}.note`];

                        return (
                            <li key={product.value} className="flex flex-wrap items-center gap-2 py-3">
                                <span className="min-w-0 flex-1 basis-48 truncate text-sm font-medium">
                                    {product.label}
                                </span>
                                {isCount && (
                                    <Input
                                        className="min-w-0 flex-1 basis-32"
                                        aria-label={`Observação de ${product.label}`}
                                        placeholder="Observação"
                                        maxLength={255}
                                        value={note}
                                        onChange={(event) => change(product.value, { note: event.target.value })}
                                    />
                                )}
                                <QuantityInput
                                    label={`${isCount ? 'Quantidade contada' : 'Quantidade'} de ${product.label}`}
                                    min={isCount ? 0 : 1}
                                    max={1_000_000}
                                    autoFocus
                                    value={quantity}
                                    onValueChange={(value) => change(product.value, { quantity: value })}
                                    invalid={Boolean(error)}
                                />
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label={`Tirar ${product.label}`}
                                    onClick={() =>
                                        setLines((current) =>
                                            current.filter((line) => line.product.value !== product.value),
                                        )
                                    }
                                >
                                    <Trash2 />
                                </Button>
                                {error && <FieldError className="basis-full">{error}</FieldError>}
                            </li>
                        );
                    })}
                </ul>
            </FieldSet>
        </DialogForm>
    );
}
