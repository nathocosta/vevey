import { DialogForm } from '@/components/form-dialog';
import { TextField } from '@/components/form-fields';
import type { Option } from '@/lib/page';
import { useForm } from '@inertiajs/react';
import orders from '@/wayfinder/routes/admin/orders';

type Order = Vevey.PanelAdmin.Features.Sales.Orders.Data.OrderDetailData;

/** The step is the one the person saw when the dialog opened, so a double click never skips one. */
export function AdvanceOrderForm({
    order,
    step,
    takesTrackingCode,
    onDone,
}: {
    order: Order;
    step: Option;
    takesTrackingCode: boolean;
    onDone: () => void;
}) {
    const form = useForm({ to: step.value, tracking_code: '' });

    return (
        <DialogForm
            submitLabel={step.label}
            processing={form.processing}
            onSubmit={() =>
                form.submit(orders.fulfillment.update(order.id), { preserveScroll: true, onSuccess: onDone })
            }
        >
            {takesTrackingCode ? (
                <TextField
                    label="Código de rastreio"
                    maxLength={255}
                    autoComplete="off"
                    value={form.data.tracking_code}
                    onValueChange={(code) => form.setData('tracking_code', code)}
                    error={form.errors.tracking_code}
                />
            ) : (
                <p className="text-sm text-muted-foreground">
                    O pedido {order.number} passa para a próxima etapa, e isso fica no histórico com o seu nome.
                </p>
            )}
        </DialogForm>
    );
}
