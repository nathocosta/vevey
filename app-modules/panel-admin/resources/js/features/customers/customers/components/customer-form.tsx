import { DialogForm } from '@/components/form-dialog';
import { TextField } from '@/components/form-fields';
import { formatCpf } from '@/lib/format';
import { useForm } from '@inertiajs/react';
import customers from '@/wayfinder/routes/admin/customers';

type Customer = Vevey.PanelAdmin.Features.Customers.Customers.Data.CustomerDetailData;

export function CustomerForm({ customer, onDone }: { customer: Customer; onDone: () => void }) {
    const form = useForm({ name: customer.name, cpf: customer.cpf ? formatCpf(customer.cpf) : '' });

    return (
        <DialogForm
            submitLabel="Salvar"
            processing={form.processing}
            onSubmit={() => form.submit(customers.update(customer.id), { preserveScroll: true, onSuccess: onDone })}
        >
            <TextField
                label="Nome"
                required
                maxLength={255}
                autoComplete="off"
                value={form.data.name}
                onValueChange={(name) => form.setData('name', name)}
                error={form.errors.name}
            />
            <TextField
                label="CPF"
                inputMode="numeric"
                maxLength={20}
                autoComplete="off"
                value={form.data.cpf}
                onValueChange={(cpf) => form.setData('cpf', cpf)}
                error={form.errors.cpf}
            />
        </DialogForm>
    );
}
