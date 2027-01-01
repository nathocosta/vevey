import { TextField } from '@/components/form-fields';
import { PageHeader } from '@/components/page-header';
import { SearchPicker } from '@/components/search-picker';
import { SubmitButton } from '@/components/submit-button';
import { useTour } from '@/components/tour';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Field, FieldError, FieldGroup, FieldLabel, FieldLegend, FieldSet, FieldTitle } from '@/components/ui/field';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { formatMoney } from '@/lib/format';
import type { Option } from '@/lib/page';
import { uuid7 } from '@/lib/uuid';
import { QuantityInput } from '@admin/components/quantity-input';
import { pointOfSaleTour } from '@admin/features/sales/point-of-sale/tour';
import { useForm } from '@inertiajs/react';
import { Trash2, TriangleAlert } from 'lucide-react';
import { useState } from 'react';
import pointOfSale from '@/wayfinder/routes/admin/point-of-sale';

type Product = Vevey.PanelAdmin.Features.Sales.PointOfSale.Data.ProductForSaleData;
type Line = { product: Product; quantity: string };
type Props = { walkInCustomer: string; paymentMethods: Option[]; maxQuantity: number };

/** The id of the sale is made here and changes only after it is recorded, so a sale sent twice is recorded once. */
export default function PointOfSale({ walkInCustomer, paymentMethods, maxQuantity }: Props) {
    const newSale = () => ({
        order_id: uuid7(),
        payment_method: '',
        customer_name: walkInCustomer,
        customer_phone: '',
    });
    useTour(pointOfSaleTour);
    const [lines, setLines] = useState<Line[]>([]);
    const form = useForm(newSale);
    const errors = form.errors as Record<string, string | undefined>;
    const total = lines.reduce((sum, line) => sum + line.product.priceCents * Number(line.quantity), 0);

    const add = (product: Product) =>
        setLines((current) =>
            current.some((line) => line.product.id === product.id)
                ? current.map((line) =>
                      line.product.id === product.id ? { ...line, quantity: String(Number(line.quantity) + 1) } : line,
                  )
                : [...current, { product, quantity: '1' }],
        );

    const setQuantity = (id: string, quantity: string) =>
        setLines((current) => current.map((line) => (line.product.id === id ? { ...line, quantity } : line)));

    const sell = () => {
        form.transform((data) => ({
            ...data,
            items: lines.map((line) => ({ product_id: line.product.id, quantity: line.quantity })),
        }));
        form.submit(pointOfSale.store(), {
            preserveScroll: true,
            onSuccess: () => {
                setLines([]);
                form.setData(newSale());
                form.clearErrors();
            },
        });
    };

    return (
        <>
            <PageHeader title="Venda no balcão" description="O cliente paga e leva agora." />
            <form
                noValidate
                className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]"
                onSubmit={(event) => {
                    event.preventDefault();
                    sell();
                }}
            >
                <Card>
                    <CardHeader>
                        <CardTitle>Itens</CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-4">
                        <div data-tour="product-search">
                            <SearchPicker<Product>
                                url={pointOfSale.products.url()}
                                placeholder="Nome, SKU ou código de barras"
                                autoFocus
                                getKey={(product) => product.id}
                                getLabel={(product) => product.name}
                                getCode={(product) => product.barcode}
                                renderItem={(product) => (
                                    <span className="flex min-w-0 flex-1 items-baseline gap-2">
                                        <span className="min-w-0 truncate">{product.name}</span>
                                        <span className="text-xs text-muted-foreground">{product.sku}</span>
                                        <span className="ml-auto pl-2 tabular-nums">
                                            {formatMoney(product.priceCents)}
                                        </span>
                                    </span>
                                )}
                                onPick={add}
                                invalid={Boolean(errors.items)}
                            />
                        </div>
                        {errors.items && <FieldError>{errors.items}</FieldError>}
                        <div data-tour="sale-items">
                            {lines.length === 0 ? (
                                <p className="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">
                                    Busque um produto ou passe o leitor de código de barras.
                                </p>
                            ) : (
                                <ul className="divide-y">
                                    {lines.map(({ product, quantity }, index) => {
                                        const error =
                                            errors[`items.${index}.quantity`] ?? errors[`items.${index}.product_id`];

                                        return (
                                            <li
                                                key={product.id}
                                                className="flex flex-wrap items-center gap-x-3 gap-y-2 py-3"
                                            >
                                                <div className="min-w-0 flex-1 basis-48">
                                                    <p className="truncate text-sm font-medium">{product.name}</p>
                                                    <p className="text-xs text-muted-foreground tabular-nums">
                                                        {product.sku} · {formatMoney(product.priceCents)}
                                                    </p>
                                                </div>
                                                <QuantityInput
                                                    label={`Quantidade de ${product.name}`}
                                                    value={quantity}
                                                    max={maxQuantity}
                                                    onValueChange={(value) => setQuantity(product.id, value)}
                                                    invalid={Boolean(error)}
                                                />
                                                <span className="w-28 text-right text-sm font-medium tabular-nums">
                                                    {formatMoney(product.priceCents * Number(quantity))}
                                                </span>
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label={`Tirar ${product.name}`}
                                                    onClick={() =>
                                                        setLines((current) =>
                                                            current.filter((line) => line.product.id !== product.id),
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
                            )}
                        </div>
                    </CardContent>
                </Card>

                <Card className="lg:sticky lg:top-20">
                    <CardHeader>
                        <CardTitle>Pagamento</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <FieldGroup>
                            <FieldSet data-tour="payment-method">
                                <FieldLegend variant="label">Forma de pagamento</FieldLegend>
                                <RadioGroup
                                    value={form.data.payment_method}
                                    onValueChange={(method) => form.setData('payment_method', String(method))}
                                    className="grid grid-cols-2 gap-2"
                                >
                                    {paymentMethods.map((method) => (
                                        <FieldLabel key={method.value} htmlFor={`payment-${method.value}`}>
                                            <Field orientation="horizontal">
                                                <RadioGroupItem id={`payment-${method.value}`} value={method.value} />
                                                <FieldTitle>{method.label}</FieldTitle>
                                            </Field>
                                        </FieldLabel>
                                    ))}
                                </RadioGroup>
                                {form.errors.payment_method && <FieldError>{form.errors.payment_method}</FieldError>}
                            </FieldSet>
                            <div data-tour="customer" className="flex flex-col gap-5">
                                <TextField
                                    label="Cliente"
                                    required
                                    maxLength={255}
                                    autoComplete="off"
                                    value={form.data.customer_name}
                                    onValueChange={(name) => form.setData('customer_name', name)}
                                    error={form.errors.customer_name}
                                />
                                <TextField
                                    label="Telefone"
                                    type="tel"
                                    maxLength={30}
                                    autoComplete="off"
                                    value={form.data.customer_phone}
                                    onValueChange={(phone) => form.setData('customer_phone', phone)}
                                    error={form.errors.customer_phone}
                                />
                            </div>
                            <div data-tour="finish-sale" className="flex flex-col gap-5">
                                <div className="flex items-baseline justify-between border-t pt-4">
                                    <span className="text-sm text-muted-foreground">Total</span>
                                    <output className="text-2xl font-semibold tabular-nums">
                                        {formatMoney(total)}
                                    </output>
                                </div>
                                {errors.sale && (
                                    <Alert variant="destructive">
                                        <TriangleAlert />
                                        <AlertTitle>Venda não registrada</AlertTitle>
                                        <AlertDescription>{errors.sale}</AlertDescription>
                                    </Alert>
                                )}
                                <SubmitButton
                                    size="lg"
                                    className="w-full"
                                    processing={form.processing}
                                    disabled={lines.length === 0}
                                >
                                    Concluir venda
                                </SubmitButton>
                            </div>
                        </FieldGroup>
                    </CardContent>
                </Card>
            </form>
        </>
    );
}
