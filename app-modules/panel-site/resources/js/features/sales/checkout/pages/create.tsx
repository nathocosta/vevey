import { TextField } from '@/components/form-fields';
import { FieldGroup } from '@/components/ui/field';
import { Spinner } from '@/components/ui/spinner';
import { formatContact, formatMoney, formatNumber } from '@/lib/format';
import { uuid7 } from '@/lib/uuid';
import { StoreButton } from '@site/components/store-button';
import { PageTitle, SectionTitle, StoreShell } from '@site/layouts/store-shell';
import { SHOP_ADDRESS } from '@site/lib/shop';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import cartRoutes from '@/wayfinder/routes/site/cart';
import checkout from '@/wayfinder/routes/site/checkout';

type Cart = Vevey.PanelSite.Features.Sales.Cart.Data.CartData;
type Buyer = Vevey.PanelSite.Features.Sales.Checkout.Data.BuyerFormData;

export default function Checkout({ cart, buyer }: { cart: Cart; buyer: Buyer }) {
    const { store } = usePage().props;
    // One id for this checkout, so a double click or a retry is the same order.
    const [orderId] = useState(uuid7);
    const form = useForm({ name: buyer.name, phone: formatContact('phone', buyer.phone), email: buyer.email });
    // `total` is refused by the server about the cart, not about a field of the form.
    const errors: Partial<Record<string, string>> = form.errors;

    return (
        <StoreShell
            color={cart.lines.find((line) => line.color)?.color}
            opening={
                <div className="pt-6 pb-10">
                    <Head title="Pagamento" />
                    <PageTitle>Quem vai retirar?</PageTitle>
                </div>
            }
        >
            <form
                noValidate
                className="flex flex-wrap items-start gap-x-14 gap-y-12"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.transform((data) => ({
                        ...data,
                        order_id: orderId,
                        expected_total_cents: cart.totalCents,
                    }));
                    form.submit(checkout.store(), { preserveScroll: 'errors' });
                }}
            >
                <div className="min-w-0 flex-[2_1_420px]">
                    <FieldGroup className="max-w-[520px]">
                        <TextField
                            label="Nome"
                            required
                            autoComplete="name"
                            maxLength={255}
                            value={form.data.name}
                            onValueChange={(name) => form.setData('name', name)}
                            error={errors.name}
                        />
                        <TextField
                            label="Celular com DDD"
                            required
                            type="tel"
                            autoComplete="tel-national"
                            placeholder="(11) 91234-5678"
                            maxLength={30}
                            description="A loja usa só se precisar falar deste pedido."
                            value={form.data.phone}
                            onValueChange={(phone) => form.setData('phone', phone)}
                            error={errors.phone}
                        />
                        <TextField
                            label="E-mail"
                            type="email"
                            autoComplete="email"
                            maxLength={255}
                            value={form.data.email}
                            onValueChange={(email) => form.setData('email', email)}
                            error={errors.email}
                        />
                    </FieldGroup>
                </div>

                <section aria-label="Resumo do pedido" className="min-w-0 flex-[1_1_320px]">
                    <SectionTitle>Seu pedido</SectionTitle>
                    <ul className="mt-4">
                        {cart.lines.map((line) => (
                            <li key={line.productId} className="flex justify-between gap-4 border-t py-3">
                                <span className="min-w-0">
                                    {formatNumber(line.quantity)} × {line.name}
                                </span>
                                <span className="whitespace-nowrap tabular-nums">{formatMoney(line.totalCents)}</span>
                            </li>
                        ))}
                    </ul>
                    <p className="flex items-baseline justify-between gap-4 border-t-2 border-foreground pt-4 font-heading font-extrabold">
                        <span className="text-xl">Total</span>
                        <span className="text-[40px] leading-none tracking-[-0.04em] tabular-nums">
                            {formatMoney(cart.totalCents)}
                        </span>
                    </p>
                    {errors.total && (
                        <p role="alert" className="mt-4 font-semibold text-destructive">
                            {errors.total}
                        </p>
                    )}
                    <StoreButton type="submit" disabled={form.processing} className="mt-5 h-[52px] w-full text-[17px]">
                        {form.processing && <Spinner />}
                        Gerar o Pix
                    </StoreButton>
                    <p className="mt-4">
                        Você tem {store.minutesToPay} minutos para pagar. Depois retire em {SHOP_ADDRESS}.
                    </p>
                    <Link href={cartRoutes.show()} className="mt-2 inline-block py-2.5 underline underline-offset-4">
                        Voltar para a sacola
                    </Link>
                </section>
            </form>
        </StoreShell>
    );
}
