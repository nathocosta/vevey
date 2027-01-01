import { DialogForm } from '@/components/form-dialog';
import { SelectField, SwitchField, TextField } from '@/components/form-fields';
import { formatZipCode } from '@/lib/format';
import type { Option } from '@/lib/page';
import { useForm } from '@inertiajs/react';
import addresses from '@/wayfinder/routes/admin/customers/addresses';

type Address = Vevey.PanelAdmin.Features.Customers.Customers.Data.CustomerAddressData;
type Props = { customerId: string; address?: Address; states: Option[]; onDone: () => void };

export function AddressForm({ customerId, address, states, onDone }: Props) {
    const form = useForm({
        label: address?.label ?? '',
        zip_code: address ? formatZipCode(address.zipCode) : '',
        street: address?.street ?? '',
        number: address?.number ?? '',
        complement: address?.complement ?? '',
        district: address?.district ?? '',
        city: address?.city ?? '',
        state: address?.state ?? '',
        is_default: address?.isDefault ?? false,
    });
    const text = (name: Exclude<keyof typeof form.data, 'is_default' | 'state'>) => ({
        value: form.data[name],
        onValueChange: (value: string) => form.setData(name, value),
        error: form.errors[name],
        autoComplete: 'off',
        maxLength: 255,
    });

    return (
        <DialogForm
            submitLabel={address ? 'Salvar' : 'Adicionar endereço'}
            processing={form.processing}
            onSubmit={() =>
                form.submit(
                    address
                        ? addresses.update({ customer: customerId, address: address.id })
                        : addresses.store(customerId),
                    { preserveScroll: true, onSuccess: onDone },
                )
            }
        >
            <div className="grid grid-cols-2 gap-5 sm:grid-cols-6">
                <TextField
                    label="Apelido"
                    placeholder="Casa, trabalho…"
                    className="col-span-2 sm:col-span-4"
                    {...text('label')}
                />
                <TextField
                    label="CEP"
                    required
                    inputMode="numeric"
                    className="col-span-2"
                    {...text('zip_code')}
                    maxLength={9}
                />
                <TextField label="Rua" required className="col-span-2 sm:col-span-4" {...text('street')} />
                <TextField label="Número" required className="col-span-2" {...text('number')} />
                <TextField label="Complemento" className="col-span-2 sm:col-span-3" {...text('complement')} />
                <TextField label="Bairro" required className="col-span-2 sm:col-span-3" {...text('district')} />
                <TextField label="Cidade" required className="col-span-2 sm:col-span-3" {...text('city')} />
                <SelectField
                    label="Estado"
                    required
                    className="col-span-2 sm:col-span-3"
                    placeholder="Escolha"
                    value={form.data.state}
                    onValueChange={(state) => form.setData('state', state)}
                    options={states}
                    error={form.errors.state}
                />
            </div>
            {!address?.isDefault && (
                <SwitchField
                    label="Usar como endereço padrão"
                    checked={form.data.is_default}
                    onCheckedChange={(isDefault) => form.setData('is_default', isDefault)}
                />
            )}
        </DialogForm>
    );
}
