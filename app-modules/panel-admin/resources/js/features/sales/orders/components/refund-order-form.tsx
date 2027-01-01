import { DialogForm } from '@/components/form-dialog';
import { MoneyField, SelectField, TextField } from '@/components/form-fields';
import { formatMoney } from '@/lib/format';
import { useForm } from '@inertiajs/react';
import orders from '@/wayfinder/routes/admin/orders';

type Order = Vevey.PanelAdmin.Features.Sales.Orders.Data.OrderDetailData;

export function RefundOrderForm({ order, onDone }: { order: Order; onDone: () => void }) {
    const payments = order.payments.filter((payment) => payment.refundableCents > 0);
    const form = useForm<{ payment_id: string; amount_cents: number | null; reason: string }>({
        payment_id: payments[0]?.id ?? '',
        amount_cents: payments[0]?.refundableCents ?? null,
        reason: '',
    });

    const choose = (id: string) =>
        form.setData((data) => ({
            ...data,
            payment_id: id,
            amount_cents: payments.find((payment) => payment.id === id)?.refundableCents ?? null,
        }));

    return (
        <DialogForm
            submitLabel="Estornar"
            destructive
            processing={form.processing}
            onSubmit={() => form.submit(orders.refunds.store(order.id), { preserveScroll: true, onSuccess: onDone })}
        >
            <SelectField
                label="Pagamento"
                required
                value={form.data.payment_id}
                onValueChange={choose}
                options={payments.map((payment) => ({
                    value: payment.id,
                    label: `${payment.method.label} — ${formatMoney(payment.refundableCents)}`,
                }))}
                error={form.errors.payment_id}
            />
            <MoneyField
                label="Valor"
                required
                cents={form.data.amount_cents}
                onCentsChange={(cents) => form.setData('amount_cents', cents)}
                error={form.errors.amount_cents}
            />
            <TextField
                label="Motivo"
                required
                maxLength={255}
                value={form.data.reason}
                onValueChange={(reason) => form.setData('reason', reason)}
                error={form.errors.reason}
            />
        </DialogForm>
    );
}
